<?php

namespace App\Livewire\Pages;

use App\Enums\PartyType;
use App\Enums\StoreType;
use App\Models\Item;
use App\Models\Party;
use App\Models\RetailDailyRate;
use App\Models\RetailPurchase;
use App\Models\RetailSale;
use App\Models\RetailStock;
use App\Models\RetailWastage;
use App\Models\Store;
use App\Services\RetailPosService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class RetailManagementPage extends Component
{
    use WithPagination;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

        protected string $view = 'livewire.pages.retail-management';

    public string $activeTab = 'rates';

    public string $rateDate = '';

    public string $rateSearch = '';

    public string $purchaseSearch = '';

    public string $purchaseFromDate = '';

    public string $purchaseToDate = '';

    public string $stockSearch = '';

    public string $wastageSearch = '';

    public string $wastageFilterReason = '';

    public string $deliverySearch = '';

    public string $deliveryStatusFilter = '';

    /** @var array<int, array{rate_per_kg: string, rate_per_unit: string}> */
    public array $rateInputs = [];

    // Purchase Bill
    public string $purchaseDate = '';

    public ?int $supplierId = null;

    public ?int $shopStoreId = null;

    public ?int $purchaseItemId = null;

    public string $purchaseQty = '1.000';

    public string $purchaseWeight = '0.000';

    public string $purchaseRate = '0.00';

    public string $purchaseGstPercent = '0.00';

    // Wastage
    public string $wastageDate = '';

    public ?int $wastageStoreId = null;

    public ?int $wastageItemId = null;

    public string $wastageQty = '0.000';

    public string $wastageWeight = '0.000';

    public string $wastageReasonType = 'rotten';

    public string $wastageRemarks = '';

    public static function getNavigationLabel(): string
    {
        return __('m15.retail_management');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('retail_pos.view') || $user->can('sales.view'));
    }

    public function getTitle(): string
    {
        return __('m15.retail_management');
    }

    public function mount(): void
    {
        $today = now()->toDateString();
        $this->rateDate = $today;
        $this->purchaseDate = $today;
        $this->wastageDate = $today;

        $cid = TenantContext::companyId();
        $shop = Store::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->where('type', StoreType::SHOP)
            ->first();

        if (! $shop && $cid) {
            $shop = Store::create([
                'company_id' => $cid,
                'branch_id' => TenantContext::branchId(),
                'name' => 'Retail Shop',
                'type' => StoreType::SHOP,
                'is_active' => true,
            ]);
        }

        $this->shopStoreId = $shop?->id;
        $this->wastageStoreId = $shop?->id;
        $this->loadDailyRates();
    }

    public function updatedRateDate(): void
    {
        $this->resetPage('ratesPage');
        $this->loadDailyRates();
    }

    public function updatedRateSearch(): void
    {
        $this->resetPage('ratesPage');
    }

    public function updatedPurchaseSearch(): void
    {
        $this->resetPage('purchasesPage');
    }

    public function updatedPurchaseFromDate(): void
    {
        $this->resetPage('purchasesPage');
    }

    public function updatedPurchaseToDate(): void
    {
        $this->resetPage('purchasesPage');
    }

    public function updatedStockSearch(): void
    {
        $this->resetPage('stockPage');
    }

    public function updatedWastageSearch(): void
    {
        $this->resetPage('wastagePage');
    }

    public function updatedWastageFilterReason(): void
    {
        $this->resetPage('wastagePage');
    }

    public function updatedDeliverySearch(): void
    {
        $this->resetPage('deliveryPage');
    }

    public function updatedDeliveryStatusFilter(): void
    {
        $this->resetPage('deliveryPage');
    }

    public function loadDailyRates(): void
    {
        $cid = TenantContext::companyId();
        $items = Item::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id']);
        $existing = RetailDailyRate::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->whereDate('date', $this->rateDate)
            ->get()
            ->keyBy('item_id');

        $this->rateInputs = [];
        foreach ($items as $item) {
            $r = $existing->get($item->id);
            $this->rateInputs[$item->id] = [
                'rate_per_kg' => $r ? (string) $r->rate_per_kg : '0.00',
                'rate_per_unit' => $r ? (string) $r->rate_per_unit : '0.00',
            ];
        }
    }

    public function copyPreviousDayRates(): void
    {
        $cid = TenantContext::companyId();
        $prev = RetailDailyRate::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->whereDate('date', '<', $this->rateDate)
            ->orderByDesc('date')
            ->get()
            ->unique('item_id')
            ->keyBy('item_id');

        foreach ($this->rateInputs as $itemId => $vals) {
            if ($prevRate = $prev->get($itemId)) {
                $this->rateInputs[$itemId] = [
                    'rate_per_kg' => (string) $prevRate->rate_per_kg,
                    'rate_per_unit' => (string) $prevRate->rate_per_unit,
                ];
            }
        }

        $this->dispatch('mandi-toast', type: 'info', message: 'Copied previous rates. Click Save Rates to apply.');
    }

    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && (
                $user->hasAnyRole(['Super Admin', 'Owner'])
                || $user->can('retail_pos.add')
                || $user->can('retail_pos.manage')
                || $user->can('sales.add')
                || $user->can('sales.manage')
            ),
            403
        );
    }

    public function saveDailyRates(RetailPosService $service): void
    {
        $this->authorizeWrite();

        $this->validate([
            'rateDate' => ['required', 'date'],
        ]);

        try {
            $updated = 0;
            foreach ($this->rateInputs as $itemId => $vals) {
                $kg = (float) ($vals['rate_per_kg'] ?? 0);
                $unit = (float) ($vals['rate_per_unit'] ?? 0);
                if ($kg > 0 || $unit > 0) {
                    $service->setDailyRate((int) $itemId, $this->rateDate, $kg, $unit);
                    $updated++;
                }
            }

            $this->dispatch('mandi-toast', type: 'success', message: __('m15.rates_saved') . " ({$updated})");
        } catch (\Illuminate\Validation\ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Validation error';
            $this->addError('rates', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('rates', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function savePurchase(RetailPosService $service): void
    {
        $this->authorizeWrite();

        $this->validate([
            'purchaseDate' => ['required', 'date'],
            'supplierId' => ['required', 'integer', 'exists:parties,id'],
            'shopStoreId' => ['required', 'integer', 'exists:stores,id'],
            'purchaseItemId' => ['required', 'integer', 'exists:items,id'],
            'purchaseQty' => ['nullable', 'numeric', 'min:0'],
            'purchaseWeight' => ['nullable', 'numeric', 'min:0'],
            'purchaseRate' => ['required', 'numeric', 'min:0.01'],
            'purchaseGstPercent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        if ((float) $this->purchaseQty <= 0 && (float) $this->purchaseWeight <= 0) {
            $msg = 'Enter Qty or Weight greater than 0.';
            $this->addError('purchase', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);

            return;
        }

        try {
            $purchase = $service->recordPurchase([
                'date' => $this->purchaseDate,
                'supplier_id' => (int) $this->supplierId,
                'store_id' => (int) $this->shopStoreId,
            ], [[
                'item_id' => (int) $this->purchaseItemId,
                'qty' => $this->purchaseQty ?: 0,
                'weight' => $this->purchaseWeight ?: 0,
                'rate' => $this->purchaseRate,
                'gst_percent' => $this->purchaseGstPercent ?: 0,
            ]]);

            $this->purchaseQty = '1.000';
            $this->purchaseWeight = '0.000';
            $this->purchaseRate = '0.00';
            $this->purchaseGstPercent = '0.00';
            $this->resetErrorBag('purchase');

            $this->dispatch('mandi-toast', type: 'success', message: __('m15.purchase_saved', ['bill_no' => $purchase->bill_no]));
        } catch (\Illuminate\Validation\ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Validation error';
            $this->addError('purchase', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('purchase', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function saveWastage(RetailPosService $service): void
    {
        $this->authorizeWrite();

        $this->validate([
            'wastageDate' => ['required', 'date'],
            'wastageStoreId' => ['required', 'integer', 'exists:stores,id'],
            'wastageItemId' => ['required', 'integer', 'exists:items,id'],
            'wastageQty' => ['nullable', 'numeric', 'min:0'],
            'wastageWeight' => ['required', 'numeric', 'min:0.001'],
            'wastageReasonType' => ['required', 'in:rotten,trimmed'],
        ]);

        try {
            $service->recordWastage([
                'date' => $this->wastageDate,
                'store_id' => (int) $this->wastageStoreId,
                'item_id' => (int) $this->wastageItemId,
                'qty' => $this->wastageQty ?: 0,
                'weight' => $this->wastageWeight,
                'reason_type' => $this->wastageReasonType,
                'remarks' => $this->wastageRemarks ?: null,
            ]);

            $this->wastageQty = '0.000';
            $this->wastageWeight = '0.000';
            $this->wastageRemarks = '';
            $this->resetErrorBag('wastage');

            $this->dispatch('mandi-toast', type: 'success', message: __('m15.wastage_saved'));
        } catch (\Illuminate\Validation\ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Validation error';
            $this->addError('wastage', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('wastage', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function markDelivery(int $saleId, string $status, RetailPosService $service): void
    {
        $this->authorizeWrite();

        try {
            $sale = RetailSale::withoutGlobalScope('company')
                ->where('company_id', TenantContext::companyId())
                ->findOrFail($saleId);
            $service->updateDeliveryStatus($sale, $status);
            $this->dispatch('mandi-toast', type: 'success', message: "Delivery {$sale->bill_no} marked {$status}.");
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function getViewData(): array
    {
        $cid = TenantContext::companyId();

        $itemsQuery = Item::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->where('is_active', true)
            ->when(trim($this->rateSearch) !== '', function ($q) {
                $s = '%' . trim($this->rateSearch) . '%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $s)->orWhere('name_hindi', 'like', $s)->orWhere('code', 'like', $s));
            })
            ->orderBy('name')
            ->paginate(20, ['*'], 'ratesPage');

        $purchases = RetailPurchase::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->when(trim($this->purchaseSearch) !== '', function ($q) {
                $s = '%' . trim($this->purchaseSearch) . '%';
                $q->where(fn ($sub) => $sub->where('bill_no', 'like', $s)
                    ->orWhereHas('supplier', fn ($pq) => $pq->where('name', 'like', $s)));
            })
            ->when($this->purchaseFromDate !== '', fn ($q) => $q->whereDate('date', '>=', $this->purchaseFromDate))
            ->when($this->purchaseToDate !== '', fn ($q) => $q->whereDate('date', '<=', $this->purchaseToDate))
            ->with(['supplier', 'store'])
            ->latest('id')
            ->paginate(15, ['*'], 'purchasesPage');

        $stocks = RetailStock::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->when(trim($this->stockSearch) !== '', function ($q) {
                $s = '%' . trim($this->stockSearch) . '%';
                $q->whereHas('item', fn ($iq) => $iq->where('name', 'like', $s)->orWhere('code', 'like', $s));
            })
            ->with(['store', 'item'])
            ->orderByDesc('updated_at')
            ->paginate(20, ['*'], 'stockPage');

        $wastages = RetailWastage::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->when($this->wastageFilterReason !== '', fn ($q) => $q->where('reason_type', $this->wastageFilterReason))
            ->when(trim($this->wastageSearch) !== '', function ($q) {
                $s = '%' . trim($this->wastageSearch) . '%';
                $q->whereHas('item', fn ($iq) => $iq->where('name', 'like', $s)->orWhere('code', 'like', $s));
            })
            ->with(['item', 'store'])
            ->latest('id')
            ->paginate(15, ['*'], 'wastagePage');

        $deliveries = RetailSale::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->where('is_home_delivery', true)
            ->when($this->deliveryStatusFilter !== '', fn ($q) => $q->where('delivery_status', $this->deliveryStatusFilter))
            ->when(trim($this->deliverySearch) !== '', function ($q) {
                $s = '%' . trim($this->deliverySearch) . '%';
                $q->where(fn ($sub) => $sub->where('bill_no', 'like', $s)
                    ->orWhere('delivery_boy_name', 'like', $s)
                    ->orWhere('walk_in_name', 'like', $s)
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', $s)));
            })
            ->with('customer')
            ->latest('id')
            ->paginate(15, ['*'], 'deliveryPage');

        return [
            'items' => $itemsQuery,
            'allItems' => Item::withoutGlobalScope('company')->where('company_id', $cid)->where('is_active', true)->orderBy('name')->get(),
            'suppliers' => Party::withoutGlobalScope('company')->where('company_id', $cid)->whereIn('type', [PartyType::SUPPLIER->value, PartyType::BOTH->value])->orderBy('name')->get(),
            'shopStores' => Store::withoutGlobalScope('company')->where('company_id', $cid)->where('type', StoreType::SHOP)->get(),
            'stocks' => $stocks,
            'purchases' => $purchases,
            'wastages' => $wastages,
            'deliveries' => $deliveries,
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.retail-management', $this->getViewData());
    }
}
