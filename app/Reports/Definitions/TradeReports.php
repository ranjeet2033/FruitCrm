<?php

namespace App\Reports\Definitions;

use App\Reports\BaseReport;
use App\Reports\ConfigurableQueryReport;
use App\Support\TenantContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class TradeReports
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
            // ================= SALES =================
            new ConfigurableQueryReport(
                'sales_daily_register',
                'SALES',
                __('m21.rep_sales_daily_register'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'bill_count', 'label' => __('m21.col_bills'), 'type' => 'number', 'align' => 'right'],
                    ['key' => 'sub_total', 'label' => __('m21.col_subtotal'), 'type' => 'money', 'align' => 'right'],
                    ['key' => 'total', 'label' => __('m21.col_total'), 'type' => 'money', 'align' => 'right'],
                    ['key' => 'paid_amount', 'label' => __('m21.col_paid'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('sales')->where('company_id', $cid())->whereNull('deleted_at')->where('status', 'active'),
                    $f,
                    'date',
                    'branch_id'
                )->selectRaw('date, COUNT(*) as bill_count, SUM(sub_total) as sub_total, SUM(total) as total, SUM(paid_amount) as paid_amount')
                    ->groupBy('date')->orderByDesc('date'),
                fn (array $f) => $sumTotals(
                    $dateFilter(DB::table('sales')->where('company_id', $cid())->whereNull('deleted_at')->where('status', 'active'), $f, 'date', 'branch_id'),
                    ['sub_total' => 'sub_total', 'total' => 'total', 'paid_amount' => 'paid_amount']
                ),
            ),

            new ConfigurableQueryReport(
                'sales_customer_wise',
                'SALES',
                __('m21.rep_sales_customer_wise'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'party_name', 'label' => __('m21.col_customer')],
                    ['key' => 'bill_count', 'label' => __('m21.col_bills'), 'type' => 'number', 'align' => 'right'],
                    ['key' => 'total', 'label' => __('m21.col_total'), 'type' => 'money', 'align' => 'right'],
                    ['key' => 'paid_amount', 'label' => __('m21.col_paid'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('sales as s')
                        ->leftJoin('parties as p', 'p.id', '=', 's.customer_id')
                        ->where('s.company_id', $cid())->whereNull('s.deleted_at')->where('s.status', 'active')
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('s.customer_id', $f['party_id'])),
                    $f,
                    's.date',
                    's.branch_id'
                )->selectRaw("COALESCE(p.name, s.walk_in_name, 'Walk-in') as party_name, COUNT(*) as bill_count, SUM(s.total) as total, SUM(s.paid_amount) as paid_amount")
                    ->groupBy('s.customer_id', 'p.name', 's.walk_in_name')->orderByDesc('total'),
                fn (array $f) => $sumTotals(
                    $dateFilter(
                        DB::table('sales as s')->where('s.company_id', $cid())->whereNull('s.deleted_at')->where('s.status', 'active')
                            ->when(! empty($f['party_id']), fn ($q) => $q->where('s.customer_id', $f['party_id'])),
                        $f,
                        's.date',
                        's.branch_id'
                    ),
                    ['total' => 's.total', 'paid_amount' => 's.paid_amount']
                ),
            ),

            new ConfigurableQueryReport(
                'sales_item_wise',
                'SALES',
                __('m21.rep_sales_item_wise'),
                ['date_range', 'item_id'],
                [
                    ['key' => 'item_name', 'label' => __('m21.col_item')],
                    ['key' => 'qty', 'label' => __('m21.col_qty'), 'type' => 'number', 'align' => 'right'],
                    ['key' => 'weight', 'label' => __('m21.col_weight'), 'type' => 'weight', 'align' => 'right'],
                    ['key' => 'amount', 'label' => __('m21.col_amount'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('sale_lines as sl')
                        ->join('sales as s', 's.id', '=', 'sl.sale_id')
                        ->join('items as i', 'i.id', '=', 'sl.item_id')
                        ->where('s.company_id', $cid())->whereNull('s.deleted_at')->whereNull('sl.deleted_at')->where('s.status', 'active')
                        ->when(! empty($f['item_id']), fn ($q) => $q->where('sl.item_id', $f['item_id'])),
                    $f,
                    's.date',
                    's.branch_id'
                )->selectRaw('i.name as item_name, SUM(sl.qty) as qty, SUM(sl.weight) as weight, SUM(sl.amount) as amount')
                    ->groupBy('sl.item_id', 'i.name')->orderByDesc('amount'),
                fn (array $f) => $sumTotals(
                    $dateFilter(
                        DB::table('sale_lines as sl')->join('sales as s', 's.id', '=', 'sl.sale_id')
                            ->where('s.company_id', $cid())->whereNull('s.deleted_at')->whereNull('sl.deleted_at')->where('s.status', 'active')
                            ->when(! empty($f['item_id']), fn ($q) => $q->where('sl.item_id', $f['item_id'])),
                        $f,
                        's.date',
                        's.branch_id'
                    ),
                    ['amount' => 'sl.amount']
                ),
            ),

            new ConfigurableQueryReport(
                'sales_area_wise',
                'SALES',
                __('m21.rep_sales_area_wise'),
                ['date_range', 'area_id'],
                [
                    ['key' => 'area_name', 'label' => __('m21.col_area')],
                    ['key' => 'bill_count', 'label' => __('m21.col_bills'), 'type' => 'number', 'align' => 'right'],
                    ['key' => 'total', 'label' => __('m21.col_total'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('sales as s')
                        ->leftJoin('parties as p', 'p.id', '=', 's.customer_id')
                        ->leftJoin('areas as a', 'a.id', '=', 'p.area_id')
                        ->where('s.company_id', $cid())->whereNull('s.deleted_at')->where('s.status', 'active')
                        ->when(! empty($f['area_id']), fn ($q) => $q->where('p.area_id', $f['area_id'])),
                    $f,
                    's.date'
                )->selectRaw("COALESCE(a.name, 'Unassigned') as area_name, COUNT(*) as bill_count, SUM(s.total) as total")
                    ->groupBy('p.area_id', 'a.name')->orderByDesc('total'),
                fn (array $f) => $sumTotals(
                    $dateFilter(
                        DB::table('sales as s')->leftJoin('parties as p', 'p.id', '=', 's.customer_id')
                            ->where('s.company_id', $cid())->whereNull('s.deleted_at')->where('s.status', 'active')
                            ->when(! empty($f['area_id']), fn ($q) => $q->where('p.area_id', $f['area_id'])),
                        $f,
                        's.date'
                    ),
                    ['total' => 's.total']
                ),
            ),

            new ConfigurableQueryReport(
                'sales_salesman_wise',
                'SALES',
                __('m21.rep_sales_salesman_wise'),
                ['date_range', 'salesman_id'],
                [
                    ['key' => 'salesman_name', 'label' => __('m21.col_salesman')],
                    ['key' => 'bill_count', 'label' => __('m21.col_bills'), 'type' => 'number', 'align' => 'right'],
                    ['key' => 'total', 'label' => __('m21.col_total'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('sales as s')
                        ->leftJoin('salesmen as sm', 'sm.id', '=', 's.salesman_id')
                        ->where('s.company_id', $cid())->whereNull('s.deleted_at')->where('s.status', 'active')
                        ->when(! empty($f['salesman_id']), fn ($q) => $q->where('s.salesman_id', $f['salesman_id'])),
                    $f,
                    's.date'
                )->selectRaw("COALESCE(sm.name, 'Direct') as salesman_name, COUNT(*) as bill_count, SUM(s.total) as total")
                    ->groupBy('s.salesman_id', 'sm.name')->orderByDesc('total'),
                fn (array $f) => $sumTotals(
                    $dateFilter(
                        DB::table('sales as s')->where('s.company_id', $cid())->whereNull('s.deleted_at')->where('s.status', 'active')
                            ->when(! empty($f['salesman_id']), fn ($q) => $q->where('s.salesman_id', $f['salesman_id'])),
                        $f,
                        's.date'
                    ),
                    ['total' => 's.total']
                ),
            ),

            new ConfigurableQueryReport(
                'sales_bill_wise',
                'SALES',
                __('m21.rep_sales_bill_wise'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'bill_no', 'label' => __('m21.col_bill_no')],
                    ['key' => 'customer_name', 'label' => __('m21.col_customer')],
                    ['key' => 'total', 'label' => __('m21.col_total'), 'type' => 'money', 'align' => 'right'],
                    ['key' => 'paid_amount', 'label' => __('m21.col_paid'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('sales as s')->leftJoin('parties as p', 'p.id', '=', 's.customer_id')
                        ->where('s.company_id', $cid())->whereNull('s.deleted_at')->where('s.status', 'active')
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('s.customer_id', $f['party_id'])),
                    $f,
                    's.date',
                    's.branch_id'
                )->selectRaw("s.date, s.bill_no, COALESCE(p.name, s.walk_in_name, 'Walk-in') as customer_name, s.total, s.paid_amount")
                    ->orderByDesc('s.date')->orderByDesc('s.id'),
                fn (array $f) => $sumTotals(
                    $dateFilter(
                        DB::table('sales as s')->where('s.company_id', $cid())->whereNull('s.deleted_at')->where('s.status', 'active')
                            ->when(! empty($f['party_id']), fn ($q) => $q->where('s.customer_id', $f['party_id'])),
                        $f,
                        's.date',
                        's.branch_id'
                    ),
                    ['total' => 's.total', 'paid_amount' => 's.paid_amount']
                ),
            ),

            new ConfigurableQueryReport(
                'sales_rate_analysis',
                'SALES',
                __('m21.rep_sales_rate_analysis'),
                ['date_range', 'item_id'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'item_name', 'label' => __('m21.col_item')],
                    ['key' => 'min_rate', 'label' => 'Min Rate', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'max_rate', 'label' => 'Max Rate', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'avg_rate', 'label' => 'Avg Rate', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('sale_lines as sl')
                        ->join('sales as s', 's.id', '=', 'sl.sale_id')
                        ->join('items as i', 'i.id', '=', 'sl.item_id')
                        ->where('s.company_id', $cid())->whereNull('s.deleted_at')->whereNull('sl.deleted_at')->where('s.status', 'active')
                        ->when(! empty($f['item_id']), fn ($q) => $q->where('sl.item_id', $f['item_id'])),
                    $f,
                    's.date'
                )->selectRaw('s.date, i.name as item_name, MIN(sl.rate) as min_rate, MAX(sl.rate) as max_rate, AVG(sl.rate) as avg_rate')
                    ->groupBy('s.date', 'sl.item_id', 'i.name')->orderByDesc('s.date'),
            ),

            new ConfigurableQueryReport(
                'sales_returns',
                'SALES',
                __('m21.rep_sales_returns'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'bill_no', 'label' => __('m21.col_bill_no')],
                    ['key' => 'item_name', 'label' => __('m21.col_item')],
                    ['key' => 'weight', 'label' => __('m21.col_weight'), 'type' => 'weight', 'align' => 'right'],
                    ['key' => 'amount', 'label' => __('m21.col_amount'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('sale_lines as sl')
                        ->join('sales as s', 's.id', '=', 'sl.sale_id')
                        ->join('items as i', 'i.id', '=', 'sl.item_id')
                        ->where('s.company_id', $cid())->whereNull('s.deleted_at')->whereNull('sl.deleted_at')->where('sl.is_return', true)
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('s.customer_id', $f['party_id'])),
                    $f,
                    's.date'
                )->select('s.date', 's.bill_no', 'i.name as item_name', 'sl.weight', 'sl.amount')->orderByDesc('s.date'),
                fn (array $f) => $sumTotals(
                    $dateFilter(
                        DB::table('sale_lines as sl')->join('sales as s', 's.id', '=', 'sl.sale_id')
                            ->where('s.company_id', $cid())->whereNull('s.deleted_at')->whereNull('sl.deleted_at')->where('sl.is_return', true),
                        $f,
                        's.date'
                    ),
                    ['amount' => 'sl.amount']
                ),
            ),

            new ConfigurableQueryReport(
                'sales_hourly_pattern',
                'SALES',
                __('m21.rep_sales_hourly_pattern'),
                ['date_range'],
                [
                    ['key' => 'hour_bucket', 'label' => 'Hour'],
                    ['key' => 'bill_count', 'label' => __('m21.col_bills'), 'type' => 'number', 'align' => 'right'],
                    ['key' => 'total', 'label' => __('m21.col_total'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('sales')->where('company_id', $cid())->whereNull('deleted_at')->where('status', 'active'),
                    $f
                )->selectRaw("SUBSTR(COALESCE(time, '00:00'), 1, 2) as hour_bucket, COUNT(*) as bill_count, SUM(total) as total")
                    ->groupBy('hour_bucket')->orderBy('hour_bucket'),
                fn (array $f) => $sumTotals(
                    $dateFilter(DB::table('sales')->where('company_id', $cid())->whereNull('deleted_at')->where('status', 'active'), $f),
                    ['total' => 'total']
                ),
            ),

            // ================= INWARD =================
            new ConfigurableQueryReport(
                'inward_challan_register',
                'INWARD',
                __('m21.rep_inward_challan_register'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'challan_no', 'label' => 'Challan No'],
                    ['key' => 'total_crates', 'label' => 'Crates', 'type' => 'number', 'align' => 'right'],
                    ['key' => 'total_net_weight', 'label' => __('m21.col_weight'), 'type' => 'weight', 'align' => 'right'],
                    ['key' => 'freight_amount', 'label' => 'Freight', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('challans')->where('company_id', $cid())->whereNull('deleted_at')->where('status', '!=', 'cancelled'),
                    $f,
                    'date',
                    'branch_id'
                )->select('date', 'challan_no', 'total_crates', 'total_net_weight', 'freight_amount')->orderByDesc('date'),
                fn (array $f) => $sumTotals(
                    $dateFilter(DB::table('challans')->where('company_id', $cid())->whereNull('deleted_at')->where('status', '!=', 'cancelled'), $f, 'date', 'branch_id'),
                    ['freight_amount' => 'freight_amount']
                ),
            ),

            new ConfigurableQueryReport(
                'inward_vehicle_wise',
                'INWARD',
                __('m21.rep_inward_vehicle_wise'),
                ['date_range'],
                [
                    ['key' => 'vehicle_no', 'label' => 'Vehicle'],
                    ['key' => 'trips', 'label' => 'Trips', 'type' => 'number', 'align' => 'right'],
                    ['key' => 'total_net_weight', 'label' => __('m21.col_weight'), 'type' => 'weight', 'align' => 'right'],
                    ['key' => 'freight_amount', 'label' => 'Freight', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('challans as c')->leftJoin('vehicles as v', 'v.id', '=', 'c.vehicle_id')
                        ->where('c.company_id', $cid())->whereNull('c.deleted_at')->where('c.status', '!=', 'cancelled'),
                    $f,
                    'c.date',
                    'c.branch_id'
                )->selectRaw("COALESCE(v.number, 'Unassigned') as vehicle_no, COUNT(*) as trips, SUM(c.total_net_weight) as total_net_weight, SUM(c.freight_amount) as freight_amount")
                    ->groupBy('c.vehicle_id', 'v.number')->orderByDesc('trips'),
                fn (array $f) => $sumTotals(
                    $dateFilter(DB::table('challans as c')->where('c.company_id', $cid())->whereNull('c.deleted_at')->where('c.status', '!=', 'cancelled'), $f, 'c.date', 'c.branch_id'),
                    ['freight_amount' => 'c.freight_amount']
                ),
            ),

            new ConfigurableQueryReport(
                'inward_supplier_wise',
                'INWARD',
                __('m21.rep_inward_supplier_wise'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'supplier_name', 'label' => __('m21.col_supplier')],
                    ['key' => 'qty_units', 'label' => __('m21.col_qty'), 'type' => 'number', 'align' => 'right'],
                    ['key' => 'net_weight', 'label' => __('m21.col_weight'), 'type' => 'weight', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('challan_lines as cl')->join('challans as c', 'c.id', '=', 'cl.challan_id')
                        ->join('parties as p', 'p.id', '=', 'cl.supplier_id')
                        ->where('c.company_id', $cid())->whereNull('c.deleted_at')->whereNull('cl.deleted_at')->where('c.status', '!=', 'cancelled')
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('cl.supplier_id', $f['party_id'])),
                    $f,
                    'c.date',
                    'c.branch_id'
                )->selectRaw('p.name as supplier_name, SUM(cl.qty_units) as qty_units, SUM(cl.net_weight) as net_weight')
                    ->groupBy('cl.supplier_id', 'p.name')->orderByDesc('net_weight'),
            ),

            new ConfigurableQueryReport(
                'inward_item_arrival_trend',
                'INWARD',
                __('m21.rep_inward_item_arrival_trend'),
                ['date_range', 'item_id'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'item_name', 'label' => __('m21.col_item')],
                    ['key' => 'net_weight', 'label' => __('m21.col_weight'), 'type' => 'weight', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('challan_lines as cl')->join('challans as c', 'c.id', '=', 'cl.challan_id')
                        ->join('items as i', 'i.id', '=', 'cl.item_id')
                        ->where('c.company_id', $cid())->whereNull('c.deleted_at')->whereNull('cl.deleted_at')->where('c.status', '!=', 'cancelled')
                        ->when(! empty($f['item_id']), fn ($q) => $q->where('cl.item_id', $f['item_id'])),
                    $f,
                    'c.date',
                    'c.branch_id'
                )->selectRaw('c.date, i.name as item_name, SUM(cl.net_weight) as net_weight')
                    ->groupBy('c.date', 'cl.item_id', 'i.name')->orderByDesc('c.date'),
            ),

            new ConfigurableQueryReport(
                'inward_freight_report',
                'INWARD',
                __('m21.rep_inward_freight_report'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'challan_no', 'label' => 'Challan No'],
                    ['key' => 'freight_paid_by', 'label' => 'Paid By'],
                    ['key' => 'freight_amount', 'label' => 'Freight', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('challans')->where('company_id', $cid())->whereNull('deleted_at')->where('status', '!=', 'cancelled')->where('freight_amount', '>', 0),
                    $f,
                    'date',
                    'branch_id'
                )->select('date', 'challan_no', 'freight_paid_by', 'freight_amount')->orderByDesc('date'),
                fn (array $f) => $sumTotals(
                    $dateFilter(DB::table('challans')->where('company_id', $cid())->whereNull('deleted_at')->where('status', '!=', 'cancelled')->where('freight_amount', '>', 0), $f, 'date', 'branch_id'),
                    ['freight_amount' => 'freight_amount']
                ),
            ),

            new ConfigurableQueryReport(
                'inward_supplier_performance',
                'INWARD',
                __('m21.rep_inward_supplier_performance'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'supplier_name', 'label' => __('m21.col_supplier')],
                    ['key' => 'in_weight', 'label' => 'In Weight', 'type' => 'weight', 'align' => 'right'],
                    ['key' => 'sold_weight', 'label' => 'Sold Weight', 'type' => 'weight', 'align' => 'right'],
                    ['key' => 'wastage_weight', 'label' => 'Wastage', 'type' => 'weight', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('lots as l')->join('parties as p', 'p.id', '=', 'l.supplier_id')
                        ->where('l.company_id', $cid())->whereNull('l.deleted_at')
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('l.supplier_id', $f['party_id'])),
                    $f,
                    'l.lot_date'
                )->selectRaw('p.name as supplier_name, SUM(l.in_weight) as in_weight, SUM(l.sold_weight) as sold_weight, SUM(l.wastage_weight) as wastage_weight')
                    ->groupBy('l.supplier_id', 'p.name')->orderByDesc('in_weight'),
            ),

            // ================= SUPPLIER =================
            new ConfigurableQueryReport(
                'supplier_patti_register',
                'SUPPLIER',
                __('m21.rep_supplier_patti_register'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'to_date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'patti_no', 'label' => 'Patti No'],
                    ['key' => 'supplier_name', 'label' => __('m21.col_supplier')],
                    ['key' => 'gross_amount', 'label' => 'Gross', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'net_payable', 'label' => 'Net Payable', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('pattis as pt')->join('parties as p', 'p.id', '=', 'pt.supplier_id')
                        ->where('pt.company_id', $cid())->whereNull('pt.deleted_at')->where('pt.status', '!=', 'cancelled')
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('pt.supplier_id', $f['party_id'])),
                    $f,
                    'pt.to_date',
                    'pt.branch_id'
                )->select('pt.to_date', 'pt.patti_no', 'p.name as supplier_name', 'pt.gross_amount', 'pt.net_payable')->orderByDesc('pt.to_date'),
                fn (array $f) => $sumTotals(
                    $dateFilter(DB::table('pattis as pt')->where('pt.company_id', $cid())->whereNull('pt.deleted_at')->where('pt.status', '!=', 'cancelled')->when(! empty($f['party_id']), fn ($q) => $q->where('pt.supplier_id', $f['party_id'])), $f, 'pt.to_date', 'pt.branch_id'),
                    ['gross_amount' => 'pt.gross_amount', 'net_payable' => 'pt.net_payable']
                ),
            ),

            new ConfigurableQueryReport(
                'supplier_ledger',
                'SUPPLIER',
                __('m21.rep_supplier_ledger'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'voucher_no', 'label' => 'Voucher No'],
                    ['key' => 'party_name', 'label' => __('m21.col_supplier')],
                    ['key' => 'debit', 'label' => 'Debit', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'credit', 'label' => 'Credit', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('voucher_lines as vl')
                        ->join('vouchers as v', 'v.id', '=', 'vl.voucher_id')
                        ->join('parties as p', 'p.id', '=', 'vl.party_id')
                        ->where('v.company_id', $cid())->whereNull('v.deleted_at')->where('v.status', 'posted')
                        ->whereIn('p.type', ['supplier', 'both'])
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('vl.party_id', $f['party_id'])),
                    $f,
                    'v.date'
                )->select('v.date', 'v.voucher_no', 'p.name as party_name', 'vl.debit', 'vl.credit')->orderBy('v.date'),
                fn (array $f) => $sumTotals(
                    $dateFilter(
                        DB::table('voucher_lines as vl')->join('vouchers as v', 'v.id', '=', 'vl.voucher_id')
                            ->join('parties as p', 'p.id', '=', 'vl.party_id')
                            ->where('v.company_id', $cid())->whereNull('v.deleted_at')->where('v.status', 'posted')
                            ->whereIn('p.type', ['supplier', 'both'])
                            ->when(! empty($f['party_id']), fn ($q) => $q->where('vl.party_id', $f['party_id'])),
                        $f,
                        'v.date'
                    ),
                    ['debit' => 'vl.debit', 'credit' => 'vl.credit']
                ),
            ),

            new ConfigurableQueryReport(
                'supplier_outstanding',
                'SUPPLIER',
                __('m21.rep_supplier_outstanding'),
                ['party_id'],
                [
                    ['key' => 'party_name', 'label' => __('m21.col_supplier')],
                    ['key' => 'balance', 'label' => 'Balance (Cr)', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => DB::table('accounts as a')
                    ->join('account_groups as ag', 'ag.id', '=', 'a.group_id')
                    ->join('parties as p', 'p.id', '=', 'a.party_id')
                    ->leftJoin('voucher_lines as vl', 'vl.account_id', '=', 'a.id')
                    ->leftJoin('vouchers as v', fn ($j) => $j->on('v.id', '=', 'vl.voucher_id')->where('v.status', '=', 'posted')->whereNull('v.deleted_at'))
                    ->where('a.company_id', $cid())->whereNull('a.deleted_at')->where('ag.name', 'Sundry Creditors')
                    ->when(! empty($f['party_id']), fn ($q) => $q->where('p.id', $f['party_id']))
                    ->selectRaw("p.name as party_name, (CASE WHEN a.dr_cr = 'cr' THEN a.opening_balance ELSE -a.opening_balance END) + COALESCE(SUM(CASE WHEN v.id IS NOT NULL THEN (vl.credit - vl.debit) ELSE 0 END), 0) as balance")
                    ->groupBy('a.id', 'p.name', 'a.opening_balance', 'a.dr_cr')
                    ->orderByDesc('balance'),
            ),

            new ConfigurableQueryReport(
                'supplier_advance_loan_ledger',
                'SUPPLIER',
                __('m21.rep_supplier_advance_loan'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'party_name', 'label' => __('m21.col_supplier')],
                    ['key' => 'amount', 'label' => 'Advance', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'adjusted_amount', 'label' => 'Adjusted', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'balance_amount', 'label' => 'Balance', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('supplier_advances as sa')->join('parties as p', 'p.id', '=', 'sa.supplier_id')
                        ->where('sa.company_id', $cid())->whereNull('sa.deleted_at')
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('sa.supplier_id', $f['party_id'])),
                    $f,
                    'sa.date'
                )->selectRaw('sa.date, p.name as party_name, sa.amount, sa.adjusted_amount, (sa.amount - sa.adjusted_amount) as balance_amount')->orderByDesc('sa.date'),
                fn (array $f) => $sumTotals(
                    $dateFilter(DB::table('supplier_advances as sa')->where('sa.company_id', $cid())->whereNull('sa.deleted_at'), $f, 'sa.date'),
                    ['amount' => 'sa.amount', 'balance_amount' => '(sa.amount - sa.adjusted_amount)']
                ),
            ),

            new ConfigurableQueryReport(
                'supplier_10_day_ledger',
                'SUPPLIER',
                __('m21.rep_supplier_10_day_ledger'),
                ['party_id'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'voucher_no', 'label' => 'Voucher'],
                    ['key' => 'party_name', 'label' => __('m21.col_supplier')],
                    ['key' => 'debit', 'label' => 'Debit', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'credit', 'label' => 'Credit', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => DB::table('voucher_lines as vl')
                    ->join('vouchers as v', 'v.id', '=', 'vl.voucher_id')
                    ->join('parties as p', 'p.id', '=', 'vl.party_id')
                    ->where('v.company_id', $cid())->whereNull('v.deleted_at')->where('v.status', 'posted')
                    ->whereIn('p.type', ['supplier', 'both'])
                    ->whereDate('v.date', '>=', now()->subDays(10)->toDateString())
                    ->when(! empty($f['party_id']), fn ($q) => $q->where('vl.party_id', $f['party_id']))
                    ->select('v.date', 'v.voucher_no', 'p.name as party_name', 'vl.debit', 'vl.credit')->orderBy('v.date'),
            ),

            new ConfigurableQueryReport(
                'supplier_nakal',
                'SUPPLIER',
                __('m21.rep_supplier_nakal'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'to_date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'patti_no', 'label' => 'Patti No'],
                    ['key' => 'supplier_name', 'label' => __('m21.col_supplier')],
                    ['key' => 'gross_amount', 'label' => 'Gross', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'total_charges', 'label' => 'Charges', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'net_payable', 'label' => 'Net', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('pattis as pt')->join('parties as p', 'p.id', '=', 'pt.supplier_id')
                        ->where('pt.company_id', $cid())->whereNull('pt.deleted_at')->where('pt.status', '!=', 'cancelled')
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('pt.supplier_id', $f['party_id'])),
                    $f,
                    'pt.to_date',
                    'pt.branch_id'
                )->select('pt.to_date', 'pt.patti_no', 'p.name as supplier_name', 'pt.gross_amount', 'pt.total_charges', 'pt.net_payable')->orderByDesc('pt.to_date'),
            ),

            new ConfigurableQueryReport(
                'supplier_sale_patti',
                'SUPPLIER',
                __('m21.rep_supplier_sale_patti'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'patti_no', 'label' => 'Patti No'],
                    ['key' => 'supplier_name', 'label' => __('m21.col_supplier')],
                    ['key' => 'weight', 'label' => __('m21.col_weight'), 'type' => 'weight', 'align' => 'right'],
                    ['key' => 'rate', 'label' => 'Rate', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'amount', 'label' => __('m21.col_amount'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('patti_lines as pl')->join('pattis as pt', 'pt.id', '=', 'pl.patti_id')
                        ->join('parties as p', 'p.id', '=', 'pt.supplier_id')
                        ->where('pt.company_id', $cid())->whereNull('pt.deleted_at')->whereNull('pl.deleted_at')->where('pt.status', '!=', 'cancelled')
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('pt.supplier_id', $f['party_id'])),
                    $f,
                    'pt.to_date',
                    'pt.branch_id'
                )->select('pt.patti_no', 'p.name as supplier_name', 'pl.weight', 'pl.rate', 'pl.amount')->orderByDesc('pt.to_date'),
            ),

            new ConfigurableQueryReport(
                'supplier_payment_due_list',
                'SUPPLIER',
                __('m21.rep_supplier_payment_due'),
                ['party_id'],
                [
                    ['key' => 'patti_no', 'label' => 'Patti No'],
                    ['key' => 'to_date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'supplier_name', 'label' => __('m21.col_supplier')],
                    ['key' => 'net_payable', 'label' => 'Net Payable', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => DB::table('pattis as pt')->join('parties as p', 'p.id', '=', 'pt.supplier_id')
                    ->where('pt.company_id', $cid())->whereNull('pt.deleted_at')->whereIn('pt.status', ['approved', 'final'])
                    ->when(! empty($f['party_id']), fn ($q) => $q->where('pt.supplier_id', $f['party_id']))
                    ->select('pt.patti_no', 'pt.to_date', 'p.name as supplier_name', 'pt.net_payable')->orderBy('pt.to_date'),
            ),

            new ConfigurableQueryReport(
                'supplier_lot_wise_sale',
                'SUPPLIER',
                __('m21.rep_supplier_lot_wise_sale'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'lot_no', 'label' => 'Lot No'],
                    ['key' => 'supplier_name', 'label' => __('m21.col_supplier')],
                    ['key' => 'item_name', 'label' => __('m21.col_item')],
                    ['key' => 'sold_weight', 'label' => 'Sold Wt', 'type' => 'weight', 'align' => 'right'],
                    ['key' => 'balance_weight', 'label' => 'Bal Wt', 'type' => 'weight', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('lots as l')->join('parties as p', 'p.id', '=', 'l.supplier_id')
                        ->join('items as i', 'i.id', '=', 'l.item_id')
                        ->where('l.company_id', $cid())->whereNull('l.deleted_at')
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('l.supplier_id', $f['party_id'])),
                    $f,
                    'l.lot_date'
                )->select('l.lot_no', 'p.name as supplier_name', 'i.name as item_name', 'l.sold_weight', 'l.balance_weight')->orderByDesc('l.lot_date'),
            ),

            new ConfigurableQueryReport(
                'supplier_commission_statement',
                'SUPPLIER',
                __('m21.rep_supplier_commission_statement'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'supplier_name', 'label' => __('m21.col_supplier')],
                    ['key' => 'gross_amount', 'label' => 'Gross', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'total_commission', 'label' => 'Commission', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('pattis as pt')->join('parties as p', 'p.id', '=', 'pt.supplier_id')
                        ->where('pt.company_id', $cid())->whereNull('pt.deleted_at')->where('pt.status', '!=', 'cancelled')
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('pt.supplier_id', $f['party_id'])),
                    $f,
                    'pt.to_date',
                    'pt.branch_id'
                )->selectRaw('p.name as supplier_name, SUM(pt.gross_amount) as gross_amount, SUM(pt.total_commission) as total_commission')
                    ->groupBy('pt.supplier_id', 'p.name')->orderByDesc('total_commission'),
                fn (array $f) => $sumTotals(
                    $dateFilter(DB::table('pattis as pt')->where('pt.company_id', $cid())->whereNull('pt.deleted_at')->where('pt.status', '!=', 'cancelled')->when(! empty($f['party_id']), fn ($q) => $q->where('pt.supplier_id', $f['party_id'])), $f, 'pt.to_date', 'pt.branch_id'),
                    ['gross_amount' => 'pt.gross_amount', 'total_commission' => 'pt.total_commission']
                ),
            ),

            // ================= CUSTOMER =================
            new ConfigurableQueryReport(
                'customer_ledger',
                'CUSTOMER',
                __('m21.rep_customer_ledger'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'voucher_no', 'label' => 'Voucher'],
                    ['key' => 'party_name', 'label' => __('m21.col_customer')],
                    ['key' => 'debit', 'label' => 'Debit', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'credit', 'label' => 'Credit', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('voucher_lines as vl')->join('vouchers as v', 'v.id', '=', 'vl.voucher_id')
                        ->join('parties as p', 'p.id', '=', 'vl.party_id')
                        ->where('v.company_id', $cid())->whereNull('v.deleted_at')->where('v.status', 'posted')
                        ->whereIn('p.type', ['customer', 'both'])
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('vl.party_id', $f['party_id'])),
                    $f,
                    'v.date'
                )->select('v.date', 'v.voucher_no', 'p.name as party_name', 'vl.debit', 'vl.credit')->orderBy('v.date'),
                fn (array $f) => $sumTotals(
                    $dateFilter(
                        DB::table('voucher_lines as vl')->join('vouchers as v', 'v.id', '=', 'vl.voucher_id')
                            ->join('parties as p', 'p.id', '=', 'vl.party_id')
                            ->where('v.company_id', $cid())->whereNull('v.deleted_at')->where('v.status', 'posted')
                            ->whereIn('p.type', ['customer', 'both'])
                            ->when(! empty($f['party_id']), fn ($q) => $q->where('vl.party_id', $f['party_id'])),
                        $f,
                        'v.date'
                    ),
                    ['debit' => 'vl.debit', 'credit' => 'vl.credit']
                ),
            ),

            new ConfigurableQueryReport(
                'customer_outstanding',
                'CUSTOMER',
                __('m21.rep_customer_outstanding'),
                ['party_id', 'area_id', 'salesman_id'],
                [
                    ['key' => 'party_name', 'label' => __('m21.col_customer')],
                    ['key' => 'area_name', 'label' => __('m21.col_area')],
                    ['key' => 'balance', 'label' => 'Outstanding (Dr)', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => DB::table('accounts as a')
                    ->join('account_groups as ag', 'ag.id', '=', 'a.group_id')
                    ->join('parties as p', 'p.id', '=', 'a.party_id')
                    ->leftJoin('areas as ar', 'ar.id', '=', 'p.area_id')
                    ->leftJoin('voucher_lines as vl', 'vl.account_id', '=', 'a.id')
                    ->leftJoin('vouchers as v', fn ($j) => $j->on('v.id', '=', 'vl.voucher_id')->where('v.status', '=', 'posted')->whereNull('v.deleted_at'))
                    ->where('a.company_id', $cid())->whereNull('a.deleted_at')->where('ag.name', 'Sundry Debtors')
                    ->when(! empty($f['party_id']), fn ($q) => $q->where('p.id', $f['party_id']))
                    ->when(! empty($f['area_id']), fn ($q) => $q->where('p.area_id', $f['area_id']))
                    ->when(! empty($f['salesman_id']), fn ($q) => $q->where('p.default_salesman_id', $f['salesman_id']))
                    ->selectRaw("p.name as party_name, COALESCE(ar.name, '-') as area_name, (CASE WHEN a.dr_cr = 'dr' THEN a.opening_balance ELSE -a.opening_balance END) + COALESCE(SUM(CASE WHEN v.id IS NOT NULL THEN (vl.debit - vl.credit) ELSE 0 END), 0) as balance")
                    ->groupBy('a.id', 'p.name', 'ar.name', 'a.opening_balance', 'a.dr_cr')
                    ->orderByDesc('balance'),
            ),

            new ConfigurableQueryReport(
                'customer_ageing',
                'CUSTOMER',
                __('m21.rep_customer_ageing'),
                ['party_id'],
                [
                    ['key' => 'party_name', 'label' => __('m21.col_customer')],
                    ['key' => 'bucket_0_7', 'label' => '0-7d', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'bucket_8_15', 'label' => '8-15d', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'bucket_16_30', 'label' => '16-30d', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'bucket_30_plus', 'label' => '30+d', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'total_outstanding', 'label' => 'Total', 'type' => 'money', 'align' => 'right'],
                ],
                function (array $f) use ($cid) {
                    $d7 = now()->subDays(7)->toDateString();
                    $d15 = now()->subDays(15)->toDateString();
                    $d30 = now()->subDays(30)->toDateString();

                    return DB::table('accounts as a')
                        ->join('account_groups as ag', 'ag.id', '=', 'a.group_id')
                        ->join('parties as p', 'p.id', '=', 'a.party_id')
                        ->leftJoin('voucher_lines as vl', 'vl.account_id', '=', 'a.id')
                        ->leftJoin('vouchers as v', fn ($j) => $j->on('v.id', '=', 'vl.voucher_id')->where('v.status', '=', 'posted')->whereNull('v.deleted_at'))
                        ->where('a.company_id', $cid())->whereNull('a.deleted_at')->where('ag.name', 'Sundry Debtors')
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('p.id', $f['party_id']))
                        ->selectRaw("
                            p.name as party_name,
                            COALESCE(SUM(CASE WHEN v.id IS NOT NULL AND v.date >= '{$d7}' THEN (vl.debit - vl.credit) ELSE 0 END), 0) as bucket_0_7,
                            COALESCE(SUM(CASE WHEN v.id IS NOT NULL AND v.date < '{$d7}' AND v.date >= '{$d15}' THEN (vl.debit - vl.credit) ELSE 0 END), 0) as bucket_8_15,
                            COALESCE(SUM(CASE WHEN v.id IS NOT NULL AND v.date < '{$d15}' AND v.date >= '{$d30}' THEN (vl.debit - vl.credit) ELSE 0 END), 0) as bucket_16_30,
                            (CASE WHEN a.dr_cr = 'dr' THEN a.opening_balance ELSE -a.opening_balance END) + COALESCE(SUM(CASE WHEN v.id IS NOT NULL AND v.date < '{$d30}' THEN (vl.debit - vl.credit) ELSE 0 END), 0) as bucket_30_plus,
                            (CASE WHEN a.dr_cr = 'dr' THEN a.opening_balance ELSE -a.opening_balance END) + COALESCE(SUM(CASE WHEN v.id IS NOT NULL THEN (vl.debit - vl.credit) ELSE 0 END), 0) as total_outstanding
                        ")
                        ->groupBy('a.id', 'p.name', 'a.opening_balance', 'a.dr_cr')
                        ->orderByDesc('total_outstanding');
                },
            ),

            new ConfigurableQueryReport(
                'customer_absent',
                'CUSTOMER',
                __('m21.rep_customer_absent'),
                ['area_id'],
                [
                    ['key' => 'party_name', 'label' => __('m21.col_customer')],
                    ['key' => 'mobile', 'label' => 'Mobile'],
                    ['key' => 'last_sale_date', 'label' => 'Last Visit', 'type' => 'date'],
                ],
                fn (array $f) => DB::table('parties as p')
                    ->leftJoin('sales as s', fn ($j) => $j->on('s.customer_id', '=', 'p.id')->where('s.status', '=', 'active')->whereNull('s.deleted_at'))
                    ->where('p.company_id', $cid())->whereNull('p.deleted_at')->whereIn('p.type', ['customer', 'both'])
                    ->when(! empty($f['area_id']), fn ($q) => $q->where('p.area_id', $f['area_id']))
                    ->selectRaw('p.name as party_name, p.mobile, MAX(s.date) as last_sale_date')
                    ->groupBy('p.id', 'p.name', 'p.mobile')
                    ->orderBy('last_sale_date'),
            ),

            new ConfigurableQueryReport(
                'customer_credit_limit_exceeded',
                'CUSTOMER',
                __('m21.rep_customer_credit_limit'),
                [],
                [
                    ['key' => 'party_name', 'label' => __('m21.col_customer')],
                    ['key' => 'credit_limit', 'label' => 'Limit', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'balance', 'label' => 'Balance', 'type' => 'money', 'align' => 'right'],
                ],
                fn () => DB::table('accounts as a')
                    ->join('account_groups as ag', 'ag.id', '=', 'a.group_id')
                    ->join('parties as p', 'p.id', '=', 'a.party_id')
                    ->leftJoin('voucher_lines as vl', 'vl.account_id', '=', 'a.id')
                    ->leftJoin('vouchers as v', fn ($j) => $j->on('v.id', '=', 'vl.voucher_id')->where('v.status', '=', 'posted')->whereNull('v.deleted_at'))
                    ->where('a.company_id', $cid())->whereNull('a.deleted_at')->where('ag.name', 'Sundry Debtors')->where('p.credit_limit', '>', 0)
                    ->selectRaw("p.name as party_name, p.credit_limit, (CASE WHEN a.dr_cr = 'dr' THEN a.opening_balance ELSE -a.opening_balance END) + COALESCE(SUM(CASE WHEN v.id IS NOT NULL THEN (vl.debit - vl.credit) ELSE 0 END), 0) as balance")
                    ->groupBy('a.id', 'p.name', 'p.credit_limit', 'a.opening_balance', 'a.dr_cr')
                    ->havingRaw('balance > p.credit_limit'),
            ),

            new ConfigurableQueryReport(
                'customer_top',
                'CUSTOMER',
                __('m21.rep_customer_top'),
                ['date_range'],
                [
                    ['key' => 'party_name', 'label' => __('m21.col_customer')],
                    ['key' => 'bill_count', 'label' => __('m21.col_bills'), 'type' => 'number', 'align' => 'right'],
                    ['key' => 'total', 'label' => __('m21.col_total'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('sales as s')->join('parties as p', 'p.id', '=', 's.customer_id')
                        ->where('s.company_id', $cid())->whereNull('s.deleted_at')->where('s.status', 'active'),
                    $f,
                    's.date'
                )->selectRaw('p.name as party_name, COUNT(*) as bill_count, SUM(s.total) as total')
                    ->groupBy('s.customer_id', 'p.name')->orderByDesc('total'),
            ),

            new ConfigurableQueryReport(
                'customer_bad_debts',
                'CUSTOMER',
                __('m21.rep_customer_bad_debts'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'party_name', 'label' => __('m21.col_customer')],
                    ['key' => 'amount', 'label' => __('m21.col_amount'), 'type' => 'money', 'align' => 'right'],
                    ['key' => 'reason', 'label' => 'Reason'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('bad_debt_write_offs as bd')->join('parties as p', 'p.id', '=', 'bd.party_id')
                        ->where('bd.company_id', $cid())->whereNull('bd.deleted_at'),
                    $f,
                    'bd.date'
                )->select('bd.date', 'p.name as party_name', 'bd.amount', 'bd.reason')->orderByDesc('bd.date'),
            ),

            new ConfigurableQueryReport(
                'customer_statement',
                'CUSTOMER',
                __('m21.rep_customer_statement'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'voucher_no', 'label' => 'Ref'],
                    ['key' => 'narration', 'label' => 'Narration'],
                    ['key' => 'debit', 'label' => 'Debit', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'credit', 'label' => 'Credit', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('voucher_lines as vl')->join('vouchers as v', 'v.id', '=', 'vl.voucher_id')
                        ->join('parties as p', 'p.id', '=', 'vl.party_id')
                        ->where('v.company_id', $cid())->whereNull('v.deleted_at')->where('v.status', 'posted')
                        ->whereIn('p.type', ['customer', 'both'])
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('vl.party_id', $f['party_id'])),
                    $f,
                    'v.date'
                )->select('v.date', 'v.voucher_no', 'vl.narration', 'vl.debit', 'vl.credit')->orderBy('v.date'),
            ),

            // ================= UGRAHI =================
            new ConfigurableQueryReport(
                'ugrahi_register',
                'UGRAHI',
                __('m21.rep_ugrahi_register'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'receipt_no', 'label' => 'Receipt No'],
                    ['key' => 'party_name', 'label' => __('m21.col_customer')],
                    ['key' => 'mode', 'label' => 'Mode'],
                    ['key' => 'amount', 'label' => __('m21.col_amount'), 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('receipts as r')->join('parties as p', 'p.id', '=', 'r.party_id')
                        ->where('r.company_id', $cid())->whereNull('r.deleted_at')
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('r.party_id', $f['party_id'])),
                    $f,
                    'r.date',
                    'r.branch_id'
                )->select('r.date', 'r.receipt_no', 'p.name as party_name', 'r.mode', 'r.amount')->orderByDesc('r.date'),
                fn (array $f) => $sumTotals(
                    $dateFilter(DB::table('receipts as r')->where('r.company_id', $cid())->whereNull('r.deleted_at')->when(! empty($f['party_id']), fn ($q) => $q->where('r.party_id', $f['party_id'])), $f, 'r.date', 'r.branch_id'),
                    ['amount' => 'r.amount']
                ),
            ),

            new ConfigurableQueryReport(
                'ugrahi_agent_area',
                'UGRAHI',
                __('m21.rep_ugrahi_agent_area'),
                ['date_range', 'area_id'],
                [
                    ['key' => 'area_name', 'label' => __('m21.col_area')],
                    ['key' => 'agent_name', 'label' => 'Agent'],
                    ['key' => 'amount', 'label' => 'Collected', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('receipts as r')->join('parties as p', 'p.id', '=', 'r.party_id')
                        ->leftJoin('areas as a', 'a.id', '=', 'p.area_id')
                        ->leftJoin('users as u', 'u.id', '=', 'r.collected_by')
                        ->where('r.company_id', $cid())->whereNull('r.deleted_at')
                        ->when(! empty($f['area_id']), fn ($q) => $q->where('p.area_id', $f['area_id'])),
                    $f,
                    'r.date'
                )->selectRaw("COALESCE(a.name, '-') as area_name, COALESCE(u.name, '-') as agent_name, SUM(r.amount) as amount")
                    ->groupBy('a.name', 'u.name')->orderByDesc('amount'),
            ),

            new ConfigurableQueryReport(
                'ugrahi_short_collection',
                'UGRAHI',
                __('m21.rep_ugrahi_short_collection'),
                ['date_range'],
                [
                    ['key' => 'date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'agent_name', 'label' => 'Agent'],
                    ['key' => 'target_amount', 'label' => 'Target', 'type' => 'money', 'align' => 'right'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('collection_targets as ct')->leftJoin('users as u', 'u.id', '=', 'ct.agent_id')
                        ->where('ct.company_id', $cid())->whereNull('ct.deleted_at'),
                    $f,
                    'ct.date'
                )->selectRaw("ct.date, COALESCE(u.name, '-') as agent_name, ct.target as target_amount")->orderByDesc('ct.date'),
            ),

            new ConfigurableQueryReport(
                'ugrahi_followups',
                'UGRAHI',
                __('m21.rep_ugrahi_followups'),
                ['date_range', 'party_id'],
                [
                    ['key' => 'promised_date', 'label' => 'Promised Date', 'type' => 'date'],
                    ['key' => 'party_name', 'label' => __('m21.col_customer')],
                    ['key' => 'promised_amount', 'label' => 'Promised Amt', 'type' => 'money', 'align' => 'right'],
                    ['key' => 'status', 'label' => 'Status'],
                ],
                fn (array $f) => $dateFilter(
                    DB::table('followups as fu')->join('parties as p', 'p.id', '=', 'fu.party_id')
                        ->where('fu.company_id', $cid())->whereNull('fu.deleted_at')
                        ->when(! empty($f['party_id']), fn ($q) => $q->where('fu.party_id', $f['party_id'])),
                    $f,
                    'fu.date'
                )->select('fu.promised_date', 'p.name as party_name', 'fu.promised_amount', 'fu.status')->orderBy('fu.promised_date'),
            ),

            new ConfigurableQueryReport(
                'ugrahi_cheques_in_hand',
                'UGRAHI',
                __('m21.rep_ugrahi_cheques_in_hand'),
                ['party_id'],
                [
                    ['key' => 'cheque_date', 'label' => __('m21.col_date'), 'type' => 'date'],
                    ['key' => 'cheque_no', 'label' => 'Cheque No'],
                    ['key' => 'party_name', 'label' => __('m21.col_customer')],
                    ['key' => 'amount', 'label' => __('m21.col_amount'), 'type' => 'money', 'align' => 'right'],
                    ['key' => 'status', 'label' => 'Status'],
                ],
                fn (array $f) => DB::table('cheques as ch')->join('parties as p', 'p.id', '=', 'ch.party_id')
                    ->where('ch.company_id', $cid())->whereNull('ch.deleted_at')->whereIn('ch.status', ['received', 'deposited'])
                    ->when(! empty($f['party_id']), fn ($q) => $q->where('ch.party_id', $f['party_id']))
                    ->select('ch.cheque_date', 'ch.cheque_no', 'p.name as party_name', 'ch.amount', 'ch.status')->orderBy('ch.cheque_date'),
            ),
        ];
    }
}
