<?php

namespace App\Livewire\Pages;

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
use Livewire\Attributes\Layout;
use Livewire\Component;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

#[Layout('layouts.app')]
class AdjustmentRulesPage extends Component
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

        protected string $view = 'livewire.pages.adjustment-rules';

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

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->hasAnyRole(['Super Admin', 'Owner', 'Munim']);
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
            $this->dispatch('mandi-toast', type: 'error', message: __('m07_m08.invalid_password'));
            return;
        }

        session(['adjustments_unlocked' => true]);
        $this->unlocked = true;
        $this->passwordInput = '';
    }

    public function createRule(): void
    {
        abort_unless($this->unlocked, 403);
        Gate::authorize('create', AdjustmentRule::class);

        $this->validate([
            'type' => ['required', 'string'],
            'mode' => ['required', 'string'],
            'value' => ['required', 'numeric'],
            'priority' => ['required', 'integer', 'min:0', 'max:9999'],
            'fromDate' => ['nullable', 'date'],
            'toDate' => ['nullable', 'date', 'after_or_equal:fromDate'],
        ]);

        try {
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
            $this->resetErrorBag('rule');
            $this->dispatch('mandi-toast', type: 'success', message: 'Adjustment rule saved.');
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('rule', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('rule', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function toggleRule(int $ruleId): void
    {
        abort_unless($this->unlocked, 403);

        try {
            $rule = AdjustmentRule::query()->findOrFail($ruleId);
            Gate::authorize('update', $rule);
            $rule->update(['is_active' => ! $rule->is_active]);
            $this->dispatch('mandi-toast', type: 'info', message: $rule->is_active ? 'Rule activated.' : 'Rule deactivated.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function deleteRule(int $ruleId): void
    {
        abort_unless($this->unlocked, 403);

        try {
            $rule = AdjustmentRule::query()->findOrFail($ruleId);
            Gate::authorize('delete', $rule);
            $rule->delete();
            $this->dispatch('mandi-toast', type: 'success', message: 'Adjustment rule deleted.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function openOverride(int $viewId): void
    {
        $view = SaleLineSupplierView::query()->findOrFail($viewId);
        $this->overrideViewId = $view->id;
        $this->overrideWeight = (string) $view->supplier_weight;
        $this->overrideRate = (string) $view->supplier_rate;
        $this->resetErrorBag('override');
    }

    public function saveOverride(): void
    {
        abort_unless($this->unlocked, 403);
        Gate::authorize('create', AdjustmentRule::class);

        if (! $this->overrideViewId) {
            return;
        }

        $this->validate([
            'overrideWeight' => ['required', 'numeric', 'min:0'],
            'overrideRate' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $view = SaleLineSupplierView::query()->findOrFail($this->overrideViewId);
            app(AdjustmentService::class)->manualOverride($view, $this->overrideWeight, $this->overrideRate);
            $this->overrideViewId = null;
            $this->resetErrorBag('override');
            $this->dispatch('mandi-toast', type: 'success', message: 'Supplier view updated.');
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('override', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('override', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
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

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.adjustment-rules', $this->getViewData());
    }
}
