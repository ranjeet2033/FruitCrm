<?php

namespace App\Services;

use App\Enums\AccountNature;
use App\Enums\DrCr;
use App\Enums\PartyType;
use App\Enums\VoucherStatus;
use App\Models\Account;
use App\Models\AccountGroup;
use App\Models\AccountOpeningBalance;
use App\Models\FinancialYear;
use App\Models\LedgerPlaceholder;
use App\Models\Party;
use App\Models\VoucherLine;
use App\Support\TenantContext;
use Carbon\CarbonInterface;

class AccountService extends BaseService
{
    public function seedDefaultChartOfAccounts(int $companyId): void
    {
        $this->transaction(function () use ($companyId): void {
            $groups = [
                'Capital Account' => ['hi' => 'पूंजी खाता', 'code' => 'GRP_CAP', 'nature' => AccountNature::CAPITAL, 'sort' => 10],
                'Reserves & Surplus' => ['hi' => 'संचित निधि एवं अधिशेष', 'code' => 'GRP_RES', 'nature' => AccountNature::CAPITAL, 'sort' => 20],
                'Cash in Hand' => ['hi' => 'नकद शेष', 'code' => 'GRP_CASH', 'nature' => AccountNature::ASSET, 'sort' => 30],
                'Bank Accounts' => ['hi' => 'बैंक खाते', 'code' => 'GRP_BANK', 'nature' => AccountNature::ASSET, 'sort' => 40],
                'Sundry Debtors' => ['hi' => 'विविध देनदार (खरीदार)', 'code' => 'GRP_AR', 'nature' => AccountNature::ASSET, 'sort' => 50],
                'Loans & Advances (Asset)' => ['hi' => 'अग्रिम एवं ऋण', 'code' => 'GRP_ADV', 'nature' => AccountNature::ASSET, 'sort' => 60],
                'Sundry Creditors' => ['hi' => 'विविध लेनदार (किसान)', 'code' => 'GRP_AP', 'nature' => AccountNature::LIABILITY, 'sort' => 70],
                'Current Liabilities' => ['hi' => 'चालू देनदारियाँ', 'code' => 'GRP_LIAB', 'nature' => AccountNature::LIABILITY, 'sort' => 80],
                'Duties & Taxes' => ['hi' => 'कर एवं शुल्क', 'code' => 'GRP_TAX', 'nature' => AccountNature::LIABILITY, 'sort' => 90],
                'Direct Incomes' => ['hi' => 'प्रत्यक्ष आय', 'code' => 'GRP_DINC', 'nature' => AccountNature::INCOME, 'sort' => 100],
                'Indirect Incomes' => ['hi' => 'अप्रत्यक्ष आय', 'code' => 'GRP_IINC', 'nature' => AccountNature::INCOME, 'sort' => 110],
                'Direct Expenses' => ['hi' => 'प्रत्यक्ष व्यय', 'code' => 'GRP_DEXP', 'nature' => AccountNature::EXPENSE, 'sort' => 120],
                'Indirect Expenses' => ['hi' => 'अप्रत्यक्ष व्यय', 'code' => 'GRP_IEXP', 'nature' => AccountNature::EXPENSE, 'sort' => 130],
            ];

            $groupMap = [];
            foreach ($groups as $name => $meta) {
                $groupMap[$name] = AccountGroup::withoutGlobalScope('company')->firstOrCreate(
                    ['company_id' => $companyId, 'name' => $name],
                    [
                        'name_hindi' => $meta['hi'],
                        'code' => $meta['code'],
                        'nature' => $meta['nature'],
                        'is_system' => true,
                        'sort_order' => $meta['sort'],
                        'is_active' => true,
                    ]
                );
            }

            $accounts = [
                ['code' => 'CAP', 'name' => 'Capital', 'hi' => 'पूंजी', 'group' => 'Capital Account', 'dr_cr' => DrCr::CR],
                ['code' => 'RES', 'name' => 'Reserves', 'hi' => 'संचित कोष', 'group' => 'Reserves & Surplus', 'dr_cr' => DrCr::CR],
                ['code' => 'CASH', 'name' => 'Cash in Hand', 'hi' => 'हाथ नकद', 'group' => 'Cash in Hand', 'dr_cr' => DrCr::DR, 'cash' => true],
                ['code' => 'BANK', 'name' => 'Bank Accounts', 'hi' => 'मुख्य बैंक खाता', 'group' => 'Bank Accounts', 'dr_cr' => DrCr::DR, 'bank' => true],
                ['code' => 'COMM_CTRL', 'name' => 'Commission Goods Control', 'hi' => 'आढ़त माल नियंत्रण खाता', 'group' => 'Current Liabilities', 'dr_cr' => DrCr::CR],
                ['code' => 'SALES', 'name' => 'Sales (Own Goods)', 'hi' => 'स्वयं माल बिक्री', 'group' => 'Direct Incomes', 'dr_cr' => DrCr::CR],
                ['code' => 'PURCH', 'name' => 'Purchases', 'hi' => 'खरीद खाता', 'group' => 'Direct Expenses', 'dr_cr' => DrCr::DR],
                ['code' => 'COMM_INC', 'name' => 'Commission Income', 'hi' => 'आढ़त आय', 'group' => 'Direct Incomes', 'dr_cr' => DrCr::CR],
                ['code' => 'HAMM_INC', 'name' => 'Hammali Income', 'hi' => 'हम्माली आय', 'group' => 'Direct Incomes', 'dr_cr' => DrCr::CR],
                ['code' => 'TULAI_INC', 'name' => 'Tulai Income', 'hi' => 'तुलाई आय', 'group' => 'Direct Incomes', 'dr_cr' => DrCr::CR],
                ['code' => 'FRT_INC', 'name' => 'Freight Income / Recoverable', 'hi' => 'भाड़ा आय / वसूली', 'group' => 'Direct Incomes', 'dr_cr' => DrCr::CR],
                ['code' => 'MANDI_FEE', 'name' => 'Mandi Fee Payable', 'hi' => 'मंडी शुल्क देय', 'group' => 'Duties & Taxes', 'dr_cr' => DrCr::CR],
                ['code' => 'RATE_ADJ', 'name' => 'Rate / Weight Adjustment Income', 'hi' => 'भाव / वजन समायोजन आय', 'group' => 'Indirect Incomes', 'dr_cr' => DrCr::CR],
                ['code' => 'CRATE_DEP', 'name' => 'Crate Deposit', 'hi' => 'क्रेट जमा खाता', 'group' => 'Current Liabilities', 'dr_cr' => DrCr::CR],
                ['code' => 'SUP_ADV', 'name' => 'Supplier Advances', 'hi' => 'किसान अग्रिम', 'group' => 'Loans & Advances (Asset)', 'dr_cr' => DrCr::DR],
                ['code' => 'STAFF_ADV', 'name' => 'Staff Advances', 'hi' => 'स्टाफ अग्रिम', 'group' => 'Loans & Advances (Asset)', 'dr_cr' => DrCr::DR],
                ['code' => 'GST_IN', 'name' => 'GST Input', 'hi' => 'जीएसटी इनपुट', 'group' => 'Duties & Taxes', 'dr_cr' => DrCr::DR],
                ['code' => 'GST_OUT', 'name' => 'GST Output', 'hi' => 'जीएसटी आउटपुट', 'group' => 'Duties & Taxes', 'dr_cr' => DrCr::CR],
                ['code' => 'TDS', 'name' => 'TDS', 'hi' => 'टीडीएस (TDS)', 'group' => 'Duties & Taxes', 'dr_cr' => DrCr::CR],
                ['code' => 'RENT', 'name' => 'Rent', 'hi' => 'किराया', 'group' => 'Indirect Expenses', 'dr_cr' => DrCr::DR],
                ['code' => 'ELEC', 'name' => 'Electricity', 'hi' => 'बिजली खर्च', 'group' => 'Indirect Expenses', 'dr_cr' => DrCr::DR],
                ['code' => 'SALARY', 'name' => 'Salary', 'hi' => 'वेतन खर्च', 'group' => 'Indirect Expenses', 'dr_cr' => DrCr::DR],
                ['code' => 'LABOUR_EXP', 'name' => 'Labour Expense', 'hi' => 'मजदूरी / हम्माली खर्च', 'group' => 'Direct Expenses', 'dr_cr' => DrCr::DR],
                ['code' => 'VEH_EXP', 'name' => 'Vehicle Expense', 'hi' => 'वाहन खर्च', 'group' => 'Indirect Expenses', 'dr_cr' => DrCr::DR],
                ['code' => 'TEA_MISC', 'name' => 'Tea / Misc Expense', 'hi' => 'चाय-पानी एवं विविध खर्च', 'group' => 'Indirect Expenses', 'dr_cr' => DrCr::DR],
                ['code' => 'BAD_DEBTS', 'name' => 'Bad Debts', 'hi' => 'डूबत ऋण', 'group' => 'Indirect Expenses', 'dr_cr' => DrCr::DR],
                ['code' => 'DISC_ALL', 'name' => 'Discount Allowed', 'hi' => 'दी गई छूट', 'group' => 'Indirect Expenses', 'dr_cr' => DrCr::DR],
                ['code' => 'DISC_REC', 'name' => 'Discount Received', 'hi' => 'प्राप्त छूट', 'group' => 'Indirect Incomes', 'dr_cr' => DrCr::CR],
                ['code' => 'ROUND_OFF', 'name' => 'Round Off', 'hi' => 'राउंड ऑफ', 'group' => 'Indirect Incomes', 'dr_cr' => DrCr::CR],
                ['code' => 'SUSPENSE', 'name' => 'Suspense', 'hi' => 'उचंत खाता (Suspense)', 'group' => 'Current Liabilities', 'dr_cr' => DrCr::CR],
            ];

            foreach ($accounts as $acct) {
                Account::withoutGlobalScope('company')->firstOrCreate(
                    ['company_id' => $companyId, 'code' => $acct['code']],
                    [
                        'group_id' => $groupMap[$acct['group']]->id,
                        'name' => $acct['name'],
                        'name_hindi' => $acct['hi'],
                        'opening_balance' => '0.00',
                        'dr_cr' => $acct['dr_cr'],
                        'is_system' => true,
                        'is_bank' => (bool) ($acct['bank'] ?? false),
                        'is_cash' => (bool) ($acct['cash'] ?? false),
                        'is_active' => true,
                    ]
                );
            }
        });
    }

    /**
     * Auto-create ledger(s) under Sundry Debtors / Sundry Creditors for a Party (both-type gets two).
     *
     * @return list<Account>
     */
    public function createLedgersForParty(Party $party): array
    {
        return $this->transaction(function () use ($party): array {
            $this->seedDefaultChartOfAccounts($party->company_id);

            $debtorGroup = AccountGroup::withoutGlobalScope('company')
                ->where('company_id', $party->company_id)
                ->where('name', 'Sundry Debtors')
                ->firstOrFail();

            $creditorGroup = AccountGroup::withoutGlobalScope('company')
                ->where('company_id', $party->company_id)
                ->where('name', 'Sundry Creditors')
                ->firstOrFail();

            $type = $party->type instanceof PartyType ? $party->type : (PartyType::tryFrom((string) $party->type) ?? PartyType::CUSTOMER);
            $created = [];
            $opening = number_format((float) ($party->opening_balance ?? 0), 2, '.', '');
            $drCr = $party->dr_cr instanceof DrCr ? $party->dr_cr : (DrCr::tryFrom((string) $party->dr_cr) ?? DrCr::DR);

            $currentFyId = FinancialYear::withoutGlobalScope('company')
                ->where('company_id', $party->company_id)
                ->orderByDesc('is_current')
                ->orderByDesc('start_date')
                ->value('id');

            $syncOpening = function (Account $account, string $amount, DrCr $side) use ($currentFyId): void {
                if (! $currentFyId) {
                    return;
                }

                AccountOpeningBalance::withoutGlobalScope('company')->updateOrCreate(
                    [
                        'company_id' => $account->company_id,
                        'financial_year_id' => $currentFyId,
                        'account_id' => $account->id,
                    ],
                    [
                        'branch_id' => $account->branch_id,
                        'opening_balance' => $amount,
                        'dr_cr' => $side,
                    ]
                );
            };

            if ($type === PartyType::CUSTOMER || $type === PartyType::BOTH) {
                $name = $type === PartyType::BOTH ? "{$party->name} (Debtor)" : $party->name;
                $debtorLedger = Account::withoutGlobalScope('company')->updateOrCreate(
                    ['company_id' => $party->company_id, 'party_id' => $party->id, 'group_id' => $debtorGroup->id],
                    [
                        'branch_id' => $party->branch_id,
                        'code' => $party->code . ($type === PartyType::BOTH ? '-DR' : ''),
                        'name' => $name,
                        'name_hindi' => $party->name_hindi,
                        'opening_balance' => $drCr === DrCr::DR || $type === PartyType::CUSTOMER ? $opening : '0.00',
                        'dr_cr' => $type === PartyType::CUSTOMER ? $drCr : DrCr::DR,
                        'is_system' => false,
                        'is_active' => (bool) ($party->is_active ?? true),
                    ]
                );
                $syncOpening($debtorLedger, $debtorLedger->opening_balance, $debtorLedger->dr_cr);
                $created[] = $debtorLedger;
            }

            if ($type === PartyType::SUPPLIER || $type === PartyType::BOTH) {
                $name = $type === PartyType::BOTH ? "{$party->name} (Creditor)" : $party->name;
                $creditorLedger = Account::withoutGlobalScope('company')->updateOrCreate(
                    ['company_id' => $party->company_id, 'party_id' => $party->id, 'group_id' => $creditorGroup->id],
                    [
                        'branch_id' => $party->branch_id,
                        'code' => $party->code . ($type === PartyType::BOTH ? '-CR' : ''),
                        'name' => $name,
                        'name_hindi' => $party->name_hindi,
                        'opening_balance' => $drCr === DrCr::CR || $type === PartyType::SUPPLIER ? $opening : '0.00',
                        'dr_cr' => $type === PartyType::SUPPLIER ? $drCr : DrCr::CR,
                        'is_system' => false,
                        'is_active' => (bool) ($party->is_active ?? true),
                    ]
                );
                $syncOpening($creditorLedger, $creditorLedger->opening_balance, $creditorLedger->dr_cr);
                $created[] = $creditorLedger;
            }

            if ($created !== []) {
                $primary = $created[0];
                if ((int) $party->ledger_id !== (int) $primary->id) {
                    $party->forceFill(['ledger_id' => $primary->id])->saveQuietly();
                }

                LedgerPlaceholder::withoutGlobalScope('company')
                    ->where('company_id', $party->company_id)
                    ->where('party_id', $party->id)
                    ->update([
                        'synced_ledger_id' => $primary->id,
                        'status' => 'linked',
                    ]);
            }

            return $created;
        });
    }

    /**
     * @return array{amount: string, dr_cr: DrCr}
     */
    public function getOpeningBalance(Account $account, ?int $financialYearId = null): array
    {
        $resolvedFyId = $financialYearId ?? TenantContext::financialYearId();

        if ($resolvedFyId !== null) {
            $fyOpening = AccountOpeningBalance::withoutGlobalScope('company')
                ->where('company_id', $account->company_id)
                ->where('financial_year_id', $resolvedFyId)
                ->where('account_id', $account->id)
                ->first();

            if ($fyOpening) {
                return [
                    'amount' => number_format((float) $fyOpening->opening_balance, 2, '.', ''),
                    'dr_cr' => $fyOpening->dr_cr instanceof DrCr ? $fyOpening->dr_cr : DrCr::DR,
                ];
            }
        }

        return [
            'amount' => number_format((float) $account->opening_balance, 2, '.', ''),
            'dr_cr' => $account->dr_cr instanceof DrCr ? $account->dr_cr : DrCr::DR,
        ];
    }

    /**
     * Compute exact account balance (Opening + Posted Vouchers) using bcmath precision.
     *
     * @return array{opening_amount: string, opening_dr_cr: DrCr, period_debit: string, period_credit: string, closing_amount: string, closing_dr_cr: DrCr, signed_net: string}
     */
    public function getAccountBalance(
        Account $account,
        ?CarbonInterface $asOfDate = null,
        ?int $financialYearId = null
    ): array {
        $resolvedFyId = $financialYearId ?? TenantContext::financialYearId();
        $opening = $this->getOpeningBalance($account, $resolvedFyId);

        $signedNet = $opening['dr_cr'] === DrCr::DR
            ? $opening['amount']
            : bcsub('0.00', $opening['amount'], 2);

        $totals = VoucherLine::withoutGlobalScope('company')
            ->join('vouchers', 'vouchers.id', '=', 'voucher_lines.voucher_id')
            ->where('voucher_lines.company_id', $account->company_id)
            ->where('voucher_lines.account_id', $account->id)
            ->whereIn('vouchers.status', [VoucherStatus::POSTED->value, VoucherStatus::CANCELLED->value])
            ->whereNull('vouchers.deleted_at')
            ->whereNull('voucher_lines.deleted_at')
            ->when($resolvedFyId !== null, fn ($q) => $q->where('vouchers.financial_year_id', $resolvedFyId))
            ->when($asOfDate !== null, fn ($q) => $q->whereDate('vouchers.date', '<=', $asOfDate->toDateString()))
            ->selectRaw('COALESCE(SUM(voucher_lines.debit), 0) as total_dr, COALESCE(SUM(voucher_lines.credit), 0) as total_cr')
            ->first();

        $periodDebit = number_format((float) ($totals?->total_dr ?? 0), 2, '.', '');
        $periodCredit = number_format((float) ($totals?->total_cr ?? 0), 2, '.', '');

        $signedNet = bcadd($signedNet, $periodDebit, 2);
        $signedNet = bcsub($signedNet, $periodCredit, 2);

        $closingDrCr = bccomp($signedNet, '0.00', 2) >= 0 ? DrCr::DR : DrCr::CR;
        $closingAmount = ltrim($signedNet, '-');
        if ($closingAmount === '' || $closingAmount === '0') {
            $closingAmount = '0.00';
        }

        return [
            'opening_amount' => $opening['amount'],
            'opening_dr_cr' => $opening['dr_cr'],
            'period_debit' => $periodDebit,
            'period_credit' => $periodCredit,
            'closing_amount' => $closingAmount,
            'closing_dr_cr' => $closingDrCr,
            'signed_net' => $signedNet,
        ];
    }
}
