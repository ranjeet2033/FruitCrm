<?php

namespace App\Livewire\Pages;

use App\Enums\LotStatus;
use App\Enums\RipeningStage;
use App\Models\Lot;
use App\Models\Store;
use App\Services\LotManagementService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Illuminate\Support\Facades\Gate;

#[Layout('layouts.app')]
class LotManagementPage extends Component
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';

        protected string $view = 'livewire.pages.lot-management';

    public string $search = '';

    public string $statusFilter = 'open';

    public ?int $storeFilter = null;

    public ?int $editingLotId = null;

    public string $editGradeLabel = '';

    public string $editBoxSize = '';

    public string $editRipeningStage = '';

    public string $editBestBefore = '';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.inventory');
    }

    public static function getNavigationLabel(): string
    {
        return __('m05.lot_management');
    }

    public function getTitle(): string
    {
        return __('m05.lot_management');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('lots.view')
            || auth()->user()?->can('stock.view')
            || auth()->user()?->can('stock.manage')
            ?? false;
    }

    public function openEditFruit(int $lotId): void
    {
        $lot = Lot::query()->findOrFail($lotId);
        $this->editingLotId = $lot->id;
        $this->editGradeLabel = (string) ($lot->grade_label ?? '');
        $this->editBoxSize = (string) ($lot->box_size ?? '');
        $this->editRipeningStage = (string) ($lot->ripening_stage?->value ?? '');
        $this->editBestBefore = $lot->best_before_date?->toDateString() ?? '';
    }

    public function saveFruitDetails(): void
    {
        if (! $this->editingLotId) {
            return;
        }

        $lot = Lot::query()->findOrFail($this->editingLotId);
        app(LotManagementService::class)->updateFruitDetails($lot, [
            'grade_label' => $this->editGradeLabel ?: null,
            'box_size' => $this->editBoxSize ?: null,
            'ripening_stage' => $this->editRipeningStage ?: null,
            'best_before_date' => $this->editBestBefore ?: null,
        ]);

        $this->editingLotId = null;
        $this->dispatch('mandi-toast', type: 'success', message: __('m05.lot_updated', ['no' => $lot->lot_no]));
    }

    public function closeLot(int $lotId): void
    {
        $lot = Lot::query()->findOrFail($lotId);
        Gate::authorize('close', $lot);
        app(LotManagementService::class)->closeLot($lot);
        $this->dispatch('mandi-toast', type: 'success', message: __('m05.lot_updated', ['no' => $lot->lot_no]));
    }

    public function reopenLot(int $lotId): void
    {
        $lot = Lot::query()->findOrFail($lotId);
        Gate::authorize('reopen', $lot);
        app(LotManagementService::class)->reopenLot($lot);
        $this->dispatch('mandi-toast', type: 'success', message: __('m05.lot_updated', ['no' => $lot->lot_no]));
    }

    protected function getViewData(): array
    {
        $lots = Lot::query()
            ->with(['item', 'supplier', 'store', 'grade'])
            ->when($this->search !== '', function ($q): void {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('lot_no', 'like', $term)
                        ->orWhereHas('item', fn ($iq) => $iq->where('name', 'like', $term))
                        ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', $term));
                });
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->storeFilter, fn ($q) => $q->where('store_id', $this->storeFilter))
            ->orderByDesc('lot_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return [
            'lots' => $lots,
            'stores' => Store::query()->where('is_active', true)->orderBy('name')->get(),
            'statuses' => LotStatus::cases(),
            'ripeningStages' => RipeningStage::cases(),
            'alerts' => app(LotManagementService::class)->getAlerts(),
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.lot-management', $this->getViewData());
    }
}
