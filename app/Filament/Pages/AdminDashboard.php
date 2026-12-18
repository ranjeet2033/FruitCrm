<?php

namespace App\Filament\Pages;

use App\Models\BackupLog;
use App\Models\Challan;
use App\Models\ComplianceLicence;
use App\Models\CrateTransaction;
use App\Models\Lot;
use App\Models\MessageLog;
use App\Models\Patti;
use App\Models\Receipt;
use App\Models\RetailSale;
use App\Models\Sale;
use App\Support\TenantContext;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Facades\DB;

class AdminDashboard extends BaseDashboard
{
    protected string $view = 'filament.pages.admin-dashboard';

    public function getViewData(): array
    {
        $cid = TenantContext::companyId();
        $today = now()->toDateString();

        $todayInwardKg = $cid ? (float) Challan::withoutGlobalScope('company')->where('company_id', $cid)->whereDate('date', $today)->sum('total_net_weight') : 0;
        $todayChallans = $cid ? Challan::withoutGlobalScope('company')->where('company_id', $cid)->whereDate('date', $today)->count() : 0;

        $todayMandiSales = $cid ? (float) Sale::withoutGlobalScope('company')->where('company_id', $cid)->where('status', 'active')->whereDate('date', $today)->sum('total') : 0;
        $todayRetailSales = $cid ? (float) RetailSale::withoutGlobalScope('company')->where('company_id', $cid)->where('status', 'active')->where('is_return', false)->whereDate('date', $today)->sum('total') : 0;
        $todayBills = $cid ? Sale::withoutGlobalScope('company')->where('company_id', $cid)->where('status', 'active')->whereDate('date', $today)->count() : 0;
        $todayCollection = $cid ? (float) Receipt::withoutGlobalScope('company')->where('company_id', $cid)->whereDate('date', $today)->sum('amount') : 0;

        $pendingUgrahi = $cid ? max(0, (float) Sale::withoutGlobalScope('company')->where('company_id', $cid)->where('status', 'active')->selectRaw('COALESCE(SUM(total - paid_amount), 0) as bal')->value('bal')) : 0;
        $unpaidPattis = $cid ? Patti::withoutGlobalScope('company')->where('company_id', $cid)->whereIn('status', ['approved', 'final'])->count() : 0;
        $crateBalance = $cid ? (int) CrateTransaction::withoutGlobalScope('company')->where('company_id', $cid)->selectRaw('COALESCE(SUM(issued - received), 0) as bal')->value('bal') : 0;

        $trendRaw = $cid
            ? DB::table('sales')
                ->where('company_id', $cid)
                ->whereNull('deleted_at')
                ->where('status', 'active')
                ->whereDate('date', '>=', now()->subDays(6)->toDateString())
                ->selectRaw('date, SUM(total) as total')
                ->groupBy('date')
                ->pluck('total', 'date')
            : collect();

        $salesTrend = [];
        $maxTrend = 1.0;
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $val = (float) ($trendRaw[$d->toDateString()] ?? 0);
            if ($val > $maxTrend) {
                $maxTrend = $val;
            }
            $salesTrend[] = [
                'label' => $d->format('d/m'),
                'date' => dmy($d),
                'total' => $val,
            ];
        }
        foreach ($salesTrend as &$pt) {
            $pt['pct'] = $pt['total'] > 0 ? max(8, (int) round(($pt['total'] / $maxTrend) * 100)) : 4;
        }
        unset($pt);

        $ageingLots = $cid ? Lot::withoutGlobalScope('company')->where('company_id', $cid)->where('balance_weight', '>', 0)->whereDate('lot_date', '<=', now()->subDays(4)->toDateString())->count() : 0;
        $expiringLicences = $cid ? ComplianceLicence::withoutGlobalScope('company')->where('company_id', $cid)->where('is_active', true)->whereNotNull('expiry_date')->whereDate('expiry_date', '<=', now()->addDays(30)->toDateString())->count() : 0;
        $failedMessages = $cid ? MessageLog::withoutGlobalScope('company')->where('company_id', $cid)->where('status', 'failed')->count() : 0;
        $lastBackup = $cid ? BackupLog::where('company_id', $cid)->latest('id')->first() : null;

        return [
            'company' => TenantContext::company(),
            'financialYear' => TenantContext::financialYear(),
            'todayInwardKg' => $todayInwardKg,
            'todayChallans' => $todayChallans,
            'todayTotalSales' => $todayMandiSales + $todayRetailSales,
            'todayMandiSales' => $todayMandiSales,
            'todayRetailSales' => $todayRetailSales,
            'todayBills' => $todayBills,
            'todayCollection' => $todayCollection,
            'pendingUgrahi' => $pendingUgrahi,
            'unpaidPattis' => $unpaidPattis,
            'crateBalance' => $crateBalance,
            'salesTrend' => $salesTrend,
            'ageingLots' => $ageingLots,
            'expiringLicences' => $expiringLicences,
            'failedMessages' => $failedMessages,
            'lastBackup' => $lastBackup,
            'recentSales' => $cid ? Sale::withoutGlobalScope('company')->where('company_id', $cid)->where('status', 'active')->with('customer:id,name')->latest('id')->limit(5)->get() : collect(),
            'recentChallans' => $cid ? Challan::withoutGlobalScope('company')->where('company_id', $cid)->with('vehicle:id,number')->latest('id')->limit(5)->get() : collect(),
        ];
    }
}
