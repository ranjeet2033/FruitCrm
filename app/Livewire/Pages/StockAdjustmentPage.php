<?php

namespace App\Livewire\Pages;

use App\Enums\ApprovalStatus;
use App\Enums\LotStatus;
use App\Enums\StockAdjustmentType;
use App\Exceptions\PeriodLockedException;
use App\Models\Lot;
use App\Models\StockAdjustment;
use App\Services\StockReportService;
use App\Services\StockService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

#[Layout('layouts.app')]
class StockAdjustmentPage extends Component
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

        protected string $view = 'livewire.pages.stock-adjustment';

    public string $date = '';

    public ?int $lotId = null;

    public string $adjustmentType = 'damage';

    public string $qty = '0';

    public string $weight = '0';

    public string $reason = '';

    // Physical verification
    public ?int $verifyLotId = null;

    public string $countedQty = '0';

    public string $countedWeight = '0';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.inventory');
    }

    public static function getNavigationLabel(): string
    {
        return __('m05.stock_adjustments');
    }

    public function getTitle(): string
    {
        return __('m05.stock_adjustments');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && (
            $user->hasAnyRole(['Super Admin', 'Owner'])
            || $user->can('stock_adjustments.view')
            || $user->can('stock.view')
            || $user->can('stock.manage')
        );
    }

    public function mount(): void
    {
        $this->date = now()->toDateString();
    }

    public function submitAdjustment(): void
    {
        Gate::authorize('create', StockAdjustment::class);

        try {
            $lot = Lot::query()->findOrFail((int) $this->lotId);
            $adj = app(StockService::class)->adjust(
                lot: $lot,
                type: StockAdjustmentType::from($this->adjustmentType),
                qty: $this->qty,
                weight: $this->weight,
                reason: $this->reason,
                date: $this->date
            );

            $this->qty = '0';
            $this->weight = '0';
            $this->reason = '';

            $this->dispatch('mandi-toast', type: 'success', message: __('m05.adjustment_saved', ['no' => $adj->adjustment_no]));
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        }
    }

    public function approve(int $adjustmentId): void
    {
        $adj = StockAdjustment::query()->findOrFail($adjustmentId);
        Gate::authorize('approve', $adj);
        app(StockService::class)->approveAdjustment($adj);
        $this->dispatch('mandi-toast', type: 'success', message: __('m05.adjustment_approved', ['no' => $adj->adjustment_no]));
    }

    public function updatedVerifyLotId($value): void
    {
        $lot = Lot::query()->find((int) $value);
        if ($lot) {
            $this->countedQty = (string) $lot->balance_qty;
            $this->countedWeight = (string) $lot->balance_weight;
        }
    }

    public function submitVerification(): void
    {
        Gate::authorize('create', StockAdjustment::class);

        try {
            $lot = Lot::query()->findOrFail((int) $this->verifyLotId);
            $adj = app(StockReportService::class)->postPhysicalVerification($lot, $this->countedQty, $this->countedWeight);
            if ($adj) {
                $this->dispatch('mandi-toast', type: 'success', message: __('m05.adjustment_saved', ['no' => $adj->adjustment_no]));
            }
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        }
    }

    protected function getViewData(): array
    {
        $verifyLot = $this->verifyLotId ? Lot::query()->find($this->verifyLotId) : null;

        return [
            'lots' => Lot::query()->with(['item', 'store'])->where('status', LotStatus::OPEN)->orderByDesc('id')->get(),
            'adjustmentTypes' => StockAdjustmentType::cases(),
            'adjustments' => StockAdjustment::query()->with(['lot', 'item', 'store'])->orderByDesc('date')->orderByDesc('id')->limit(50)->get(),
            'verifyLot' => $verifyLot,
            'pendingStatus' => ApprovalStatus::PENDING,
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.stock-adjustment', $this->getViewData());
    }
}
