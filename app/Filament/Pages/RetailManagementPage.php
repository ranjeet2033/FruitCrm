<?php

namespace App\Filament\Pages;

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
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class RetailManagementPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?int $navigationSort = 19;

    protected string $view = 'filament.pages.retail-management';

    public string $activeTab = 'rates';

    public string $rateDate = '';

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

        $this->shopStoreId = $shop?->id;
        $this->wastageStoreId = $shop?->id;
        $this->loadDailyRates();
    }

    public function loadDailyRates(): void
    {
        $cid = TenantContext::companyId();
        $items = Item::withoutGlobalScope('company')->where('company_id', $cid)->where('is_active', true)->orderBy('name')->limit(50)->get();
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

    public function saveDailyRates(RetailPosService $service): void
    {
        foreach ($this->rateInputs as $itemId => $vals) {
            if ((float) $vals['rate_per_kg'] > 0 || (float) $vals['rate_per_unit'] > 0) {
                $service->setDailyRate((int) $itemId, $this->rateDate, $vals['rate_per_kg'], $vals['rate_per_unit']);
            }
        }

        Notification::make()->title(__('m15.rates_saved'))->success()->send();
    }

    public function savePurchase(RetailPosService $service): void
    {
        $purchase = $service->recordPurchase([
            'date' => $this->purchaseDate,
            'supplier_id' => (int) $this->supplierId,
            'store_id' => (int) $this->shopStoreId,
        ], [[
            'item_id' => (int) $this->purchaseItemId,
            'qty' => $this->purchaseQty,
            'weight' => $this->purchaseWeight,
            'rate' => $this->purchaseRate,
            'gst_percent' => $this->purchaseGstPercent,
        ]]);

        Notification::make()->title(__('m15.purchase_saved', ['bill_no' => $purchase->bill_no]))->success()->send();
    }

    public function saveWastage(RetailPosService $service): void
    {
        $service->recordWastage([
            'date' => $this->wastageDate,
            'store_id' => (int) $this->wastageStoreId,
            'item_id' => (int) $this->wastageItemId,
            'qty' => $this->wastageQty,
            'weight' => $this->wastageWeight,
            'reason_type' => $this->wastageReasonType,
            'remarks' => $this->wastageRemarks ?: null,
        ]);

        $this->wastageQty = '0.000';
        $this->wastageWeight = '0.000';
        $this->wastageRemarks = '';

        Notification::make()->title(__('m15.wastage_saved'))->success()->send();
    }

    public function markDelivery(int $saleId, string $status, RetailPosService $service): void
    {
        $sale = RetailSale::withoutGlobalScope('company')->findOrFail($saleId);
        $service->updateDeliveryStatus($sale, $status);
        Notification::make()->title('Updated')->success()->send();
    }

    public function getViewData(): array
    {
        $cid = TenantContext::companyId();

        return [
            'items' => Item::withoutGlobalScope('company')->where('company_id', $cid)->where('is_active', true)->orderBy('name')->limit(50)->get(),
            'suppliers' => Party::withoutGlobalScope('company')->where('company_id', $cid)->whereIn('type', [PartyType::SUPPLIER->value, PartyType::BOTH->value])->orderBy('name')->get(),
            'shopStores' => Store::withoutGlobalScope('company')->where('company_id', $cid)->where('type', StoreType::SHOP)->get(),
            'stocks' => RetailStock::withoutGlobalScope('company')->where('company_id', $cid)->with(['store', 'item'])->orderByDesc('updated_at')->limit(50)->get(),
            'purchases' => RetailPurchase::withoutGlobalScope('company')->where('company_id', $cid)->with(['supplier', 'store'])->latest('id')->limit(20)->get(),
            'wastages' => RetailWastage::withoutGlobalScope('company')->where('company_id', $cid)->with(['item', 'store'])->latest('id')->limit(20)->get(),
            'deliveries' => RetailSale::withoutGlobalScope('company')->where('company_id', $cid)->where('is_home_delivery', true)->with('customer')->latest('id')->limit(30)->get(),
        ];
    }
}
