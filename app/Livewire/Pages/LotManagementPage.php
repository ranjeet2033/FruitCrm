<?php

namespace App\Livewire\Pages;

use App\Enums\LotStatus;
use App\Enums\RipeningStage;
use App\Models\Lot;
use App\Models\Store;
use App\Services\LotManagementService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class LotManagementPage extends Component
{
    use WithPagination;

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
        $user = auth()->user();

        return $user !== null && (
            $user->hasAnyRole(['Super Admin', 'Owner'])
            || $user->can('lots.view')
            || $user->can('stock.view')
            || $user->can('stock.manage')
        );
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStoreFilter(): void
    {
        $this->resetPage();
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

        try {
            $lot = Lot::query()->findOrFail($this->editingLotId);
            Gate::authorize('update', $lot);
            app(LotManagementService::class)->updateFruitDetails($lot, [
                'grade_label' => $this->editGradeLabel ?: null,
                'box_size' => $this->editBoxSize ?: null,
                'ripening_stage' => $this->editRipeningStage ?: null,
                'best_before_date' => $this->editBestBefore ?: null,
            ]);

            $this->editingLotId = null;
            $this->dispatch('mandi-toast', type: 'success', message: __('m05.lot_updated', ['no' => $lot->lot_no]));
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function closeLot(int $lotId): void
    {
        try {
            $lot = Lot::query()->findOrFail($lotId);
            Gate::authorize('close', $lot);
            app(LotManagementService::class)->closeLot($lot);
            $this->dispatch('mandi-toast', type: 'success', message: __('m05.lot_updated', ['no' => $lot->lot_no]));
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function reopenLot(int $lotId): void
    {
        try {
            $lot = Lot::query()->findOrFail($lotId);
            Gate::authorize('reopen', $lot);
            app(LotManagementService::class)->reopenLot($lot);
            $this->dispatch('mandi-toast', type: 'success', message: __('m05.lot_updated', ['no' => $lot->lot_no]));
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    protected function getViewData(): array
    {
        $cid = TenantContext::companyId();
        $baseQuery = Lot::query()
            ->where('company_id', $cid)
            ->when(trim($this->search) !== '', function ($q): void {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('lot_no', 'like', $term)
                        ->orWhereHas('item', fn ($iq) => $iq->where('name', 'like', $term)->orWhere('code', 'like', $term))
                        ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', $term)->orWhere('code', 'like', $term));
                });
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->storeFilter, fn ($q) => $q->where('store_id', $this->storeFilter));

        $summary = [
            'count' => (clone $baseQuery)->count(),
            'balance_qty' => (string) (clone $baseQuery)->sum('balance_qty'),
            'balance_weight' => (string) (clone $baseQuery)->sum('balance_weight'),
        ];

        $lots = (clone $baseQuery)
            ->with(['item', 'supplier', 'store', 'grade'])
            ->orderByDesc('lot_date')
            ->orderByDesc('id')
            ->paginate(20);

        return [
            'lots' => $lots,
            'summary' => $summary,
            'stores' => Store::query()->where('company_id', $cid)->where('is_active', true)->orderBy('name')->get(),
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
