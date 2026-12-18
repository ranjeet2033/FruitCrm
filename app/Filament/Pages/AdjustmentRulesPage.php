<?php

namespace App\Filament\Pages;

use App\Enums\AdjustmentMode;
use App\Enums\AdjustmentType;
use App\Enums\PartyType;
use App\Models\AdjustmentRule;
use App\Models\Item;
use App\Models\Party;
use App\Models\SaleLineSupplierView;
use App\Services\AdjustmentService;
use App\Support\Setting;
use App\Support\TenantContext;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Hash;

class AdjustmentRulesPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.adjustment-rules';

    public bool $unlocked = true;

    public string $passwordInput = '';

    public string $activeTab = 'rules';

    public ?int $supplierId = null;

    public ?int $itemId = null;

    public string $type = 'weight';

    public string $mode = 'fixed_per_kg';

    public string $value = '0';

    public string $fromDate = '';

    public string $toDate = '';

    public int $priority = 10;

    public ?int $overrideViewId = null;

    public string $overrideWeight = '0';

    public string $overrideRate = '0';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.trading');
    }

    public static function getNavigationLabel(): string
    {
        return __('m07_m08.adjustment_rules');
    }

    public function getTitle(): string
    {
        return __('m07_m08.adjustment_rules');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('Owner') ?? false;
    }

    public function mount(): void
    {
        $requirePass = (bool) Setting::get('adjustments.require_password', false);
        $this->unlocked = ! $requirePass || session('adjustments_unlocked', false);
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function verifyPassword(): void
    {
        $user = auth()->user();
        if (! $user || ! Hash::check($this->passwordInput, $user->password)) {
            Notification::make()->title(__('m07_m08.invalid_password'))->danger()->send();
            return;
        }

        session(['adjustments_unlocked' => true]);
        $this->unlocked = true;
        $this->passwordInput = '';
    }

    public function createRule(): void
    {
        AdjustmentRule::query()->create([
            'company_id' => TenantContext::companyId(),
            'branch_id' => TenantContext::branchId(),
            'supplier_id' => $this->supplierId ?: null,
            'item_id' => $this->itemId ?: null,
            'type' => AdjustmentType::from($this->type),
            'mode' => AdjustmentMode::from($this->mode),
            'value' => $this->value,
            'from_date' => $this->fromDate ?: null,
            'to_date' => $this->toDate ?: null,
            'priority' => $this->priority,
            'is_active' => true,
        ]);

        $this->value = '0';
        Notification::make()->title('Adjustment rule saved.')->success()->send();
    }

    public function toggleRule(int $ruleId): void
    {
        $rule = AdjustmentRule::query()->findOrFail($ruleId);
        $rule->update(['is_active' => ! $rule->is_active]);
    }

    public function openOverride(int $viewId): void
    {
        $view = SaleLineSupplierView::query()->findOrFail($viewId);
        $this->overrideViewId = $view->id;
        $this->overrideWeight = (string) $view->supplier_weight;
        $this->overrideRate = (string) $view->supplier_rate;
    }

    public function saveOverride(): void
    {
        if (! $this->overrideViewId) {
            return;
        }
        $view = SaleLineSupplierView::query()->findOrFail($this->overrideViewId);
        app(AdjustmentService::class)->manualOverride($view, $this->overrideWeight, $this->overrideRate);
        $this->overrideViewId = null;
        Notification::make()->title('Supplier view updated.')->success()->send();
    }

    protected function getViewData(): array
    {
        $marginData = app(AdjustmentService::class)->marginReport($this->fromDate, $this->toDate, $this->supplierId);

        return [
            'rules' => AdjustmentRule::query()->with(['supplier', 'item'])->orderBy('priority')->orderByDesc('id')->get(),
            'suppliers' => Party::query()->whereIn('type', [PartyType::SUPPLIER->value, PartyType::BOTH->value])->orderBy('name')->get(),
            'items' => Item::query()->orderBy('name')->get(),
            'types' => AdjustmentType::cases(),
            'modes' => AdjustmentMode::cases(),
            'marginData' => $marginData,
        ];
    }
}
