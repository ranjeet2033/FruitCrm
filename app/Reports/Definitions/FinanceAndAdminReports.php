<?php

namespace App\Reports\Definitions;

use App\Reports\BaseReport;
use App\Reports\ConfigurableQueryReport;
use App\Support\TenantContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class FinanceAndAdminReports
{
    /**
     * @return list<BaseReport>
     */
    public static function all(): array
    {
        $cid = fn () => TenantContext::companyId();
        $dateFilter = function (Builder $q, array $f, string $col = 'date', ?string $branchCol = null): Builder {
            if (! empty($f['from_date'])) {
                $q->whereDate($col, '>=', $f['from_date']);
            }
            if (! empty($f['to_date'])) {
                $q->whereDate($col, '<=', $f['to_date']);
            }
            if ($branchCol !== null && ! empty($f['branch_id'])) {
                $q->where($branchCol, (int) $f['branch_id']);
            }

            return $q;
        };

        $sumTotals = function (Builder $q, array $sumCols): array {
            $exprs = [];
            foreach ($sumCols as $alias => $col) {
                $exprs[] = "COALESCE(SUM({$col}), 0) as {$alias}";
            }
            $row = (array) $q->selectRaw(implode(', ', $exprs))->first();

            return array_map(fn ($v) => number_format((float) $v, 2, '.', ''), $row);
        };

        return [
            // ================= ACCOUNTS =================
            new ConfigurableQueryReport(
                'accounts_day_book',
                'ACCOUNTS',
                __('m21.rep_accounts_day_book'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'voucher_no', 'label' => 'Voucher No'],
                    ['key' => 'type', 'label' => 'Type'],
                    ['key' => 'narration', 'label' => 'Narration'],
                    ['key' => 'total_debit', 'label' => 'Amount', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('vouchers')->where('company_id', $cid())->whereNull('deleted_at')->where('status', 'posted'),
                    $f,
                    'date',
                    'branch_id'
                )->select('date', 'voucher_no', 'type', 'narration', 'total_debit')->orderByDesc('date')->orderByDesc('id'),
                fn (array $f) => $sumTotals(
                    $dateFilter(DB::table('vouchers')->where('company_id', $cid())->whereNull('deleted_at')->where('status', 'posted'), $f, 'date', 'branch_id'),
                    ['total_debit' => 'total_debit']
                ),
            ),

            new ConfigurableQueryReport(
                'accounts_cash_book',
                'ACCOUNTS',
                __('m21.rep_accounts_cash_book'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'voucher_no', 'label' => 'Voucher'],
                    ['key' => 'narration', 'label' => 'Narration'],
                    ['key' => 'debit', 'label' => 'Receipt (Dr)', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'credit', 'label' => 'Payment (Cr)', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('voucher_lines as vl')->join('vouchers as v', 'v.id', '=', 'vl.voucher_id')
                        ->join('accounts as a', 'a.id', '=', 'vl.account_id')
                        ->where('v.company_id', $cid())->whereNull('v.deleted_at')->where('v.status', 'posted')->where('a.is_cash', true),
                    $f,
                    'v.date'
                )->select('v.date', 'v.voucher_no', 'vl.narration', 'vl.debit', 'vl.credit')->orderByDesc('v.date'),
            ),

            new ConfigurableQueryReport(
                'accounts_bank_book',
                'ACCOUNTS',
                __('m21.rep_accounts_bank_book'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'voucher_no', 'label' => 'Voucher'],
                    ['key' => 'account_name', 'label' => 'Bank'],
                    ['key' => 'debit', 'label' => 'Deposit (Dr)', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'credit', 'label' => 'Withdrawal (Cr)', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('voucher_lines as vl')->join('vouchers as v', 'v.id', '=', 'vl.voucher_id')
                        ->join('accounts as a', 'a.id', '=', 'vl.account_id')
                        ->where('v.company_id', $cid())->whereNull('v.deleted_at')->where('v.status', 'posted')->where('a.is_bank', true),
                    $f,
                    'v.date'
                )->select('v.date', 'v.voucher_no', 'a.name as account_name', 'vl.debit', 'vl.credit')->orderByDesc('v.date'),
            ),

            new ConfigurableQueryReport(
                'accounts_ledger',
                'ACCOUNTS',
                __('m21.rep_accounts_ledger'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'voucher_no', 'label' => 'Voucher'],
                    ['key' => 'account_name', 'label' => 'Account'],
                    ['key' => 'debit', 'label' => 'Debit', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'credit', 'label' => 'Credit', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('voucher_lines as vl')->join('vouchers as v', 'v.id', '=', 'vl.voucher_id')
                        ->join('accounts as a', 'a.id', '=', 'vl.account_id')
                        ->where('v.company_id', $cid())->whereNull('v.deleted_at')->where('v.status', 'posted'),
                    $f,
                    'v.date'
                )->select('v.date', 'v.voucher_no', 'a.name as account_name', 'vl.debit', 'vl.credit')->orderByDesc('v.date'),
            ),

            new ConfigurableQueryReport(
                'accounts_trial_balance',
                'ACCOUNTS',
                __('m21.rep_accounts_trial_balance'),
                ['date_range'],
                [
                    ['key' => 'account_name', 'label' => 'Account'],
                    ['key' => 'group_name', 'label' => 'Group'],
                    ['key' => 'total_debit', 'label' => 'Debit', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'total_credit', 'label' => 'Credit', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => DB::table('accounts as a')
                    ->join('account_groups as ag', 'ag.id', '=', 'a.group_id')
                    ->leftJoin('voucher_lines as vl', 'vl.account_id', '=', 'a.id')
                    ->leftJoin('vouchers as v', function ($j) use ($f) {
                        $j->on('v.id', '=', 'vl.voucher_id')->where('v.status', '=', 'posted')->whereNull('v.deleted_at');
                        if (! empty($f['to_date'])) {
                            $j->whereDate('v.date', '<=', $f['to_date']);
                        }
                    })
                    ->where('a.company_id', $cid())->whereNull('a.deleted_at')
                    ->selectRaw("a.name as account_name, ag.name as group_name, (CASE WHEN a.dr_cr = 'dr' THEN a.opening_balance ELSE 0 END) + COALESCE(SUM(CASE WHEN v.id IS NOT NULL THEN vl.debit ELSE 0 END), 0) as total_debit, (CASE WHEN a.dr_cr = 'cr' THEN a.opening_balance ELSE 0 END) + COALESCE(SUM(CASE WHEN v.id IS NOT NULL THEN vl.credit ELSE 0 END), 0) as total_credit")
                    ->groupBy('a.id', 'a.name', 'ag.name', 'a.opening_balance', 'a.dr_cr')
                    ->orderBy('ag.name')->orderBy('a.name'),
            ),

            new ConfigurableQueryReport(
                'accounts_pnl',
                'ACCOUNTS',
                __('m21.rep_accounts_pnl'),
                ['date_range'],
                [
                    ['key' => 'nature', 'label' => 'Nature'],
                    ['key' => 'group_name', 'label' => 'Group'],
                    ['key' => 'net_amount', 'label' => 'Amount', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('voucher_lines as vl')->join('vouchers as v', 'v.id', '=', 'vl.voucher_id')
                        ->join('accounts as a', 'a.id', '=', 'vl.account_id')
                        ->join('account_groups as ag', 'ag.id', '=', 'a.group_id')
                        ->where('v.company_id', $cid())->whereNull('v.deleted_at')->where('v.status', 'posted')
                        ->whereIn('ag.nature', ['income', 'expense']),
                    $f,
                    'v.date'
                )->selectRaw("ag.nature, ag.name as group_name, SUM(CASE WHEN ag.nature = 'income' THEN (vl.credit - vl.debit) ELSE (vl.debit - vl.credit) END) as net_amount")
                    ->groupBy('ag.nature', 'ag.name')->orderBy('ag.nature'),
            ),

            new ConfigurableQueryReport(
                'accounts_balance_sheet',
                'ACCOUNTS',
                __('m21.rep_accounts_balance_sheet'),
                [],
                [
                    ['key' => 'nature', 'label' => 'Nature'],
                    ['key' => 'group_name', 'label' => 'Group'],
                    ['key' => 'balance', 'label' => 'Balance', 'type' => 'money', 'align' => 'right'],
                ],
                fn () => DB::table('accounts as a')
                    ->join('account_groups as ag', 'ag.id', '=', 'a.group_id')
                    ->leftJoin('voucher_lines as vl', 'vl.account_id', '=', 'a.id')
                    ->leftJoin('vouchers as v', fn ($j) => $j->on('v.id', '=', 'vl.voucher_id')->where('v.status', '=', 'posted')->whereNull('v.deleted_at'))
                    ->where('a.company_id', $cid())->whereNull('a.deleted_at')
                    ->whereIn('ag.nature', ['asset', 'liability', 'capital'])
                    ->selectRaw("ag.nature, ag.name as group_name, COALESCE(SUM(CASE WHEN v.id IS NOT NULL THEN (vl.debit - vl.credit) ELSE 0 END), 0) as balance")
                    ->groupBy('ag.nature', 'ag.name')->orderBy('ag.nature'),
            ),

            new ConfigurableQueryReport(
                'accounts_group_summary',
                'ACCOUNTS',
                __('m21.rep_accounts_group_summary'),
                ['date_range'],
                [
                    ['key' => 'group_name', 'label' => 'Group'],
                    ['key' => 'debit', 'label' => 'Debit', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'credit', 'label' => 'Credit', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('voucher_lines as vl')->join('vouchers as v', 'v.id', '=', 'vl.voucher_id')
                        ->join('accounts as a', 'a.id', '=', 'vl.account_id')
                        ->join('account_groups as ag', 'ag.id', '=', 'a.group_id')
                        ->where('v.company_id', $cid())->whereNull('v.deleted_at')->where('v.status', 'posted'),
                    $f,
                    'v.date'
                )->selectRaw('ag.name as group_name, SUM(vl.debit) as debit, SUM(vl.credit) as credit')->groupBy('ag.id', 'ag.name'),
            ),

            new ConfigurableQueryReport(
                'accounts_expense_register',
                'ACCOUNTS',
                __('m21.rep_accounts_expense_register'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'expense_no', 'label' => 'Expense No'],
                    ['key' => 'head_name', 'label' => 'Head'],
                    ['key' => 'amount', 'label' => __('m21.col_amount'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('expenses as e')->join('expense_heads as eh', 'eh.id', '=', 'e.expense_head_id')
                        ->where('e.company_id', $cid())->whereNull('e.deleted_at'),
                    $f,
                    'e.date',
                    'e.branch_id'
                )->select('e.date', 'e.expense_no', 'eh.name as head_name', 'e.amount')->orderByDesc('e.date'),
                fn (array $f) => $sumTotals(
                    $dateFilter(DB::table('expenses as e')->where('e.company_id', $cid())->whereNull('e.deleted_at'), $f, 'e.date', 'e.branch_id'),
                    ['amount' => 'e.amount']
                ),
            ),

            new ConfigurableQueryReport(
                'accounts_cash_flow',
                'ACCOUNTS',
                __('m21.rep_accounts_cash_flow'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'inflow', 'label' => 'Cash/Bank Inflow', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'outflow', 'label' => 'Cash/Bank Outflow', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('voucher_lines as vl')->join('vouchers as v', 'v.id', '=', 'vl.voucher_id')
                        ->join('accounts as a', 'a.id', '=', 'vl.account_id')
                        ->where('v.company_id', $cid())->whereNull('v.deleted_at')->where('v.status', 'posted')
                        ->where(fn ($q) => $q->where('a.is_cash', true)->orWhere('a.is_bank', true)),
                    $f,
                    'v.date'
                )->selectRaw('v.date, SUM(vl.debit) as inflow, SUM(vl.credit) as outflow')->groupBy('v.date')->orderByDesc('v.date'),
            ),

            new ConfigurableQueryReport(
                'accounts_brs',
                'ACCOUNTS',
                __('m21.rep_accounts_brs'),
                ['date_range'],
                [
                    ['key' => 'txn_date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'description', 'label' => 'Description'],
                    ['key' => 'debit', 'label' => 'Debit', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'credit', 'label' => 'Credit', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'is_reconciled', 'label' => 'Reconciled'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('bank_statement_lines')->where('company_id', $cid())->whereNull('deleted_at'),
                    $f,
                    'txn_date'
                )->select('txn_date', 'description', 'debit', 'credit', 'is_reconciled')->orderByDesc('txn_date'),
            ),

            // ================= TAX =================
            new ConfigurableQueryReport(
                'tax_gstr_summary',
                'TAX',
                __('m21.rep_tax_gstr_summary'),
                ['date_range'],
                [
                    ['key' => 'gst_doc_type', 'label' => 'Doc Type'],
                    ['key' => 'bill_count', 'label' => __('m21.col_bills'), 'type' => 'number', 'align' => 'right'],
                    ['key' => 'taxable', 'label' => 'Taxable', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'cgst', 'label' => 'CGST', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'sgst', 'label' => 'SGST', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'igst', 'label' => 'IGST', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('sales')->where('company_id', $cid())->whereNull('deleted_at')->where('status', 'active'),
                    $f,
                    'date',
                    'branch_id'
                )->selectRaw('gst_doc_type, COUNT(*) as bill_count, SUM(sub_total) as taxable, SUM(cgst_amount) as cgst, SUM(sgst_amount) as sgst, SUM(igst_amount) as igst')
                    ->groupBy('gst_doc_type'),
            ),

            new ConfigurableQueryReport(
                'tax_sale_purchase_register',
                'TAX',
                __('m21.rep_tax_sale_purchase'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'bill_no', 'label' => __('m21.col_bill_no')],
                    ['key' => 'gst_doc_type', 'label' => 'Doc Type'],
                    ['key' => 'sub_total', 'label' => 'Taxable', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'total_gst_amount', 'label' => 'GST', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'total', 'label' => __('m21.col_total'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('sales')->where('company_id', $cid())->whereNull('deleted_at')->where('status', 'active'),
                    $f,
                    'date',
                    'branch_id'
                )->select('date', 'bill_no', 'gst_doc_type', 'sub_total', 'total_gst_amount', 'total')->orderByDesc('date'),
            ),

            new ConfigurableQueryReport(
                'tax_mandi_fee_statement',
                'TAX',
                __('m21.rep_tax_mandi_fee'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'item_name', 'label' => __('m21.col_item')],
                    ['key' => 'payer_type', 'label' => 'Payer'],
                    ['key' => 'sale_value', 'label' => 'Sale Value', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'fee_amount', 'label' => 'Mandi Fee', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('mandi_fee_entries as mf')->join('items as i', 'i.id', '=', 'mf.item_id')
                        ->where('mf.company_id', $cid())->whereNull('mf.deleted_at'),
                    $f,
                    'mf.date'
                )->select('mf.date', 'i.name as item_name', 'mf.payer_type', 'mf.sale_value', 'mf.fee_amount')->orderByDesc('mf.date'),
            ),

            new ConfigurableQueryReport(
                'tax_tds',
                'TAX',
                __('m21.rep_tax_tds'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'section_code', 'label' => 'Section'],
                    ['key' => 'party_name', 'label' => 'Party'],
                    ['key' => 'gross_amount', 'label' => 'Gross', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'tds_amount', 'label' => 'TDS', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('tds_deductions as td')->join('tds_sections as ts', 'ts.id', '=', 'td.tds_section_id')
                        ->join('parties as p', 'p.id', '=', 'td.party_id')
                        ->where('td.company_id', $cid())->whereNull('td.deleted_at'),
                    $f,
                    'td.date'
                )->select('td.date', 'ts.code as section_code', 'p.name as party_name', 'td.gross_amount', 'td.tds_amount')->orderByDesc('td.date'),
            ),

            // ================= STAFF =================
            new ConfigurableQueryReport(
                'staff_attendance',
                'STAFF',
                __('m21.rep_staff_attendance'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'employee_name', 'label' => 'Employee'],
                    ['key' => 'status', 'label' => 'Status'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('employee_attendances as ea')->join('employees as e', 'e.id', '=', 'ea.employee_id')
                        ->where('ea.company_id', $cid())->whereNull('ea.deleted_at'),
                    $f,
                    'ea.date'
                )->select('ea.date', 'e.name as employee_name', 'ea.status')->orderByDesc('ea.date'),
            ),

            new ConfigurableQueryReport(
                'staff_salary',
                'STAFF',
                __('m21.rep_staff_salary'),
                [],
                [
                    ['key' => 'month', 'label' => 'Month'],
                    ['key' => 'year', 'label' => 'Year'],
                    ['key' => 'employee_name', 'label' => 'Employee'],
                    ['key' => 'gross_salary', 'label' => 'Gross', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'net_salary', 'label' => 'Net', 'type' => 'money', 'align' => 'right'],
                ],
                fn () => DB::table('payroll_runs as pr')->join('employees as e', 'e.id', '=', 'pr.employee_id')
                    ->where('pr.company_id', $cid())->whereNull('pr.deleted_at')
                    ->select('pr.month', 'pr.year', 'e.name as employee_name', 'pr.gross_salary', 'pr.net_salary')->orderByDesc('pr.id'),
            ),

            new ConfigurableQueryReport(
                'staff_labour_payment',
                'STAFF',
                __('m21.rep_staff_labour_payment'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'labour_name', 'label' => 'Labour / Gang'],
                    ['key' => 'crates_handled', 'label' => 'Crates', 'type' => 'number', 'align' => 'right'],
                    ['key' => 'amount', 'label' => __('m21.col_amount'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('labour_work_logs as lw')->join('labours as l', 'l.id', '=', 'lw.labour_id')
                        ->where('lw.company_id', $cid())->whereNull('lw.deleted_at'),
                    $f,
                    'lw.date'
                )->select('lw.date', 'l.name as labour_name', 'lw.crates_count as crates_handled', 'lw.amount')->orderByDesc('lw.date'),
            ),

            // ================= ADMIN =================
            new ConfigurableQueryReport(
                'admin_user_activity',
                'ADMIN',
                __('m21.rep_admin_user_activity'),
                ['date_range'],
                [
                    ['key' => 'created_at', 'label' => __('m21.col_date')],
                    ['key' => 'log_name', 'label' => 'Module'],
                    ['key' => 'event', 'label' => 'Event'],
                    ['key' => 'description', 'label' => 'Description'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('activity_log')->where('company_id', $cid()),
                    $f,
                    'created_at'
                )->select('created_at', 'log_name', 'event', 'description')->orderByDesc('id'),
                null,
                'audit_logs.view',
            ),

            new ConfigurableQueryReport(
                'admin_edited_deleted',
                'ADMIN',
                __('m21.rep_admin_edited_deleted'),
                ['date_range'],
                [
                    ['key' => 'created_at', 'label' => __('m21.col_date')],
                    ['key' => 'log_name', 'label' => 'Module'],
                    ['key' => 'event', 'label' => 'Action'],
                    ['key' => 'description', 'label' => 'Description'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('activity_log')->where('company_id', $cid())->whereIn('event', ['updated', 'deleted']),
                    $f,
                    'created_at'
                )->select('created_at', 'log_name', 'event', 'description')->orderByDesc('id'),
                null,
                'audit_logs.view',
            ),

            new ConfigurableQueryReport(
                'admin_login_history',
                'ADMIN',
                __('m21.rep_admin_login_history'),
                ['date_range'],
                [
                    ['key' => 'occurred_at', 'label' => __('m21.col_date')],
                    ['key' => 'email', 'label' => 'Email'],
                    ['key' => 'event', 'label' => 'Event'],
                    ['key' => 'ip_address', 'label' => 'IP'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('login_histories')->where('company_id', $cid()),
                    $f,
                    'occurred_at'
                )->select('occurred_at', 'email', 'event', 'ip_address')->orderByDesc('id'),
                null,
                'login_histories.view',
            ),

            new ConfigurableQueryReport(
                'admin_backdated_entries',
                'ADMIN',
                __('m21.rep_admin_backdated'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => 'Entry Date', 'type' => 'date'],
                    ['key' => 'created_at', 'label' => 'Created At'],
                    ['key' => 'voucher_no', 'label' => 'Voucher No'],
                    ['key' => 'total_debit', 'label' => __('m21.col_amount'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('vouchers')->where('company_id', $cid())->whereNull('deleted_at')
                        ->whereRaw('DATE(created_at) > date'),
                    $f,
                    'date'
                )->select('date', 'created_at', 'voucher_no', 'total_debit')->orderByDesc('id'),
                null,
                'audit_logs.view',
            ),
        ];
    }
}
