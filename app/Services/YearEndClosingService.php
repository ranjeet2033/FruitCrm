<?php

namespace App\Services;

use App\Enums\DrCr;
use App\Enums\FinancialYearStatus;
use App\Models\Account;
use App\Models\AccountOpeningBalance;
use App\Models\FinancialYear;
use Illuminate\Validation\ValidationException;

class YearEndClosingService extends BaseService
{
    public function __construct(
        private readonly AccountService $accountService,
        private readonly AccountingReportService $reportService,
        private readonly FinancialYearService $financialYearService,
    ) {}

    /**
     * Close a financial year, create the next financial year, carry forward Balance Sheet balances,
     * and transfer Net Profit/Loss to Reserves / Capital.
     *
     * @return array{closed_year: FinancialYear, new_year: FinancialYear, net_profit: string, is_profit: bool, carried_accounts: int}
     */
    public function closeAndCarryForward(
        FinancialYear $closingYear,
        string $newFyName,
        string $newStartDate,
        string $newEndDate
    ): array {
        return $this->transaction(function () use ($closingYear, $newFyName, $newStartDate, $newEndDate): array {
            $closingYear = FinancialYear::withoutGlobalScope('company')->lockForUpdate()->findOrFail($closingYear->id);
            if ($closingYear->is_locked || $closingYear->is_closed || $closingYear->status === FinancialYearStatus::CLOSED) {
                throw ValidationException::withMessages([
                    'closing_year' => __('messages.financial_year_closed', ['year' => $closingYear->name]),
                ]);
            }

            $company = $closingYear->company;

            $newYear = $this->financialYearService->createYear($company, [
                'name' => $newFyName,
                'start_date' => $newStartDate,
                'end_date' => $newEndDate,
                'is_current' => true,
            ]);

            $pnl = $this->reportService->profitAndLoss(
                $closingYear->end_date->toDateString(),
                $closingYear->id,
                $closingYear->company_id
            );

            $accounts = Account::withoutGlobalScope('company')
                ->with('group')
                ->where('company_id', $closingYear->company_id)
                ->get();

            $reservesAccount = $accounts->firstWhere('code', 'RES') ?? $accounts->firstWhere('code', 'CAP');
            $carriedCount = 0;

            foreach ($accounts as $account) {
                if (! $account->group || ! $account->group->nature->isBalanceSheet()) {
                    continue;
                }

                $bal = $this->accountService->getAccountBalance($account, $closingYear->end_date, $closingYear->id);
                $signedClosing = $bal['signed_net'];

                // Transfer Net Profit/Loss into Reserves (or Capital)
                if ($reservesAccount && $account->id === $reservesAccount->id) {
                    // Net profit is Cr (negative in signed Dr-positive convention)
                    $signedClosing = bcsub($signedClosing, $pnl['signed_net_profit'], 2);
                }

                if (bccomp($signedClosing, '0.00', 2) === 0) {
                    continue;
                }

                $drCr = bccomp($signedClosing, '0.00', 2) >= 0 ? DrCr::DR : DrCr::CR;
                $amount = ltrim($signedClosing, '-') ?: '0.00';

                AccountOpeningBalance::withoutGlobalScope('company')->updateOrCreate(
                    [
                        'company_id' => $closingYear->company_id,
                        'financial_year_id' => $newYear->id,
                        'account_id' => $account->id,
                    ],
                    [
                        'branch_id' => $account->branch_id,
                        'opening_balance' => $amount,
                        'dr_cr' => $drCr,
                    ]
                );

                $carriedCount++;
            }

            $this->financialYearService->lockYear($closingYear);

            $this->logActivity($closingYear, 'Year-end closed ' . $closingYear->name . ' and carried forward to ' . $newYear->name, [
                'new_financial_year_id' => $newYear->id,
                'carried_accounts' => $carriedCount,
                'signed_net_profit' => $pnl['signed_net_profit'],
            ], 'year_end_closed');

            return [
                'closed_year' => $closingYear->fresh(),
                'new_year' => $newYear,
                'net_profit' => $pnl['net_profit'],
                'is_profit' => $pnl['is_profit'],
                'carried_accounts' => $carriedCount,
            ];
        });
    }
}
