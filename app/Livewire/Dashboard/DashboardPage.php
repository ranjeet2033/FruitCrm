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
use Livewire\Attributes\On;
use Livewire\Component;

class DashboardPage extends Component
{
    public bool $demoMode = false;

    public string $selectedDate = '';

    public function mount(): void
    {
        $cid = TenantContext::companyId();
        $this->demoMode = $cid ? (bool) Setting::get('ui.demo_mode', false, $cid) : false;
        $this->selectedDate = now()->toDateString();
    }

    #[On('context-switched')]
    public function refreshContext(): void
    {
        // Triggers re-render with updated TenantContext branch/FY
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
        $anchorDate = $this->selectedDate !== '' ? \Carbon\Carbon::parse($this->selectedDate) : now();
        $today = $anchorDate->toDateString();
        $user = auth()->user();

        $canInward = $user?->can('inward.view') ?? false;
        $canSales = $user?->can('sales.view') ?? false;
        $canCollection = $user?->can('collection.view') ?? false;
        $canCrates = $user?->can('crates.view') ?? false;
        $canMasters = $user?->can('masters.view') ?? false;
        $canStock = $user?->can('stock.view') ?? false;
        $canPatti = $user?->can('patti.view') ?? false;

        $inwardStats = ($cid && $canInward)
            ? Challan::withoutGlobalScope('company')->where('company_id', $cid)->whereDate('date', $today)
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total_net_weight), 0) as kg')->first()
            : null;
        $todayInwardKg = (float) ($inwardStats?->kg ?? 0);
        $todayChallanCount = (int) ($inwardStats?->cnt ?? 0);

        $saleStats = ($cid && $canSales)
            ? Sale::withoutGlobalScope('company')->where('company_id', $cid)->where('status', 'active')->whereDate('date', $today)
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total), 0) as amt')->first()
            : null;
        $todaySalesRs = (float) ($saleStats?->amt ?? 0);
        $todayBillCount = (int) ($saleStats?->cnt ?? 0);
        $todayReceiptsRs = ($cid && ($canSales || $canCollection)) ? (float) Receipt::withoutGlobalScope('company')->where('company_id', $cid)->whereDate('date', $today)->sum('amount') : 0;

        $pendingUgrahiRs = ($cid && $canCollection) ? (float) Sale::withoutGlobalScope('company')->where('company_id', $cid)->where('status', 'active')->selectRaw('COALESCE(SUM(total - paid_amount), 0) as bal')->value('bal') : 0;
        $crateBalance = ($cid && $canCrates) ? (float) CrateTransaction::withoutGlobalScope('company')->where('company_id', $cid)->selectRaw('COALESCE(SUM(issued - received), 0) as bal')->value('bal') : 0;

        // 7-day sales trend ending on selectedDate
        $trendRaw = ($cid && $canSales)
            ? DB::table('sales')
                ->where('company_id', $cid)
                ->whereNull('deleted_at')
                ->where('status', 'active')
                ->whereDate('date', '>=', $anchorDate->copy()->subDays(6)->toDateString())
                ->whereDate('date', '<=', $today)
                ->selectRaw('date, SUM(total) as total')
                ->groupBy('date')
                ->pluck('total', 'date')
            : collect();

        $salesTrend = [];
        $maxTrend = 1.0;
        for ($i = 6; $i >= 0; $i--) {
            $d = $anchorDate->copy()->subDays($i);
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

        // Alerts & Lot counts (combined single query)
        $ageingCutoff = $anchorDate->copy()->subDays(4)->toDateString();
        $lotStats = ($cid && $canStock)
            ? Lot::withoutGlobalScope('company')
                ->where('company_id', $cid)
                ->where('balance_weight', '>', 0)
                ->selectRaw('COUNT(*) as open_cnt, COALESCE(SUM(CASE WHEN DATE(lot_date) <= ? THEN 1 ELSE 0 END), 0) as ageing_cnt', [$ageingCutoff])
                ->first()
            : null;
        $openLotsCount = (int) ($lotStats?->open_cnt ?? 0);
        $ageingLotsCount = (int) ($lotStats?->ageing_cnt ?? 0);

        $expiringLicencesCount = ($cid && ($user?->can('gst_compliance.view') || $user?->can('settings.view')))
            ? ComplianceLicence::withoutGlobalScope('company')
                ->where('company_id', $cid)
                ->where('is_active', true)
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '<=', now()->addDays(30)->toDateString())
                ->count()
            : 0;

        // Recent activity (eager loaded)
        $recentSales = ($cid && $canSales)
            ? Sale::withoutGlobalScope('company')
                ->where('company_id', $cid)
                ->where('status', 'active')
                ->with('customer:id,name')
                ->latest('id')
                ->limit(5)
                ->get()
            : collect();

        $recentChallans = ($cid && $canInward)
            ? Challan::withoutGlobalScope('company')
                ->where('company_id', $cid)
                ->with('vehicle:id,number')
                ->latest('id')
                ->limit(5)
                ->get()
            : collect();

        // Summary entity counts
        $totalParties = ($cid && $canMasters) ? Party::withoutGlobalScope('company')->where('company_id', $cid)->where('is_active', true)->count() : 0;
        $totalItems = ($cid && $canMasters) ? Item::withoutGlobalScope('company')->where('company_id', $cid)->where('is_active', true)->count() : 0;
        $pendingPattisCount = ($cid && $canPatti) ? \App\Models\Patti::withoutGlobalScope('company')->where('company_id', $cid)->whereIn('status', ['draft', 'approved'])->count() : 0;

        // Onboarding checklist (reuse already-fetched counts where possible)
        $steps = [
            ['label' => __('ui_polish.step_company'), 'done' => $cid ? Company::where('id', $cid)->where('is_active', true)->exists() : false, 'url' => $user?->can('settings.view') ? route('settings.company') : '#'],
            ['label' => __('ui_polish.step_items'), 'done' => $cid ? ($totalItems > 0 || Item::withoutGlobalScope('company')->where('company_id', $cid)->where('is_active', true)->exists()) : false, 'url' => $canMasters ? route('masters.items') : '#'],
            ['label' => __('ui_polish.step_parties'), 'done' => $cid ? ($totalParties > 0 || Party::withoutGlobalScope('company')->where('company_id', $cid)->where('is_active', true)->exists()) : false, 'url' => $canMasters ? route('masters.parties') : '#'],
            ['label' => __('ui_polish.step_challan'), 'done' => $cid ? ($recentChallans->isNotEmpty() || Challan::withoutGlobalScope('company')->where('company_id', $cid)->exists()) : false, 'url' => $canInward ? route('inward.challans.create') : '#'],
            ['label' => __('ui_polish.step_sale'), 'done' => $cid ? ($recentSales->isNotEmpty() || Sale::withoutGlobalScope('company')->where('company_id', $cid)->exists()) : false, 'url' => $canSales ? route('sales.pos') : '#'],
            ['label' => __('ui_polish.step_receipt'), 'done' => $cid ? ($todayReceiptsRs > 0 || Receipt::withoutGlobalScope('company')->where('company_id', $cid)->exists()) : false, 'url' => $canCollection ? route('collection.receipt') : '#'],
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
