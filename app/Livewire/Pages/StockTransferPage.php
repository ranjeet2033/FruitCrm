<?php

namespace App\Livewire\Pages;

use App\Enums\LotStatus;
use App\Enums\StockTransferType;
use App\Exceptions\PeriodLockedException;
use App\Models\Lot;
use App\Models\StockTransfer;
use App\Models\Store;
use App\Services\StockService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

#[Layout('layouts.app')]
class StockTransferPage extends Component
{
    use WithPagination;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';

    protected string $view = 'livewire.pages.stock-transfer';

    public string $search = '';

    public string $typeFilter = '';

    public string $date = '';

    public string $transferType = 'store_to_store';

    public ?int $lotId = null;

    public ?int $toStoreId = null;

    public string $destinationMandi = '';

    public string $vehicleNo = '';

    public string $qty = '0';

    public string $weight = '0';

    public string $remarks = '';

    // Receive Other-Mandi Proceeds
    public ?int $proceedsTransferId = null;

    public string $proceedsDate = '';

    public string $proceedsQtySold = '0';

    public string $proceedsWeightSold = '0';

    public string $proceedsGross = '0';

    public string $proceedsExpenses = '0';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.inventory');
    }

    public static function getNavigationLabel(): string
    {
        return __('m05.stock_transfers');
    }

    public function getTitle(): string
    {
        return __('m05.stock_transfers');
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
            || $user->can('stock_transfers.view')
            || $user->can('stock.view')
            || $user->can('stock.manage')
        );
    }

    public function mount(): void
    {
        $this->date = now()->toDateString();
        $this->proceedsDate = now()->toDateString();
    }

    public function updatedSearch(): void
    {
        $this->resetPage('transfersPage');
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage('transfersPage');
    }

    public function updatedLotId($value): void
    {
        $lot = Lot::query()->find((int) $value);
        if ($lot) {
            $this->qty = (string) $lot->balance_qty;
            $this->weight = (string) $lot->balance_weight;
        }
    }

    public function submitTransfer(): void
    {
        Gate::authorize('create', StockTransfer::class);

        $this->validate([
            'date' => ['required', 'date'],
            'transferType' => ['required', 'string'],
            'lotId' => ['required', 'integer', 'exists:lots,id'],
            'toStoreId' => ['required_if:transferType,store_to_store', 'nullable', 'integer', 'exists:stores,id'],
            'destinationMandi' => ['required_if:transferType,other_mandi', 'nullable', 'string', 'max:255'],
            'qty' => ['nullable', 'numeric', 'min:0'],
            'weight' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ((float) $this->qty <= 0 && (float) $this->weight <= 0) {
            $msg = 'Enter Qty or Weight greater than 0.';
            $this->addError('transfer', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);

            return;
        }

        try {
            $lot = Lot::query()->findOrFail((int) $this->lotId);
            $transfer = app(StockService::class)->transfer(
                lot: $lot,
                type: StockTransferType::from($this->transferType),
                qty: $this->qty ?: '0',
                weight: $this->weight ?: '0',
                toStoreId: $this->toStoreId,
                destinationMandi: $this->destinationMandi,
                vehicleNo: $this->vehicleNo,
                date: $this->date,
                remarks: $this->remarks
            );

            $this->qty = '0';
            $this->weight = '0';
            $this->destinationMandi = '';
            $this->vehicleNo = '';
            $this->remarks = '';
            $this->resetErrorBag('transfer');
            $this->resetPage('transfersPage');

            $this->dispatch('mandi-toast', type: 'success', message: __('m05.transfer_saved', ['no' => $transfer->transfer_no]));
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('transfer', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (PeriodLockedException|\Throwable $e) {
            $this->addError('transfer', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function openProceeds(int $transferId): void
    {
        $tr = StockTransfer::query()->findOrFail($transferId);
        $this->proceedsTransferId = $tr->id;
        $this->proceedsDate = now()->toDateString();
        $this->proceedsQtySold = (string) $tr->qty;
        $this->proceedsWeightSold = (string) $tr->weight;
        $this->proceedsGross = '0';
        $this->proceedsExpenses = '0';
        $this->resetErrorBag('proceeds');
    }

    public function submitProceeds(): void
    {
        Gate::authorize('create', StockTransfer::class);

        if (! $this->proceedsTransferId) {
            return;
        }

        $this->validate([
            'proceedsDate' => ['required', 'date'],
            'proceedsQtySold' => ['nullable', 'numeric', 'min:0'],
            'proceedsWeightSold' => ['nullable', 'numeric', 'min:0'],
            'proceedsGross' => ['required', 'numeric', 'min:0'],
            'proceedsExpenses' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $tr = StockTransfer::query()->findOrFail($this->proceedsTransferId);
            app(StockService::class)->receiveOtherMandiProceeds($tr, [
                'date' => $this->proceedsDate,
                'qty_sold' => $this->proceedsQtySold ?: '0',
                'weight_sold' => $this->proceedsWeightSold ?: '0',
                'gross_amount' => $this->proceedsGross,
                'expenses' => $this->proceedsExpenses ?: '0',
            ]);

            $this->proceedsTransferId = null;
            $this->resetErrorBag('proceeds');
            $this->dispatch('mandi-toast', type: 'success', message: __('m05.proceeds_saved', ['no' => $tr->transfer_no]));
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('proceeds', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (PeriodLockedException|\Throwable $e) {
            $this->addError('proceeds', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    protected function getViewData(): array
    {
        $cid = TenantContext::companyId();

        $transfers = StockTransfer::query()
            ->where('company_id', $cid)
            ->when($this->typeFilter !== '', fn ($q) => $q->where('transfer_type', $this->typeFilter))
            ->when(trim($this->search) !== '', function ($q): void {
                $s = '%' . trim($this->search) . '%';
                $q->where(fn ($sub) => $sub->where('transfer_no', 'like', $s)
                    ->orWhere('destination_mandi', 'like', $s)
                    ->orWhere('vehicle_no', 'like', $s)
                    ->orWhereHas('lot', fn ($lq) => $lq->where('lot_no', 'like', $s))
                    ->orWhereHas('item', fn ($iq) => $iq->where('name', 'like', $s)));
            })
            ->with(['lot', 'item', 'fromStore', 'toStore'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'transfersPage');

        return [
            'lots' => Lot::query()->where('company_id', $cid)->with(['item', 'store'])->where('status', LotStatus::OPEN)->orderByDesc('id')->get(),
            'stores' => Store::query()->where('company_id', $cid)->where('is_active', true)->orderBy('name')->get(),
            'transfers' => $transfers,
            'transferTypes' => StockTransferType::cases(),
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.stock-transfer', $this->getViewData());
    }
}
