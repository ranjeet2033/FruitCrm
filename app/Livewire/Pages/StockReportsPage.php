<?php

namespace App\Livewire\Pages;

use App\Models\Item;
use App\Models\Store;
use App\Services\StockReportService;
use App\Support\TenantContext;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class StockReportsPage extends Component
{
    use WithPagination;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected string $view = 'livewire.pages.stock-reports';

    public string $activeTab = 'lot_wise';

    public string $fromDate = '';

    public string $toDate = '';

    public string $search = '';

    public ?int $storeId = null;

    public ?int $itemId = null;

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.inventory');
    }

    public static function getNavigationLabel(): string
    {
        return __('m05.stock_reports');
    }

    public function getTitle(): string
    {
        return __('m05.stock_reports');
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
            || $user->can('stock.view')
            || $user->can('reports.view')
            || $user->can('stock.manage')
        );
    }

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function updatedActiveTab(): void
    {
        $this->resetPage();
    }

    public function updatedFromDate(): void
    {
        $this->resetPage();
    }

    public function updatedToDate(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStoreId(): void
    {
        $this->resetPage();
    }

    public function updatedItemId(): void
    {
        $this->resetPage();
    }

    protected function paginateCollection(Collection $items, int $perPage = 20): LengthAwarePaginator
    {
        $page = $this->getPage();

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'page']
        );
    }

    protected function filterBySearch(Collection $rows, callable $haystackFn): Collection
    {
        $needle = mb_strtolower(trim($this->search));
        if ($needle === '') {
            return $rows;
        }

        return $rows->filter(fn ($row) => str_contains(mb_strtolower((string) $haystackFn($row)), $needle))->values();
    }

    public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $svc = app(StockReportService::class);
        $tab = $this->activeTab;

        return response()->streamDownload(function () use ($svc, $tab): void {
            $out = fopen('php://output', 'w');
            if ($tab === 'lot_wise') {
                fputcsv($out, ['Lot No', 'Item', 'Store', 'Balance Qty', 'Balance Weight', 'Cost Value']);
                foreach ($this->filterBySearch($svc->lotWiseStock($this->storeId, $this->itemId), fn ($r) => $r->lot_no . ' ' . $r->item?->name . ' ' . $r->store?->name) as $r) {
                    fputcsv($out, [$r->lot_no, $r->item?->name, $r->store?->name ?? '-', $r->balance_qty, $r->balance_weight, $r->cost_amount]);
                }
            } elseif ($tab === 'store_wise') {
                fputcsv($out, ['Store', 'Lots', 'Total Qty', 'Total Weight']);
                foreach ($this->filterBySearch($svc->storeWiseStock(), fn ($r) => $r->store_name) as $r) {
                    fputcsv($out, [$r->store_name, $r->lot_count, $r->total_qty, $r->total_weight]);
                }
            } elseif ($tab === 'item_wise') {
                fputcsv($out, ['Item', 'Lots', 'Total Qty', 'Total Weight']);
                foreach ($this->filterBySearch($svc->itemWiseStock(), fn ($r) => $r->item_name) as $r) {
                    fputcsv($out, [$r->item_name, $r->lot_count, $r->total_qty, $r->total_weight]);
                }
            } elseif ($tab === 'supplier_wise') {
                fputcsv($out, ['Supplier Code', 'Supplier Name', 'Lots', 'Total Qty', 'Total Weight']);
                foreach ($this->filterBySearch($svc->supplierWiseStock(), fn ($r) => $r->supplier_code . ' ' . $r->supplier_name) as $r) {
                    fputcsv($out, [$r->supplier_code, $r->supplier_name, $r->lot_count, $r->total_qty, $r->total_weight]);
                }
            } elseif ($tab === 'ledger') {
                fputcsv($out, ['Date', 'Lot', 'Type', 'Qty In', 'Weight In', 'Qty Out', 'Weight Out', 'Remarks']);
                foreach ($this->filterBySearch($svc->stockLedger($this->fromDate, $this->toDate, $this->itemId, $this->storeId), fn ($r) => ($r->lot?->lot_no ?? '') . ' ' . $r->movement_type . ' ' . $r->remarks) as $r) {
                    fputcsv($out, [dmy($r->date), $r->lot?->lot_no, $r->movement_type, $r->qty_in, $r->weight_in, $r->qty_out, $r->weight_out, $r->remarks]);
                }
            } elseif ($tab === 'wastage') {
                fputcsv($out, ['Adjustment No', 'Date', 'Lot', 'Type', 'Qty', 'Weight', 'Reason']);
                foreach ($this->filterBySearch($svc->wastageReport($this->fromDate, $this->toDate), fn ($r) => $r->adjustment_no . ' ' . ($r->lot?->lot_no ?? '') . ' ' . $r->reason) as $r) {
                    fputcsv($out, [$r->adjustment_no, dmy($r->date), $r->lot?->lot_no, $r->adjustment_type?->label(), $r->qty, $r->weight, $r->reason]);
                }
            } elseif ($tab === 'transfers') {
                fputcsv($out, ['Transfer No', 'Date', 'Lot', 'Destination', 'Qty', 'Weight', 'Status']);
                foreach ($this->filterBySearch($svc->transferReport($this->fromDate, $this->toDate), fn ($r) => $r->transfer_no . ' ' . ($r->lot?->lot_no ?? '') . ' ' . ($r->toStore?->name ?? $r->destination_mandi)) as $r) {
                    fputcsv($out, [$r->transfer_no, dmy($r->date), $r->lot?->lot_no, $r->toStore?->name ?? $r->destination_mandi, $r->qty, $r->weight, $r->status?->label()]);
                }
            }
            fclose($out);
        }, 'stock-report-' . $tab . '-' . now()->format('Ymd') . '.csv');
    }

    protected function getViewData(): array
    {
        $svc = app(StockReportService::class);
        $cid = TenantContext::companyId();

        $lotWiseRaw = $this->activeTab === 'lot_wise'
            ? $this->filterBySearch($svc->lotWiseStock($this->storeId, $this->itemId), fn ($r) => $r->lot_no . ' ' . ($r->item?->name ?? '') . ' ' . ($r->store?->name ?? ''))
            : collect();

        $storeWiseRaw = $this->activeTab === 'store_wise'
            ? $this->filterBySearch($svc->storeWiseStock(), fn ($r) => $r->store_name ?? '')
            : collect();

        $itemWiseRaw = $this->activeTab === 'item_wise'
            ? $this->filterBySearch($svc->itemWiseStock(), fn ($r) => $r->item_name ?? '')
            : collect();

        $supplierWiseRaw = $this->activeTab === 'supplier_wise'
            ? $this->filterBySearch($svc->supplierWiseStock(), fn ($r) => ($r->supplier_code ?? '') . ' ' . ($r->supplier_name ?? ''))
            : collect();

        $ledgerRaw = $this->activeTab === 'ledger'
            ? $this->filterBySearch($svc->stockLedger($this->fromDate, $this->toDate, $this->itemId, $this->storeId), fn ($r) => ($r->lot?->lot_no ?? '') . ' ' . $r->movement_type . ' ' . ($r->remarks ?? ''))
            : collect();

        $wastageRaw = $this->activeTab === 'wastage'
            ? $this->filterBySearch($svc->wastageReport($this->fromDate, $this->toDate), fn ($r) => $r->adjustment_no . ' ' . ($r->lot?->lot_no ?? '') . ' ' . ($r->reason ?? ''))
            : collect();

        $transfersRaw = $this->activeTab === 'transfers'
            ? $this->filterBySearch($svc->transferReport($this->fromDate, $this->toDate), fn ($r) => $r->transfer_no . ' ' . ($r->lot?->lot_no ?? '') . ' ' . ($r->toStore?->name ?? $r->destination_mandi ?? ''))
            : collect();

        return [
            'stores' => Store::query()->where('company_id', $cid)->where('is_active', true)->orderBy('name')->get(),
            'items' => Item::query()->where('company_id', $cid)->where('is_active', true)->orderBy('name')->get(),
            'lotWise' => $this->activeTab === 'lot_wise' ? $this->paginateCollection($lotWiseRaw) : collect(),
            'lotWiseTotals' => ['qty' => $lotWiseRaw->sum('balance_qty'), 'weight' => $lotWiseRaw->sum('balance_weight'), 'cost' => $lotWiseRaw->sum('cost_amount')],
            'storeWise' => $this->activeTab === 'store_wise' ? $this->paginateCollection($storeWiseRaw) : collect(),
            'storeWiseTotals' => ['lots' => $storeWiseRaw->sum('lot_count'), 'qty' => $storeWiseRaw->sum('total_qty'), 'weight' => $storeWiseRaw->sum('total_weight')],
            'itemWise' => $this->activeTab === 'item_wise' ? $this->paginateCollection($itemWiseRaw) : collect(),
            'itemWiseTotals' => ['lots' => $itemWiseRaw->sum('lot_count'), 'qty' => $itemWiseRaw->sum('total_qty'), 'weight' => $itemWiseRaw->sum('total_weight')],
            'supplierWise' => $this->activeTab === 'supplier_wise' ? $this->paginateCollection($supplierWiseRaw) : collect(),
            'supplierWiseTotals' => ['lots' => $supplierWiseRaw->sum('lot_count'), 'qty' => $supplierWiseRaw->sum('total_qty'), 'weight' => $supplierWiseRaw->sum('total_weight')],
            'ledger' => $this->activeTab === 'ledger' ? $this->paginateCollection($ledgerRaw) : collect(),
            'ageing' => $this->activeTab === 'ageing' ? $svc->ageingReport() : [],
            'wastage' => $this->activeTab === 'wastage' ? $this->paginateCollection($wastageRaw) : collect(),
            'transfers' => $this->activeTab === 'transfers' ? $this->paginateCollection($transfersRaw) : collect(),
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.stock-reports', $this->getViewData());
    }
}
