<?php

namespace App\Livewire\Dashboard;

use App\Models\Challan;
use App\Models\Company;
use App\Models\CrateTransaction;
use App\Models\Item;
use App\Models\Party;
use App\Models\Receipt;
use App\Models\Sale;
use App\Support\Setting;
use App\Support\TenantContext;
use Livewire\Attributes\On;
use Livewire\Component;

class DashboardPage extends Component
{
    public int|string|null $partyId = null;

    public string $voucherDate = '';

    public string $amount = '123456.50';

    public string $weightKg = '250.500';

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $sampleParties = [
        [
            'id' => 1,
            'code' => 'FRM-0001',
            'name' => 'Rameshwar Patel (Farmer)',
            'name_hi' => 'रामेश्वर पटेल (किसान)',
            'mobile' => '9826011223',
            'outstanding' => '45250.00',
            'credit_limit' => '100000.00',
        ],
        [
            'id' => 2,
            'code' => 'BUY-0001',
            'name' => 'Mahadev Fruit Mart',
            'name_hi' => 'महादेव फ्रूट मार्ट',
            'mobile' => '9826099887',
            'outstanding' => '123456.50',
            'credit_limit' => '250000.00',
            'last_rate' => '68.00',
        ],
        [
            'id' => 3,
            'code' => 'BUY-0002',
            'name' => 'Kisan Sabzi Bhandar',
            'name_hi' => 'किसान सब्जी भंडार',
            'mobile' => '9425012345',
            'outstanding' => '18500.00',
            'credit_limit' => '150000.00',
            'last_rate' => '42.50',
        ],
    ];

    public bool $demoMode = false;

    public function mount(): void
    {
        $this->voucherDate = now()->format('Y-m-d');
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

    public function savePreview(): void
    {
        $this->validate([
            'voucherDate' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'weightKg' => ['required', 'numeric', 'min:0'],
        ]);

        $this->dispatch(
            'mandi-toast',
            type: 'success',
            message: __('messages.sample_saved', [
                'amount' => money($this->amount, true),
                'weight' => weight($this->weightKg, 3, true),
                'date' => dmy($this->voucherDate),
            ])
        );
    }

    public function resetPreview(): void
    {
        $this->partyId = null;
        $this->voucherDate = now()->format('Y-m-d');
        $this->amount = '0.00';
        $this->weightKg = '0.000';
    }

    #[On('preview-confirmed')]
    public function handleConfirmed(): void
    {
        $this->dispatch('mandi-toast', type: 'info', message: __('messages.sample_confirmed'));
    }

    public function render()
    {
        $cid = TenantContext::companyId();
        $today = now()->toDateString();

        $todayInwardKg = $cid ? (float) Challan::withoutGlobalScope('company')->where('company_id', $cid)->whereDate('date', $today)->sum('total_net_weight') : 0;
        $todaySalesRs = $cid ? (float) Sale::withoutGlobalScope('company')->where('company_id', $cid)->where('status', 'active')->whereDate('date', $today)->sum('total') : 0;
        $pendingUgrahiRs = $cid ? (float) Sale::withoutGlobalScope('company')->where('company_id', $cid)->where('status', 'active')->selectRaw('COALESCE(SUM(total - paid_amount), 0) as bal')->value('bal') : 0;
        $crateBalance = $cid ? (float) CrateTransaction::withoutGlobalScope('company')->where('company_id', $cid)->selectRaw('COALESCE(SUM(issued - received), 0) as bal')->value('bal') : 0;

        $user = auth()->user();
        $steps = [
            ['label' => __('ui_polish.step_company'), 'done' => Company::where('is_active', true)->exists(), 'url' => $user?->can('admin.access') ? '/admin' : '#'],
            ['label' => __('ui_polish.step_items'), 'done' => $cid ? Item::withoutGlobalScope('company')->where('company_id', $cid)->exists() : false, 'url' => $user?->can('masters.view') ? '/admin/items' : '#'],
            ['label' => __('ui_polish.step_parties'), 'done' => $cid ? Party::withoutGlobalScope('company')->where('company_id', $cid)->exists() : false, 'url' => $user?->can('masters.view') ? '/admin/parties' : '#'],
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
            'todaySalesRs' => $todaySalesRs,
            'pendingUgrahiRs' => max(0, $pendingUgrahiRs),
            'crateBalance' => $crateBalance,
            'onboardingSteps' => $steps,
            'onboardingPercent' => (int) round(($doneCount / count($steps)) * 100),
        ]);
    }
}
