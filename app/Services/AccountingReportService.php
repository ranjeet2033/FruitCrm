<?php

namespace App\Services;

use App\Enums\AccountNature;
use App\Enums\DrCr;
use App\Enums\PartyType;
use App\Enums\VoucherStatus;
use App\Enums\VoucherType;
use App\Models\Account;
use App\Models\AccountGroup;
use App\Models\Party;
use App\Models\Voucher;
use App\Models\VoucherLine;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AccountingReportService extends BaseService
{
    public function __construct(
        private readonly AccountService $accountService,
    ) {}

    /**
     * Account Ledger statement with opening balance, chronological entries, and running balance.
     *
     * @return array<string, mixed>
     */
    public function ledgerStatement(
        int $accountId,
        ?string $fromDate = null,
        ?string $toDate = null,
        ?int $financialYearId = null
    ): array {
        $account = Account::withoutGlobalScope('company')->with('group')->findOrFail($accountId);
        $resolvedFyId = $financialYearId ?? TenantContext::financialYearId();

        $opening = $this->accountService->getOpeningBalance($account, $resolvedFyId);
        $signedBalance = $opening['dr_cr'] === DrCr::DR
            ? $opening['amount']
            : bcsub('0.00', $opening['amount'], 2);

        $fromIso = $fromDate ? $this->parseDate($fromDate)->toDateString() : null;
        $toIso = $toDate ? $this->parseDate($toDate)->toDateString() : null;

        if ($fromIso !== null) {
            $priorTotals = VoucherLine::withoutGlobalScope('company')
                ->join('vouchers', 'vouchers.id', '=', 'voucher_lines.voucher_id')
                ->where('voucher_lines.company_id', $account->company_id)
                ->where('voucher_lines.account_id', $account->id)
                ->whereIn('vouchers.status', [VoucherStatus::POSTED->value, VoucherStatus::CANCELLED->value])
                ->whereNull('vouchers.deleted_at')
                ->whereNull('voucher_lines.deleted_at')
                ->when($resolvedFyId !== null, fn ($q) => $q->where('vouchers.financial_year_id', $resolvedFyId))
                ->whereDate('vouchers.date', '<', $fromIso)
                ->selectRaw('COALESCE(SUM(voucher_lines.debit), 0) as dr, COALESCE(SUM(voucher_lines.credit), 0) as cr')
                ->first();

            $signedBalance = bcadd($signedBalance, number_format((float) ($priorTotals?->dr ?? 0), 2, '.', ''), 2);
            $signedBalance = bcsub($signedBalance, number_format((float) ($priorTotals?->cr ?? 0), 2, '.', ''), 2);
        }

        $openingAmount = ltrim($signedBalance, '-') ?: '0.00';
        $openingDrCr = bccomp($signedBalance, '0.00', 2) >= 0 ? DrCr::DR : DrCr::CR;

        $lines = VoucherLine::withoutGlobalScope('company')
            ->join('vouchers', 'vouchers.id', '=', 'voucher_lines.voucher_id')
            ->where('voucher_lines.company_id', $account->company_id)
            ->where('voucher_lines.account_id', $account->id)
            ->whereIn('vouchers.status', [VoucherStatus::POSTED->value, VoucherStatus::CANCELLED->value])
            ->whereNull('vouchers.deleted_at')
            ->whereNull('voucher_lines.deleted_at')
            ->when($resolvedFyId !== null, fn ($q) => $q->where('vouchers.financial_year_id', $resolvedFyId))
            ->when($fromIso !== null, fn ($q) => $q->whereDate('vouchers.date', '>=', $fromIso))
            ->when($toIso !== null, fn ($q) => $q->whereDate('vouchers.date', '<=', $toIso))
            ->orderBy('vouchers.date')
            ->orderBy('vouchers.id')
            ->orderBy('voucher_lines.id')
            ->select([
                'voucher_lines.id',
                'voucher_lines.debit',
                'voucher_lines.credit',
                'voucher_lines.narration as line_narration',
                'voucher_lines.bill_no',
                'vouchers.id as voucher_id',
                'vouchers.voucher_no',
                'vouchers.type as voucher_type',
                'vouchers.date as voucher_date',
                'vouchers.narration as voucher_narration',
                'vouchers.status as voucher_status',
            ])
            ->get();

        $totalDebit = '0.00';
        $totalCredit = '0.00';
        $entries = [];

        foreach ($lines as $row) {
            $dr = number_format((float) $row->debit, 2, '.', '');
            $cr = number_format((float) $row->credit, 2, '.', '');

            $totalDebit = bcadd($totalDebit, $dr, 2);
            $totalCredit = bcadd($totalCredit, $cr, 2);

            $signedBalance = bcadd($signedBalance, $dr, 2);
            $signedBalance = bcsub($signedBalance, $cr, 2);

            $entries[] = [
                'date' => dmy($row->voucher_date),
                'voucher_id' => $row->voucher_id,
                'voucher_no' => $row->voucher_no,
                'type' => VoucherType::tryFrom((string) $row->voucher_type)?->label() ?? (string) $row->voucher_type,
                'status' => $row->voucher_status,
                'narration' => $row->line_narration ?: $row->voucher_narration,
                'bill_no' => $row->bill_no,
                'debit' => $dr,
                'credit' => $cr,
                'running_balance' => ltrim($signedBalance, '-') ?: '0.00',
                'running_dr_cr' => bccomp($signedBalance, '0.00', 2) >= 0 ? DrCr::DR->value : DrCr::CR->value,
            ];
        }

        return [
            'account' => $account,
            'opening_balance' => $openingAmount,
            'opening_dr_cr' => $openingDrCr->value,
            'entries' => $entries,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'closing_balance' => ltrim($signedBalance, '-') ?: '0.00',
            'closing_dr_cr' => bccomp($signedBalance, '0.00', 2) >= 0 ? DrCr::DR->value : DrCr::CR->value,
            'signed_closing' => $signedBalance,
        ];
    }

    /**
     * Party Ledger / Statement across all accounts linked to the party.
     *
     * @return array<string, mixed>
     */
    public function partyStatement(
        int $partyId,
        ?string $fromDate = null,
        ?string $toDate = null,
        ?int $financialYearId = null
    ): array {
        $party = Party::withoutGlobalScope('company')->findOrFail($partyId);
        $accounts = Account::withoutGlobalScope('company')
            ->where('company_id', $party->company_id)
            ->where('party_id', $party->id)
            ->get();

        if ($accounts->isEmpty() && $party->ledger_id) {
            $accounts = Account::withoutGlobalScope('company')->where('id', $party->ledger_id)->get();
        }

        $resolvedFyId = $financialYearId ?? TenantContext::financialYearId();
        $fromIso = $fromDate ? $this->parseDate($fromDate)->toDateString() : null;
        $toIso = $toDate ? $this->parseDate($toDate)->toDateString() : null;

        $signedBalance = '0.00';
        foreach ($accounts as $acct) {
            $ob = $this->accountService->getOpeningBalance($acct, $resolvedFyId);
            $signedBalance = $ob['dr_cr'] === DrCr::DR
                ? bcadd($signedBalance, $ob['amount'], 2)
                : bcsub($signedBalance, $ob['amount'], 2);
        }

        $accountIds = $accounts->pluck('id')->all();

        if ($fromIso !== null && $accountIds !== []) {
            $prior = VoucherLine::withoutGlobalScope('company')
                ->join('vouchers', 'vouchers.id', '=', 'voucher_lines.voucher_id')
                ->where('voucher_lines.company_id', $party->company_id)
                ->whereIn('voucher_lines.account_id', $accountIds)
                ->whereIn('vouchers.status', [VoucherStatus::POSTED->value, VoucherStatus::CANCELLED->value])
                ->whereNull('vouchers.deleted_at')
                ->whereNull('voucher_lines.deleted_at')
                ->when($resolvedFyId !== null, fn ($q) => $q->where('vouchers.financial_year_id', $resolvedFyId))
                ->whereDate('vouchers.date', '<', $fromIso)
                ->selectRaw('COALESCE(SUM(voucher_lines.debit), 0) as dr, COALESCE(SUM(voucher_lines.credit), 0) as cr')
                ->first();

            $signedBalance = bcadd($signedBalance, number_format((float) ($prior?->dr ?? 0), 2, '.', ''), 2);
            $signedBalance = bcsub($signedBalance, number_format((float) ($prior?->cr ?? 0), 2, '.', ''), 2);
        }

        $openingAmount = ltrim($signedBalance, '-') ?: '0.00';
        $openingDrCr = bccomp($signedBalance, '0.00', 2) >= 0 ? DrCr::DR : DrCr::CR;

        $lines = $accountIds === []
            ? collect()
            : VoucherLine::withoutGlobalScope('company')
                ->join('vouchers', 'vouchers.id', '=', 'voucher_lines.voucher_id')
                ->where('voucher_lines.company_id', $party->company_id)
                ->whereIn('voucher_lines.account_id', $accountIds)
                ->whereIn('vouchers.status', [VoucherStatus::POSTED->value, VoucherStatus::CANCELLED->value])
                ->whereNull('vouchers.deleted_at')
                ->whereNull('voucher_lines.deleted_at')
                ->when($resolvedFyId !== null, fn ($q) => $q->where('vouchers.financial_year_id', $resolvedFyId))
                ->when($fromIso !== null, fn ($q) => $q->whereDate('vouchers.date', '>=', $fromIso))
                ->when($toIso !== null, fn ($q) => $q->whereDate('vouchers.date', '<=', $toIso))
                ->orderBy('vouchers.date')
                ->orderBy('vouchers.id')
                ->orderBy('voucher_lines.id')
                ->select([
                    'voucher_lines.debit',
                    'voucher_lines.credit',
                    'voucher_lines.narration as line_narration',
                    'voucher_lines.bill_no',
                    'vouchers.voucher_no',
                    'vouchers.type as voucher_type',
                    'vouchers.date as voucher_date',
                    'vouchers.narration as voucher_narration',
                    'vouchers.status as voucher_status',
                ])
                ->get();

        $totalDebit = '0.00';
        $totalCredit = '0.00';
        $entries = [];

        foreach ($lines as $row) {
            $dr = number_format((float) $row->debit, 2, '.', '');
            $cr = number_format((float) $row->credit, 2, '.', '');
            $totalDebit = bcadd($totalDebit, $dr, 2);
            $totalCredit = bcadd($totalCredit, $cr, 2);

            $signedBalance = bcadd($signedBalance, $dr, 2);
            $signedBalance = bcsub($signedBalance, $cr, 2);

            $entries[] = [
                'date' => dmy($row->voucher_date),
                'voucher_no' => $row->voucher_no,
                'type' => VoucherType::tryFrom((string) $row->voucher_type)?->label() ?? (string) $row->voucher_type,
                'status' => $row->voucher_status,
                'narration' => $row->line_narration ?: $row->voucher_narration,
                'bill_no' => $row->bill_no,
                'debit' => $dr,
                'credit' => $cr,
                'running_balance' => ltrim($signedBalance, '-') ?: '0.00',
                'running_dr_cr' => bccomp($signedBalance, '0.00', 2) >= 0 ? DrCr::DR->value : DrCr::CR->value,
            ];
        }

        return [
            'party' => $party,
            'opening_balance' => $openingAmount,
            'opening_dr_cr' => $openingDrCr->value,
            'entries' => $entries,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'closing_balance' => ltrim($signedBalance, '-') ?: '0.00',
            'closing_dr_cr' => bccomp($signedBalance, '0.00', 2) >= 0 ? DrCr::DR->value : DrCr::CR->value,
        ];
    }

    public function dayBook(string $fromDate, string $toDate, ?VoucherType $type = null, ?int $companyId = null): Collection
    {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $fromIso = $this->parseDate($fromDate)->toDateString();
        $toIso = $this->parseDate($toDate)->toDateString();

        return Voucher::withoutGlobalScope('company')
            ->with(['lines.account', 'lines.party'])
            ->when($resolvedCompanyId !== null, fn ($q) => $q->where('company_id', $resolvedCompanyId))
            ->when($type !== null, fn ($q) => $q->where('type', $type->value))
            ->whereDate('date', '>=', $fromIso)
            ->whereDate('date', '<=', $toIso)
            ->orderBy('date')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function cashBook(string $fromDate, string $toDate, ?int $cashAccountId = null, ?int $companyId = null): array
    {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $account = $cashAccountId
            ? Account::withoutGlobalScope('company')->findOrFail($cashAccountId)
            : Account::withoutGlobalScope('company')
                ->where('company_id', $resolvedCompanyId)
                ->where('is_cash', true)
                ->firstOrFail();

        return $this->ledgerStatement($account->id, $fromDate, $toDate);
    }

    /**
     * @return array<string, mixed>
     */
    public function bankBook(string $fromDate, string $toDate, ?int $bankAccountId = null, ?int $companyId = null): array
    {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $account = $bankAccountId
            ? Account::withoutGlobalScope('company')->findOrFail($bankAccountId)
            : Account::withoutGlobalScope('company')
                ->where('company_id', $resolvedCompanyId)
                ->where('is_bank', true)
                ->firstOrFail();

        return $this->ledgerStatement($account->id, $fromDate, $toDate);
    }

    /**
     * Grouped Trial Balance ensuring Total Debit and Total Credit across all accounts.
     *
     * @return array{groups: list<array<string, mixed>>, total_debit: string, total_credit: string, is_balanced: bool}
     */
    public function trialBalance(?string $asOfDate = null, ?int $financialYearId = null, ?int $companyId = null): array
    {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $resolvedFyId = $financialYearId ?? TenantContext::financialYearId();
        $asOf = $asOfDate ? Carbon::parse($this->parseDate($asOfDate)->toDateString()) : null;

        $groups = AccountGroup::withoutGlobalScope('company')
            ->with(['accounts' => fn ($q) => $q->withoutGlobalScope('company')->where('is_active', true)->orderBy('name')])
            ->where('company_id', $resolvedCompanyId)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $totalDebit = '0.00';
        $totalCredit = '0.00';
        $groupRows = [];

        foreach ($groups as $group) {
            $acctRows = [];
            $groupDr = '0.00';
            $groupCr = '0.00';

            foreach ($group->accounts as $account) {
                $bal = $this->accountService->getAccountBalance($account, $asOf, $resolvedFyId);
                if (
                    bccomp($bal['closing_amount'], '0.00', 2) === 0
                    && bccomp($bal['period_debit'], '0.00', 2) === 0
                    && bccomp($bal['period_credit'], '0.00', 2) === 0
                ) {
                    continue;
                }

                $dr = $bal['closing_dr_cr'] === DrCr::DR ? $bal['closing_amount'] : '0.00';
                $cr = $bal['closing_dr_cr'] === DrCr::CR ? $bal['closing_amount'] : '0.00';

                $groupDr = bcadd($groupDr, $dr, 2);
                $groupCr = bcadd($groupCr, $cr, 2);
                $totalDebit = bcadd($totalDebit, $dr, 2);
                $totalCredit = bcadd($totalCredit, $cr, 2);

                $acctRows[] = [
                    'account_id' => $account->id,
                    'name' => $account->localizedName(),
                    'code' => $account->code,
                    'debit' => $dr,
                    'credit' => $cr,
                ];
            }

            if ($acctRows !== []) {
                $groupRows[] = [
                    'group_id' => $group->id,
                    'group_name' => $group->localizedName(),
                    'nature' => $group->nature->value,
                    'accounts' => $acctRows,
                    'group_debit' => $groupDr,
                    'group_credit' => $groupCr,
                ];
            }
        }

        return [
            'groups' => $groupRows,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'is_balanced' => bccomp($totalDebit, $totalCredit, 2) === 0,
        ];
    }

    /**
     * Profit & Loss statement for a financial year / date range.
     *
     * @return array{incomes: list<array<string, mixed>>, expenses: list<array<string, mixed>>, total_income: string, total_expense: string, net_profit: string, is_profit: bool}
     */
    public function profitAndLoss(?string $asOfDate = null, ?int $financialYearId = null, ?int $companyId = null): array
    {
        $tb = $this->trialBalance($asOfDate, $financialYearId, $companyId);

        $incomes = [];
        $expenses = [];
        $totalIncome = '0.00';
        $totalExpense = '0.00';

        foreach ($tb['groups'] as $group) {
            if ($group['nature'] === AccountNature::INCOME->value) {
                $net = bcsub($group['group_credit'], $group['group_debit'], 2);
                $totalIncome = bcadd($totalIncome, $net, 2);
                $incomes[] = [
                    'group_name' => $group['group_name'],
                    'amount' => $net,
                    'accounts' => $group['accounts'],
                ];
            } elseif ($group['nature'] === AccountNature::EXPENSE->value) {
                $net = bcsub($group['group_debit'], $group['group_credit'], 2);
                $totalExpense = bcadd($totalExpense, $net, 2);
                $expenses[] = [
                    'group_name' => $group['group_name'],
                    'amount' => $net,
                    'accounts' => $group['accounts'],
                ];
            }
        }

        $diff = bcsub($totalIncome, $totalExpense, 2);
        $isProfit = bccomp($diff, '0.00', 2) >= 0;

        return [
            'incomes' => $incomes,
            'expenses' => $expenses,
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'net_profit' => ltrim($diff, '-') ?: '0.00',
            'signed_net_profit' => $diff,
            'is_profit' => $isProfit,
        ];
    }

    /**
     * Balance Sheet (Assets vs Capital + Liabilities + Net Profit/Loss).
     *
     * @return array<string, mixed>
     */
    public function balanceSheet(?string $asOfDate = null, ?int $financialYearId = null, ?int $companyId = null): array
    {
        $tb = $this->trialBalance($asOfDate, $financialYearId, $companyId);
        $pnl = $this->profitAndLoss($asOfDate, $financialYearId, $companyId);

        $assets = [];
        $liabilities = [];
        $totalAssets = '0.00';
        $totalLiabilities = '0.00';

        foreach ($tb['groups'] as $group) {
            if ($group['nature'] === AccountNature::ASSET->value) {
                $net = bcsub($group['group_debit'], $group['group_credit'], 2);
                $totalAssets = bcadd($totalAssets, $net, 2);
                $assets[] = [
                    'group_name' => $group['group_name'],
                    'amount' => $net,
                    'accounts' => $group['accounts'],
                ];
            } elseif (in_array($group['nature'], [AccountNature::LIABILITY->value, AccountNature::CAPITAL->value], true)) {
                $net = bcsub($group['group_credit'], $group['group_debit'], 2);
                $totalLiabilities = bcadd($totalLiabilities, $net, 2);
                $liabilities[] = [
                    'group_name' => $group['group_name'],
                    'amount' => $net,
                    'accounts' => $group['accounts'],
                ];
            }
        }

        $totalLiabilitiesWithPnl = bcadd($totalLiabilities, $pnl['signed_net_profit'], 2);

        return [
            'assets' => $assets,
            'liabilities' => $liabilities,
            'net_profit' => $pnl['signed_net_profit'],
            'is_profit' => $pnl['is_profit'],
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilitiesWithPnl,
            'is_balanced' => bccomp($totalAssets, $totalLiabilitiesWithPnl, 2) === 0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function groupSummary(int $groupId, ?string $asOfDate = null, ?int $financialYearId = null): array
    {
        $group = AccountGroup::withoutGlobalScope('company')
            ->with(['accounts' => fn ($q) => $q->withoutGlobalScope('company')->orderBy('name')])
            ->findOrFail($groupId);

        $resolvedFyId = $financialYearId ?? TenantContext::financialYearId();
        $asOf = $asOfDate ? Carbon::parse($this->parseDate($asOfDate)->toDateString()) : null;

        $rows = [];
        foreach ($group->accounts as $account) {
            $bal = $this->accountService->getAccountBalance($account, $asOf, $resolvedFyId);
            $rows[] = [
                'account_id' => $account->id,
                'name' => $account->localizedName(),
                'opening' => $bal['opening_amount'] . ' ' . strtoupper($bal['opening_dr_cr']->value),
                'debit' => $bal['period_debit'],
                'credit' => $bal['period_credit'],
                'closing' => $bal['closing_amount'],
                'closing_dr_cr' => $bal['closing_dr_cr']->value,
            ];
        }

        return [
            'group' => $group,
            'accounts' => $rows,
        ];
    }

    /**
     * Party-wise outstanding balances.
     *
     * @return list<array<string, mixed>>
     */
    public function partyOutstanding(?string $asOfDate = null, ?PartyType $type = null, ?int $companyId = null): array
    {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $resolvedFyId = TenantContext::financialYearId();
        $asOf = $asOfDate ? Carbon::parse($this->parseDate($asOfDate)->toDateString()) : null;

        $parties = Party::withoutGlobalScope('company')
            ->with(['area'])
            ->where('company_id', $resolvedCompanyId)
            ->when($type !== null, fn ($q) => $q->where('type', $type->value))
            ->orderBy('name')
            ->get();

        $accountsByParty = Account::withoutGlobalScope('company')
            ->where('company_id', $resolvedCompanyId)
            ->whereNotNull('party_id')
            ->get()
            ->groupBy('party_id');

        $rows = [];
        foreach ($parties as $party) {
            $partyAccounts = $accountsByParty->get($party->id, collect());
            $signedNet = '0.00';

            foreach ($partyAccounts as $acct) {
                $bal = $this->accountService->getAccountBalance($acct, $asOf, $resolvedFyId);
                $signedNet = bcadd($signedNet, $bal['signed_net'], 2);
            }

            if (bccomp($signedNet, '0.00', 2) === 0) {
                continue;
            }

            $rows[] = [
                'party_id' => $party->id,
                'code' => $party->code,
                'name' => $party->localizedName(),
                'type' => $party->type?->label() ?? (string) $party->type,
                'mobile' => $party->mobile,
                'area' => $party->area?->name,
                'balance' => ltrim($signedNet, '-') ?: '0.00',
                'dr_cr' => bccomp($signedNet, '0.00', 2) >= 0 ? 'dr' : 'cr',
            ];
        }

        return $rows;
    }
}
