<?php

namespace App\Services;

use App\Enums\VoucherStatus;
use App\Enums\VoucherType;
use App\Models\Account;
use App\Models\Voucher;
use App\Models\VoucherLine;
use App\Support\NumberSeries;
use App\Support\TenantContext;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class PostingService extends BaseService
{
    /**
     * Validate and post a double-entry accounting voucher atomically.
     *
     * @param  list<array{account_id: int, debit?: float|int|string|null, credit?: float|int|string|null, party_id?: int|null, narration?: string|null, ref_type?: string|null, ref_id?: int|null, bill_no?: string|null, bill_allocated_amount?: float|int|string|null}>  $lines
     */
    public function post(
        array $lines,
        VoucherType|string $type,
        CarbonInterface|string $date,
        ?string $narration = null,
        ?Model $source = null,
        ?int $branchId = null,
        ?int $companyId = null,
        ?Voucher $reversalOf = null
    ): Voucher {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $resolvedBranchId = $branchId ?? TenantContext::branchId();
        $resolvedType = $type instanceof VoucherType ? $type : VoucherType::from($type);

        if ($resolvedCompanyId === null) {
            throw ValidationException::withMessages([
                'company_id' => __('m03.company_required'),
            ]);
        }

        return $this->transaction(function () use (
            $lines,
            $resolvedType,
            $date,
            $narration,
            $source,
            $resolvedBranchId,
            $resolvedCompanyId,
            $reversalOf
        ): Voucher {
            $financialYear = $this->assertPeriodOpen($date, $resolvedCompanyId, $resolvedBranchId);
            $voucherDate = $this->parseDate($date)->toDateString();

            if (count($lines) < 2) {
                throw ValidationException::withMessages([
                    'lines' => __('m12.min_two_lines'),
                ]);
            }

            $totalDebit = '0.00';
            $totalCredit = '0.00';
            $normalizedLines = [];

            $accountIds = collect($lines)->pluck('account_id')->filter()->unique()->values()->all();
            $validAccounts = Account::withoutGlobalScope('company')
                ->where('company_id', $resolvedCompanyId)
                ->whereIn('id', $accountIds)
                ->pluck('id')
                ->flip();

            foreach ($lines as $idx => $line) {
                $accountId = (int) ($line['account_id'] ?? 0);
                if (! isset($validAccounts[$accountId])) {
                    throw ValidationException::withMessages([
                        "lines.{$idx}.account_id" => __('m12.invalid_account'),
                    ]);
                }

                $dr = number_format((float) ($line['debit'] ?? 0), 2, '.', '');
                $cr = number_format((float) ($line['credit'] ?? 0), 2, '.', '');

                if (bccomp($dr, '0.00', 2) < 0 || bccomp($cr, '0.00', 2) < 0) {
                    throw ValidationException::withMessages([
                        'lines' => __('m12.negative_amount_error'),
                    ]);
                }

                if (bccomp($dr, '0.00', 2) > 0 && bccomp($cr, '0.00', 2) > 0) {
                    throw ValidationException::withMessages([
                        'lines' => __('m12.single_line_both_sides'),
                    ]);
                }

                if (bccomp($dr, '0.00', 2) === 0 && bccomp($cr, '0.00', 2) === 0) {
                    continue;
                }

                $totalDebit = bcadd($totalDebit, $dr, 2);
                $totalCredit = bcadd($totalCredit, $cr, 2);

                $normalizedLines[] = [
                    'company_id' => $resolvedCompanyId,
                    'branch_id' => $resolvedBranchId,
                    'account_id' => $accountId,
                    'party_id' => $line['party_id'] ?? null,
                    'debit' => $dr,
                    'credit' => $cr,
                    'narration' => $line['narration'] ?? null,
                    'ref_type' => $line['ref_type'] ?? null,
                    'ref_id' => $line['ref_id'] ?? null,
                    'bill_no' => $line['bill_no'] ?? null,
                    'bill_allocated_amount' => isset($line['bill_allocated_amount'])
                        ? number_format((float) $line['bill_allocated_amount'], 2, '.', '')
                        : null,
                ];
            }

            if (count($normalizedLines) < 2 || bccomp($totalDebit, '0.00', 2) <= 0) {
                throw ValidationException::withMessages([
                    'lines' => __('m12.zero_voucher_error'),
                ]);
            }

            if (bccomp($totalDebit, $totalCredit, 2) !== 0) {
                throw ValidationException::withMessages([
                    'lines' => __('m12.unbalanced_voucher', [
                        'debit' => money($totalDebit),
                        'credit' => money($totalCredit),
                    ]),
                ]);
            }

            $voucherNo = NumberSeries::next('voucher', $resolvedCompanyId, $resolvedBranchId, $financialYear->id);

            $voucher = Voucher::withoutGlobalScope('company')->create([
                'company_id' => $resolvedCompanyId,
                'branch_id' => $resolvedBranchId,
                'financial_year_id' => $financialYear->id,
                'voucher_no' => $voucherNo,
                'type' => $resolvedType,
                'date' => $voucherDate,
                'narration' => $narration,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'status' => VoucherStatus::POSTED,
                'source_type' => $source ? $source->getMorphClass() : null,
                'source_id' => $source?->getKey(),
                'reversal_of_id' => $reversalOf?->id,
            ]);

            foreach ($normalizedLines as $lineData) {
                $lineData['voucher_id'] = $voucher->id;
                VoucherLine::withoutGlobalScope('company')->create($lineData);
            }

            $this->logActivity($voucher, 'Posted voucher ' . $voucher->voucher_no, [
                'attributes' => [
                    'voucher_no' => $voucher->voucher_no,
                    'type' => $resolvedType->value,
                    'total_debit' => $totalDebit,
                    'total_credit' => $totalCredit,
                ],
            ], 'posted');

            return $voucher->fresh(['lines.account', 'lines.party']);
        });
    }

    /**
     * Cancel a posted voucher by creating a reversal voucher (never hard deleted).
     */
    public function cancel(Voucher $voucher, ?string $reason = null): Voucher
    {
        return $this->transaction(function () use ($voucher, $reason): Voucher {
            $locked = Voucher::withoutGlobalScope('company')
                ->with('lines')
                ->lockForUpdate()
                ->findOrFail($voucher->id);

            if ($locked->status === VoucherStatus::CANCELLED) {
                throw ValidationException::withMessages([
                    'voucher' => __('m12.already_cancelled'),
                ]);
            }

            $this->assertPeriodOpen($locked->date, $locked->company_id, $locked->branch_id);

            $reversalLines = [];
            foreach ($locked->lines as $line) {
                $reversalLines[] = [
                    'account_id' => $line->account_id,
                    'party_id' => $line->party_id,
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                    'narration' => 'Reversal of ' . $locked->voucher_no . ($line->narration ? ' - ' . $line->narration : ''),
                    'ref_type' => $line->ref_type,
                    'ref_id' => $line->ref_id,
                    'bill_no' => $line->bill_no,
                    'bill_allocated_amount' => $line->bill_allocated_amount,
                ];
            }

            $reversal = $this->post(
                $reversalLines,
                VoucherType::REVERSAL,
                $locked->date,
                'Reversal of ' . $locked->voucher_no . ($reason ? " ({$reason})" : ''),
                $locked,
                $locked->branch_id,
                $locked->company_id,
                $locked
            );

            $locked->update([
                'status' => VoucherStatus::CANCELLED,
                'cancelled_by' => auth()->id(),
                'cancelled_at' => now(),
                'cancellation_reason' => $reason ?: 'Cancelled by user',
            ]);

            $this->logActivity($locked, 'Cancelled voucher ' . $locked->voucher_no . ' with reversal ' . $reversal->voucher_no, [
                'old' => ['status' => VoucherStatus::POSTED->value],
                'attributes' => ['status' => VoucherStatus::CANCELLED->value, 'reversal_voucher_no' => $reversal->voucher_no],
            ], 'cancelled');

            return $reversal;
        });
    }

    /**
     * @todo Implement full sale posting when M05 Sales module is built.
     */
    public function postSale(Model $sale, array $payload = []): ?Voucher
    {
        return null;
    }

    /**
     * @todo Implement full supplier patti posting when M06 Patti module is built.
     */
    public function postPatti(Model $patti, array $payload = []): ?Voucher
    {
        return null;
    }

    /**
     * @todo Implement full ugrahi receipt posting when M07 Collection module is built.
     */
    public function postReceipt(Model $receipt, array $payload = []): ?Voucher
    {
        return null;
    }

    /**
     * @todo Implement full supplier/expense payment posting when M07/M11 modules are built.
     */
    public function postPayment(Model $payment, array $payload = []): ?Voucher
    {
        return null;
    }

    /**
     * @todo Implement expense posting when M11 Expenses module is built.
     */
    public function postExpense(Model $expense, array $payload = []): ?Voucher
    {
        return null;
    }
}
