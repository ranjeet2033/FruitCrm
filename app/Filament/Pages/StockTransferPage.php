<?php

namespace App\Filament\Pages;

use App\Enums\LotStatus;
use App\Enums\StockTransferType;
use App\Exceptions\PeriodLockedException;
use App\Models\Lot;
use App\Models\StockTransfer;
use App\Models\Store;
use App\Services\StockService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Validation\ValidationException;

class StockTransferPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.stock-transfer';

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

    public static function canAccess(): bool
    {
        return auth()->user()?->can('stock_transfers.view')
            || auth()->user()?->can('stock.view')
            || auth()->user()?->can('stock.manage')
            ?? false;
    }

    public function mount(): void
    {
        $this->date = now()->toDateString();
        $this->proceedsDate = now()->toDateString();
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
        try {
            $lot = Lot::query()->findOrFail((int) $this->lotId);
            $transfer = app(StockService::class)->transfer(
                lot: $lot,
                type: StockTransferType::from($this->transferType),
                qty: $this->qty,
                weight: $this->weight,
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

            Notification::make()->title(__('m05.transfer_saved', ['no' => $transfer->transfer_no]))->success()->send();
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            Notification::make()->title($msg)->danger()->send();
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
    }

    public function submitProceeds(): void
    {
        if (! $this->proceedsTransferId) {
            return;
        }

        try {
            $tr = StockTransfer::query()->findOrFail($this->proceedsTransferId);
            app(StockService::class)->receiveOtherMandiProceeds($tr, [
                'date' => $this->proceedsDate,
                'qty_sold' => $this->proceedsQtySold,
                'weight_sold' => $this->proceedsWeightSold,
                'gross_amount' => $this->proceedsGross,
                'expenses' => $this->proceedsExpenses,
            ]);

            $this->proceedsTransferId = null;
            Notification::make()->title(__('m05.proceeds_saved', ['no' => $tr->transfer_no]))->success()->send();
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            Notification::make()->title($msg)->danger()->send();
        }
    }

    protected function getViewData(): array
    {
        return [
            'lots' => Lot::query()->with(['item', 'store'])->where('status', LotStatus::OPEN)->orderByDesc('id')->get(),
            'stores' => Store::query()->where('is_active', true)->orderBy('name')->get(),
            'transfers' => StockTransfer::query()->with(['lot', 'item', 'fromStore', 'toStore'])->orderByDesc('date')->orderByDesc('id')->limit(50)->get(),
            'transferTypes' => StockTransferType::cases(),
        ];
    }
}
