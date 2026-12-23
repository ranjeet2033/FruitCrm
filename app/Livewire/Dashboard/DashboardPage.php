<?php

namespace App\Livewire\Dashboard;

use App\Models\Challan;
use App\Models\Company;
use App\Models\ComplianceLicence;
use App\Models\CrateTransaction;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Party;
use App\Models\Receipt;
use App\Models\Sale;
use App\Support\Setting;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class DashboardPage extends Component
{
    public bool $demoMode = false;

    public function mount(): void
    {
        $cid = TenantContext::companyId();
        $this->demoMode = $cid ? (bool) Setting::get('ui.demo_mode', false, $cid) : false;
    }

    public function toggleDemoMode(): void
    {
        $this->demoMode = ! $this->demoMode;
        if ($cid = TenantContext::companyId()) {
            Setting::set('ui.demo_mode', $this->demoMode, 'general', $cid);
        }
    }

    public function render()
    {
        $cid = TenantContext::companyId();
        $today = now()->toDateString();
        $user = auth()->user();

        $todayInwardKg = $cid ? (float) Challan::withoutGlobalScope('company')->where('company_id', $cid)->whereDate('date', $today)->sum('total_net_weight') : 0;
        $todayChallanCount = $cid ? Challan::withoutGlobalScope('company')->where('company_id', $cid)->whereDate('date', $today)->count() : 0;

        $todaySalesRs = $cid ? (float) Sale::withoutGlobalScope('company')->where('company_id', $cid)->where('status', 'active')->whereDate('date', $today)->sum('total') : 0;
        $todayBillCount = $cid ? Sale::withoutGlobalScope('company')->where('company_id', $cid)->where('status', 'active')->whereDate('date', $today)->count() : 0;
        $todayReceiptsRs = $cid ? (float) Receipt::withoutGlobalScope('company')->where('company_id', $cid)->whereDate('date', $today)->sum('amount') : 0;

        $pendingUgrahiRs = $cid ? (float) Sale::withoutGlobalScope('company')->where('company_id', $cid)->where('status', 'active')->selectRaw('COALESCE(SUM(total - paid_amount), 0) as bal')->value('bal') : 0;
        $crateBalance = $cid ? (float) CrateTransaction::withoutGlobalScope('company')->where('company_id', $cid)->selectRaw('COALESCE(SUM(issued - received), 0) as bal')->value('bal') : 0;

        // 7-day sales trend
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
            $key = $d->toDateString();
            $val = (float) ($trendRaw[$key] ?? 0);
            if ($val > $maxTrend) {
                $maxTrend = $val;
            }
            $salesTrend[] = [
                'label' => $d->format('d/m'),
                'date' => dmy($d),
                'total' => $val,
            ];
        }
        foreach ($salesTrend as &$point) {
            $point['pct'] = $point['total'] > 0 ? max(8, (int) round(($point['total'] / $maxTrend) * 100)) : 4;
        }
        unset($point);

        // Alerts
        $ageingLotsCount = $cid
            ? Lot::withoutGlobalScope('company')
                ->where('company_id', $cid)
                ->where('balance_weight', '>', 0)
                ->whereDate('lot_date', '<=', now()->subDays(4)->toDateString())
                ->count()
            : 0;

        $expiringLicencesCount = $cid
            ? ComplianceLicence::withoutGlobalScope('company')
                ->where('company_id', $cid)
                ->where('is_active', true)
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '<=', now()->addDays(30)->toDateString())
                ->count()
            : 0;

        // Recent activity (eager loaded)
        $recentSales = ($cid && $user?->can('sales.view'))
            ? Sale::withoutGlobalScope('company')
                ->where('company_id', $cid)
                ->where('status', 'active')
                ->with('customer:id,name')
                ->latest('id')
                ->limit(5)
                ->get()
            : collect();

        $recentChallans = ($cid && $user?->can('inward.view'))
            ? Challan::withoutGlobalScope('company')
                ->where('company_id', $cid)
                ->with('vehicle:id,number')
                ->latest('id')
                ->limit(5)
                ->get()
            : collect();

        // Summary entity counts (School-Management style Admin overview)
        $totalParties = $cid ? Party::withoutGlobalScope('company')->where('company_id', $cid)->where('is_active', true)->count() : 0;
        $totalItems = $cid ? Item::withoutGlobalScope('company')->where('company_id', $cid)->where('is_active', true)->count() : 0;
        $openLotsCount = $cid ? Lot::withoutGlobalScope('company')->where('company_id', $cid)->where('balance_weight', '>', 0)->count() : 0;
        $pendingPattisCount = $cid ? \App\Models\Patti::withoutGlobalScope('company')->where('company_id', $cid)->whereIn('status', ['draft', 'approved'])->count() : 0;

        // Onboarding checklist (permission-guarded links)
        $steps = [
            ['label' => __('ui_polish.step_company'), 'done' => Company::where('is_active', true)->exists(), 'url' => $user?->can('settings.view') ? route('settings.company') : '#'],
            ['label' => __('ui_polish.step_items'), 'done' => $totalItems > 0, 'url' => $user?->can('masters.view') ? route('masters.items') : '#'],
            ['label' => __('ui_polish.step_parties'), 'done' => $totalParties > 0, 'url' => $user?->can('masters.view') ? route('masters.parties') : '#'],
            ['label' => __('ui_polish.step_challan'), 'done' => $cid ? Challan::withoutGlobalScope('company')->where('company_id', $cid)->exists() : false, 'url' => $user?->can('inward.view') ? route('inward.challans.create') : '#'],
            ['label' => __('ui_polish.step_sale'), 'done' => $cid ? Sale::withoutGlobalScope('company')->where('company_id', $cid)->exists() : false, 'url' => $user?->can('sales.view') ? route('sales.pos') : '#'],
            ['label' => __('ui_polish.step_receipt'), 'done' => $cid ? Receipt::withoutGlobalScope('company')->where('company_id', $cid)->exists() : false, 'url' => $user?->can('collection.view') ? route('collection.receipt') : '#'],
        ];
        $doneCount = collect($steps)->where('done', true)->count();

        return view('livewire.dashboard.dashboard-page', [
            'company' => TenantContext::company(),
            'branch' => TenantContext::branch(),
            'financialYear' => TenantContext::financialYear(),
            'todayInwardKg' => $todayInwardKg,
            'todayChallanCount' => $todayChallanCount,
            'todaySalesRs' => $todaySalesRs,
            'todayBillCount' => $todayBillCount,
            'todayReceiptsRs' => $todayReceiptsRs,
            'pendingUgrahiRs' => max(0, $pendingUgrahiRs),
            'crateBalance' => $crateBalance,
            'totalParties' => $totalParties,
            'totalItems' => $totalItems,
            'openLotsCount' => $openLotsCount,
            'pendingPattisCount' => $pendingPattisCount,
            'salesTrend' => $salesTrend,
            'maxTrend' => $maxTrend > 1.0 ? $maxTrend : 0.0,
            'ageingLotsCount' => $ageingLotsCount,
            'expiringLicencesCount' => $expiringLicencesCount,
            'recentSales' => $recentSales,
            'recentChallans' => $recentChallans,
            'onboardingSteps' => $steps,
            'onboardingPercent' => (int) round(($doneCount / count($steps)) * 100),
        ]);
    }
}
