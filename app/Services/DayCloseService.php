<?php

namespace App\Services;

use App\Enums\DrCr;
use App\Models\Account;
use App\Models\DayClose;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class DayCloseService extends BaseService
{
    public function __construct(
        private readonly AccountService $accountService,
        private readonly DateLockService $dateLockService,
    ) {}

    /**
     * @return list<int>
     */
    public static function standardDenominations(): array
    {
        return [500, 200, 100, 50, 20, 10, 5, 2, 1];
    }

    public function getCashBookBalance(string $date, ?int $cashAccountId = null, ?int $companyId = null): string
    {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $asOf = Carbon::parse($this->parseDate($date)->toDateString());

        $cashAccount = $cashAccountId
            ? Account::withoutGlobalScope('company')->findOrFail($cashAccountId)
            : Account::withoutGlobalScope('company')
                ->where('company_id', $resolvedCompanyId)
                ->where('is_cash', true)
                ->firstOrFail();

        $bal = $this->accountService->getAccountBalance($cashAccount, $asOf);

        return $bal['closing_dr_cr'] === DrCr::DR
            ? $bal['closing_amount']
            : bcsub('0.00', $bal['closing_amount'], 2);
    }

    /**
     * Count physical cash denominations, compare with Cash Book, save DayClose, and lock the day.
     *
     * @param  array<string|int, int|string>  $denominations
     */
    public function closeDay(
        string $date,
        array $denominations,
        ?string $notes = null,
        ?int $cashAccountId = null,
        ?int $companyId = null,
        ?int $branchId = null
    ): DayClose {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $resolvedBranchId = $branchId ?? TenantContext::branchId();
        $carbonDate = $this->parseDate($date);
        $dateString = $carbonDate->toDateString();

        return $this->transaction(function () use (
            $resolvedCompanyId,
            $resolvedBranchId,
            $carbonDate,
            $dateString,
            $denominations,
            $notes,
            $cashAccountId
        ): DayClose {
            $fy = $this->assertPeriodOpen($dateString, $resolvedCompanyId, $resolvedBranchId);

            $cashAccount = $cashAccountId
                ? Account::withoutGlobalScope('company')->where('company_id', $resolvedCompanyId)->where('is_cash', true)->findOrFail($cashAccountId)
                : Account::withoutGlobalScope('company')
                    ->where('company_id', $resolvedCompanyId)
                    ->where('is_cash', true)
                    ->firstOrFail();

            $bookBalance = $this->getCashBookBalance($dateString, $cashAccount->id, $resolvedCompanyId);

            $physicalCash = '0.00';
            $cleanDenominations = [];
            foreach ($denominations as $denom => $count) {
                if ((int) $count < 0) {
                    throw ValidationException::withMessages(['denominations' => 'Denomination counts cannot be negative.']);
                }
                $qty = (int) $count;
                $cleanDenominations[(string) $denom] = $qty;
                $lineTotal = bcmul((string) (float) $denom, (string) $qty, 2);
                $physicalCash = bcadd($physicalCash, $lineTotal, 2);
            }

            $difference = bcsub($physicalCash, $bookBalance, 2);

            $dayClose = DayClose::withoutGlobalScope('company')->updateOrCreate(
                [
                    'company_id' => $resolvedCompanyId,
                    'branch_id' => $resolvedBranchId,
                    'close_date' => $dateString,
                ],
                [
                    'financial_year_id' => $fy->id,
                    'cash_account_id' => $cashAccount->id,
                    'book_balance' => $bookBalance,
                    'physical_cash' => $physicalCash,
                    'difference_amount' => $difference,
                    'denominations' => $cleanDenominations,
                    'notes' => $notes,
                    'closed_by' => auth()->id(),
                    'closed_at' => now(),
                ]
            );

            $this->dateLockService->lockTillDate(
                $carbonDate,
                $resolvedCompanyId,
                $resolvedBranchId,
                'Day Close (' . $carbonDate->format('d-m-Y') . ')'
            );

            $this->logActivity($dayClose, 'Closed day ' . $carbonDate->format('d-m-Y'), [
                'book_balance' => $bookBalance,
                'physical_cash' => $physicalCash,
                'difference' => $difference,
            ], 'day_closed');

            return $dayClose;
        });
    }
}
