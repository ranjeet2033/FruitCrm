<?php

namespace App\Reports\Definitions;

use App\Reports\BaseReport;
use App\Reports\ConfigurableQueryReport;
use App\Support\TenantContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class OperationsReports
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
            // ================= STOCK =================
            new ConfigurableQueryReport(
                'stock_lot_wise',
                'STOCK',
                __('m21.rep_stock_lot_wise'),
                ['item_id'],
                [
                    ['key' => 'lot_no', 'label' => 'Lot No'],
                    ['key' => 'item_name', 'label' => __('m21.col_item')],
                    ['key' => 'balance_qty', 'label' => 'Bal Qty', 'type' => 'number', 'align' => 'right'],
                    ['key' => 'balance_weight', 'label' => 'Bal Wt', 'type' => 'weight', 'align' => 'right'],
                ],
                fn (array $f) => DB::table('lots as l')->join('items as i', 'i.id', '=', 'l.item_id')
                    ->where('l.company_id', $cid())->whereNull('l.deleted_at')->where('l.balance_weight', '>', 0)
                    ->when(! empty($f['item_id']), fn ($q) => $q->where('l.item_id', $f['item_id']))
                    ->select('l.lot_no', 'i.name as item_name', 'l.balance_qty', 'l.balance_weight')->orderBy('l.lot_date'),
            ),

            new ConfigurableQueryReport(
                'stock_store_wise',
                'STOCK',
                __('m21.rep_stock_store_wise'),
                ['item_id'],
                [
                    ['key' => 'store_name', 'label' => 'Store'],
                    ['key' => 'item_name', 'label' => __('m21.col_item')],
                    ['key' => 'balance_qty', 'label' => 'Qty', 'type' => 'number', 'align' => 'right'],
                    ['key' => 'balance_weight', 'label' => __('m21.col_weight'), 'type' => 'weight', 'align' => 'right'],
                ],
                fn (array $f) => DB::table('lots as l')->join('stores as st', 'st.id', '=', 'l.store_id')
                    ->join('items as i', 'i.id', '=', 'l.item_id')
                    ->where('l.company_id', $cid())->whereNull('l.deleted_at')
                    ->when(! empty($f['item_id']), fn ($q) => $q->where('l.item_id', $f['item_id']))
                    ->selectRaw('st.name as store_name, i.name as item_name, SUM(l.balance_qty) as balance_qty, SUM(l.balance_weight) as balance_weight')
                    ->groupBy('l.store_id', 'st.name', 'l.item_id', 'i.name'),
            ),

            new ConfigurableQueryReport(
                'stock_ledger',
                'STOCK',
                __('m21.rep_stock_ledger'),
                ['date_range', 'item_id'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'item_name', 'label' => __('m21.col_item')],
                    ['key' => 'movement_type', 'label' => 'Type'],
                    ['key' => 'weight_in', 'label' => 'Wt In', 'type' => 'weight', 'align' => 'right'],
                    ['key' => 'weight_out', 'label' => 'Wt Out', 'type' => 'weight', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('stock_ledger as sl')->join('items as i', 'i.id', '=', 'sl.item_id')
                        ->where('sl.company_id', $cid())->whereNull('sl.deleted_at')
                        ->when(! empty($f['item_id']), fn ($q) => $q->where('sl.item_id', $f['item_id'])),
                    $f,
                    'sl.date'
                )->select('sl.date', 'i.name as item_name', 'sl.movement_type', 'sl.weight_in', 'sl.weight_out')->orderByDesc('sl.date'),
            ),

            new ConfigurableQueryReport(
                'stock_ageing',
                'STOCK',
                __('m21.rep_stock_ageing'),
                [],
                [
                    ['key' => 'lot_no', 'label' => 'Lot No'],
                    ['key' => 'lot_date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'item_name', 'label' => __('m21.col_item')],
                    ['key' => 'balance_weight', 'label' => 'Bal Wt', 'type' => 'weight', 'align' => 'right'],
                ],
                fn () => DB::table('lots as l')->join('items as i', 'i.id', '=', 'l.item_id')
                    ->where('l.company_id', $cid())->whereNull('l.deleted_at')->where('l.balance_weight', '>', 0)
                    ->select('l.lot_no', 'l.lot_date', 'i.name as item_name', 'l.balance_weight')->orderBy('l.lot_date'),
            ),

            new ConfigurableQueryReport(
                'stock_wastage',
                'STOCK',
                __('m21.rep_stock_wastage'),
                ['date_range', 'item_id'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'item_name', 'label' => __('m21.col_item')],
                    ['key' => 'reason_type', 'label' => 'Reason'],
                    ['key' => 'weight', 'label' => __('m21.col_weight'), 'type' => 'weight', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('stock_adjustments as sa')->join('items as i', 'i.id', '=', 'sa.item_id')
                        ->where('sa.company_id', $cid())->whereNull('sa.deleted_at')
                        ->when(! empty($f['item_id']), fn ($q) => $q->where('sa.item_id', $f['item_id'])),
                    $f,
                    'sa.date'
                )->select('sa.date', 'i.name as item_name', 'sa.adjustment_type as reason_type', 'sa.weight')->orderByDesc('sa.date'),
            ),

            new ConfigurableQueryReport(
                'stock_transfers',
                'STOCK',
                __('m21.rep_stock_transfers'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'transfer_no', 'label' => 'Transfer No'],
                    ['key' => 'transfer_type', 'label' => 'Type'],
                    ['key' => 'status', 'label' => 'Status'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('stock_transfers')->where('company_id', $cid())->whereNull('deleted_at'),
                    $f
                )->select('date', 'transfer_no', 'transfer_type', 'status')->orderByDesc('date'),
            ),

            new ConfigurableQueryReport(
                'stock_variance',
                'STOCK',
                __('m21.rep_stock_variance'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'item_name', 'label' => __('m21.col_item')],
                    ['key' => 'qty', 'label' => __('m21.col_qty'), 'type' => 'number', 'align' => 'right'],
                    ['key' => 'weight', 'label' => __('m21.col_weight'), 'type' => 'weight', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('stock_adjustments as sa')->join('items as i', 'i.id', '=', 'sa.item_id')
                        ->where('sa.company_id', $cid())->whereNull('sa.deleted_at')->where('sa.adjustment_type', 'variance'),
                    $f,
                    'sa.date'
                )->select('sa.date', 'i.name as item_name', 'sa.qty', 'sa.weight')->orderByDesc('sa.date'),
            ),

            new ConfigurableQueryReport(
                'stock_crates_in_stock',
                'STOCK',
                __('m21.rep_stock_crates'),
                [],
                [
                    ['key' => 'crate_name', 'label' => 'Crate Type'],
                    ['key' => 'qty_in_stock', 'label' => 'Qty in Stock', 'type' => 'number', 'align' => 'right'],
                ],
                fn () => DB::table('crate_stocks as cs')->join('crate_types as ct', 'ct.id', '=', 'cs.crate_type_id')
                    ->where('cs.company_id', $cid())->whereNull('cs.deleted_at')
                    ->select('ct.name as crate_name', 'cs.in_godown_qty as qty_in_stock'),
            ),

            // ================= CRATES =================
            new ConfigurableQueryReport(
                'crates_party_balance',
                'CRATES',
                __('m21.rep_crates_party_balance'),
                ['party_id'],
                [
                    ['key' => 'party_name', 'label' => 'Party'],
                    ['key' => 'crate_name', 'label' => 'Crate Type'],
                    ['key' => 'balance', 'label' => 'Balance', 'type' => 'number', 'align' => 'right'],
                ],
                fn (array $f) => DB::table('crate_transactions as ct')
                    ->join('parties as p', 'p.id', '=', 'ct.party_id')
                    ->join('crate_types as ctype', 'ctype.id', '=', 'ct.crate_type_id')
                    ->where('ct.company_id', $cid())->whereNull('ct.deleted_at')
                    ->when(! empty($f['party_id']), fn ($q) => $q->where('ct.party_id', $f['party_id']))
                    ->selectRaw('p.name as party_name, ctype.name as crate_name, SUM(ct.issued - ct.received) as balance')
                    ->groupBy('ct.party_id', 'p.name', 'ct.crate_type_id', 'ctype.name')->orderByDesc('balance'),
            ),

            new ConfigurableQueryReport(
                'crates_movement',
                'CRATES',
                __('m21.rep_crates_movement'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'party_name', 'label' => 'Party'],
                    ['key' => 'issued', 'label' => 'Issued', 'type' => 'number', 'align' => 'right'],
                    ['key' => 'received', 'label' => 'Received', 'type' => 'number', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('crate_transactions as ct')->join('parties as p', 'p.id', '=', 'ct.party_id')
                        ->where('ct.company_id', $cid())->whereNull('ct.deleted_at')
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('ct.party_id', $f['party_id'])),
                    $f,
                    'ct.date'
                )->select('ct.date', 'p.name as party_name', 'ct.issued', 'ct.received')->orderByDesc('ct.date'),
            ),

            new ConfigurableQueryReport(
                'crates_lost',
                'CRATES',
                __('m21.rep_crates_lost'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'party_name', 'label' => 'Party'],
                    ['key' => 'received', 'label' => 'Settled/Lost Qty', 'type' => 'number', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('crate_transactions as ct')->join('parties as p', 'p.id', '=', 'ct.party_id')
                        ->where('ct.company_id', $cid())->whereNull('ct.deleted_at')->where('ct.ref_type', 'lost_crate'),
                    $f,
                    'ct.date'
                )->select('ct.date', 'p.name as party_name', 'ct.received')->orderByDesc('ct.date'),
            ),

            // ================= PROFIT (OWNER ONLY) =================
            new ConfigurableQueryReport(
                'profit_challan',
                'PROFIT',
                __('m21.rep_profit_challan'),
                ['date_range'],
                [
                    ['key' => 'challan_no', 'label' => 'Challan No'],
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'sale_amount', 'label' => 'Sale Value', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'freight_amount', 'label' => 'Freight', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('challans as c')
                        ->leftJoin('challan_lines as cl', 'cl.challan_id', '=', 'c.id')
                        ->leftJoin('lots as l', 'l.challan_line_id', '=', 'cl.id')
                        ->leftJoin('sale_lines as sl', 'sl.lot_id', '=', 'l.id')
                        ->where('c.company_id', $cid())->whereNull('c.deleted_at')->where('c.status', '!=', 'cancelled'),
                    $f,
                    'c.date',
                    'c.branch_id'
                )->selectRaw('c.challan_no, c.date, COALESCE(SUM(sl.amount), 0) as sale_amount, c.freight_amount')
                    ->groupBy('c.id', 'c.challan_no', 'c.date', 'c.freight_amount')->orderByDesc('c.date'),
                null,
                'profit_reports.view',
                true,
            ),

            new ConfigurableQueryReport(
                'profit_item_margin',
                'PROFIT',
                __('m21.rep_profit_item_margin'),
                ['date_range', 'item_id'],
                [
                    ['key' => 'item_name', 'label' => __('m21.col_item')],
                    ['key' => 'sale_value', 'label' => 'Sale Value', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('sale_lines as sl')->join('sales as s', 's.id', '=', 'sl.sale_id')
                        ->join('items as i', 'i.id', '=', 'sl.item_id')
                        ->where('s.company_id', $cid())->whereNull('s.deleted_at')->where('s.status', 'active')
                        ->when(! empty($f['item_id']), fn ($q) => $q->where('sl.item_id', $f['item_id'])),
                    $f,
                    's.date'
                )->selectRaw('i.name as item_name, SUM(sl.amount) as sale_value')->groupBy('sl.item_id', 'i.name'),
                null,
                'profit_reports.view',
                true,
            ),

            new ConfigurableQueryReport(
                'profit_supplier_margin',
                'PROFIT',
                __('m21.rep_profit_supplier_margin'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'supplier_name', 'label' => __('m21.col_supplier')],
                    ['key' => 'commission_earned', 'label' => 'Commission', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('pattis as pt')->join('parties as p', 'p.id', '=', 'pt.supplier_id')
                        ->where('pt.company_id', $cid())->whereNull('pt.deleted_at')->where('pt.status', '!=', 'cancelled'),
                    $f,
                    'pt.to_date',
                    'pt.branch_id'
                )->selectRaw('p.name as supplier_name, SUM(pt.total_commission) as commission_earned')->groupBy('pt.supplier_id', 'p.name'),
                null,
                'profit_reports.view',
                true,
            ),

            new ConfigurableQueryReport(
                'profit_commission_income',
                'PROFIT',
                __('m21.rep_profit_commission_income'),
                ['date_range'],
                [
                    ['key' => 'to_date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'total_commission', 'label' => 'Commission', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('pattis')->where('company_id', $cid())->whereNull('deleted_at')->where('status', '!=', 'cancelled'),
                    $f,
                    'to_date',
                    'branch_id'
                )->selectRaw('to_date, SUM(total_commission) as total_commission')->groupBy('to_date')->orderByDesc('to_date'),
                null,
                'profit_reports.view',
                true,
            ),

            new ConfigurableQueryReport(
                'profit_adjustment_margin',
                'PROFIT',
                __('m21.rep_profit_adjustment_margin'),
                ['date_range'],
                [
                    ['key' => 'sale_date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'actual_amt', 'label' => 'Actual Sale', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'supplier_amt', 'label' => 'Supplier Patti', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'margin', 'label' => 'Adj Margin', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('sale_line_supplier_views as sv')
                        ->join('sale_lines as sl', 'sl.id', '=', 'sv.sale_line_id')
                        ->join('sales as s', 's.id', '=', 'sl.sale_id')
                        ->where('s.company_id', $cid())->whereNull('s.deleted_at'),
                    $f,
                    's.date'
                )->selectRaw('s.date as sale_date, SUM(sl.amount) as actual_amt, SUM(sv.supplier_amount) as supplier_amt, SUM(sl.amount - sv.supplier_amount) as margin')
                    ->groupBy('s.date')->orderByDesc('s.date'),
                null,
                'adjustment_reports.view',
                true,
            ),

            new ConfigurableQueryReport(
                'profit_daily',
                'PROFIT',
                __('m21.rep_profit_daily'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'income', 'label' => 'Income', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'expense', 'label' => 'Expense', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('voucher_lines as vl')
                        ->join('vouchers as v', 'v.id', '=', 'vl.voucher_id')
                        ->join('accounts as a', 'a.id', '=', 'vl.account_id')
                        ->join('account_groups as ag', 'ag.id', '=', 'a.group_id')
                        ->where('v.company_id', $cid())->whereNull('v.deleted_at')->where('v.status', 'posted'),
                    $f,
                    'v.date'
                )->selectRaw("v.date, SUM(CASE WHEN ag.nature = 'income' THEN (vl.credit - vl.debit) ELSE 0 END) as income, SUM(CASE WHEN ag.nature = 'expense' THEN (vl.debit - vl.credit) ELSE 0 END) as expense")
                    ->groupBy('v.date')->orderByDesc('v.date'),
                null,
                'profit_reports.view',
                true,
            ),

            new ConfigurableQueryReport(
                'profit_monthly_trend',
                'PROFIT',
                __('m21.rep_profit_monthly_trend'),
                ['date_range'],
                [
                    ['key' => 'month_ym', 'label' => 'Month'],
                    ['key' => 'income', 'label' => 'Income', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'expense', 'label' => 'Expense', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('voucher_lines as vl')
                        ->join('vouchers as v', 'v.id', '=', 'vl.voucher_id')
                        ->join('accounts as a', 'a.id', '=', 'vl.account_id')
                        ->join('account_groups as ag', 'ag.id', '=', 'a.group_id')
                        ->where('v.company_id', $cid())->whereNull('v.deleted_at')->where('v.status', 'posted'),
                    $f,
                    'v.date'
                )->selectRaw("SUBSTR(v.date, 1, 7) as month_ym, SUM(CASE WHEN ag.nature = 'income' THEN (vl.credit - vl.debit) ELSE 0 END) as income, SUM(CASE WHEN ag.nature = 'expense' THEN (vl.debit - vl.credit) ELSE 0 END) as expense")
                    ->groupBy('month_ym')->orderByDesc('month_ym'),
                null,
                'profit_reports.view',
                true,
            ),

            // ================= RETAIL =================
            new ConfigurableQueryReport(
                'retail_counter_wise',
                'RETAIL',
                __('m21.rep_retail_counter_wise'),
                ['date_range'],
                [
                    ['key' => 'counter_name', 'label' => 'Counter'],
                    ['key' => 'bills', 'label' => __('m21.col_bills'), 'type' => 'number', 'align' => 'right'],
                    ['key' => 'total', 'label' => __('m21.col_total'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('retail_sales as rs')->leftJoin('pos_counters as pc', 'pc.id', '=', 'rs.counter_id')
                        ->where('rs.company_id', $cid())->whereNull('rs.deleted_at')->where('rs.status', 'active'),
                    $f,
                    'rs.date',
                    'rs.branch_id'
                )->selectRaw("COALESCE(pc.name, 'Default') as counter_name, COUNT(*) as bills, SUM(rs.total) as total")
                    ->groupBy('rs.counter_id', 'pc.name'),
            ),

            new ConfigurableQueryReport(
                'retail_item_wise',
                'RETAIL',
                __('m21.rep_retail_item_wise'),
                ['date_range', 'item_id'],
                [
                    ['key' => 'item_name', 'label' => __('m21.col_item')],
                    ['key' => 'weight', 'label' => __('m21.col_weight'), 'type' => 'weight', 'align' => 'right'],
                    ['key' => 'amount', 'label' => __('m21.col_amount'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('retail_sale_lines as rsl')->join('retail_sales as rs', 'rs.id', '=', 'rsl.retail_sale_id')
                        ->join('items as i', 'i.id', '=', 'rsl.item_id')
                        ->where('rs.company_id', $cid())->whereNull('rs.deleted_at')->where('rs.status', 'active')
                        ->when(! empty($f['item_id']), fn ($q) => $q->where('rsl.item_id', $f['item_id'])),
                    $f,
                    'rs.date'
                )->selectRaw('i.name as item_name, SUM(rsl.weight) as weight, SUM(rsl.amount) as amount')->groupBy('rsl.item_id', 'i.name'),
            ),

            new ConfigurableQueryReport(
                'retail_shifts',
                'RETAIL',
                __('m21.rep_retail_shifts'),
                [],
                [
                    ['key' => 'id', 'label' => 'Shift #'],
                    ['key' => 'counter_name', 'label' => 'Counter'],
                    ['key' => 'status', 'label' => 'Status'],
                    ['key' => 'opening_cash', 'label' => 'Opening', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'closing_cash_counted', 'label' => 'Closing', 'type' => 'money', 'align' => 'right'],
                ],
                fn () => DB::table('pos_shifts as ps')->join('pos_counters as pc', 'pc.id', '=', 'ps.counter_id')
                    ->where('ps.company_id', $cid())->whereNull('ps.deleted_at')
                    ->select('ps.id', 'pc.name as counter_name', 'ps.status', 'ps.opening_cash', 'ps.closing_cash_counted')->orderByDesc('ps.id'),
            ),

            new ConfigurableQueryReport(
                'retail_wastage',
                'RETAIL',
                __('m21.rep_retail_wastage'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'item_name', 'label' => __('m21.col_item')],
                    ['key' => 'reason_type', 'label' => 'Reason'],
                    ['key' => 'weight', 'label' => __('m21.col_weight'), 'type' => 'weight', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('retail_wastages as rw')->join('items as i', 'i.id', '=', 'rw.item_id')
                        ->where('rw.company_id', $cid())->whereNull('rw.deleted_at'),
                    $f,
                    'rw.date'
                )->select('rw.date', 'i.name as item_name', 'rw.reason_type', 'rw.weight')->orderByDesc('rw.date'),
            ),

            new ConfigurableQueryReport(
                'retail_loyalty',
                'RETAIL',
                __('m21.rep_retail_loyalty'),
                [],
                [
                    ['key' => 'party_name', 'label' => __('m21.col_customer')],
                    ['key' => 'tier', 'label' => 'Tier'],
                    ['key' => 'points_balance', 'label' => 'Points', 'type' => 'money', 'align' => 'right'],
                ],
                fn () => DB::table('loyalty_accounts as la')->join('parties as p', 'p.id', '=', 'la.party_id')
                    ->where('la.company_id', $cid())->whereNull('la.deleted_at')
                    ->select('p.name as party_name', 'la.tier', 'la.points_balance')->orderByDesc('la.points_balance'),
            ),

            new ConfigurableQueryReport(
                'retail_delivery',
                'RETAIL',
                __('m21.rep_retail_delivery'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'bill_no', 'label' => __('m21.col_bill_no')],
                    ['key' => 'delivery_boy_name', 'label' => 'Delivery Boy'],
                    ['key' => 'delivery_status', 'label' => 'Status'],
                    ['key' => 'total', 'label' => __('m21.col_total'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('retail_sales')->where('company_id', $cid())->whereNull('deleted_at')->where('is_home_delivery', true),
                    $f
                )->select('date', 'bill_no', 'delivery_boy_name', 'delivery_status', 'total')->orderByDesc('date'),
            ),
        ];
    }
}
