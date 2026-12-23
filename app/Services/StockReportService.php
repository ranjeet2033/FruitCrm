<?php

namespace App\Services;

use App\Enums\LotStatus;
use App\Enums\StockAdjustmentType;
use App\Models\Lot;
use App\Models\StockAdjustment;
use App\Models\StockLedger;
use App\Models\StockTransfer;
use Illuminate\Support\Collection;

class StockReportService extends BaseService
{
    public function lotWiseStock(?int $storeId = null, ?int $itemId = null, string $status = ''): Collection
    {
        return Lot::query()
            ->with(['item', 'supplier', 'store', 'grade'])
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
            ->when($itemId, fn ($q) => $q->where('item_id', $itemId))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('lot_date')
            ->orderByDesc('id')
            ->get();
    }

    public function storeWiseStock(): Collection
    {
        return Lot::query()
            ->leftJoin('stores', 'stores.id', '=', 'lots.store_id')
            ->where('lots.status', LotStatus::OPEN->value)
            ->selectRaw("lots.store_id, COALESCE(stores.name, 'Unassigned') as store_name, COUNT(lots.id) as lot_count, SUM(lots.balance_qty) as total_qty, SUM(lots.balance_weight) as total_weight")
            ->groupBy('lots.store_id', 'stores.name')
            ->orderBy('store_name')
            ->get();
    }

    public function itemWiseStock(): Collection
    {
        return Lot::query()
            ->join('items', 'items.id', '=', 'lots.item_id')
            ->where('lots.status', LotStatus::OPEN->value)
            ->selectRaw('lots.item_id, items.name as item_name, items.name_hindi as item_name_hindi, COUNT(lots.id) as lot_count, SUM(lots.balance_qty) as total_qty, SUM(lots.balance_weight) as total_weight')
            ->groupBy('lots.item_id', 'items.name', 'items.name_hindi')
            ->orderBy('items.name')
            ->get();
    }

    public function supplierWiseStock(): Collection
    {
        return Lot::query()
            ->join('parties', 'parties.id', '=', 'lots.supplier_id')
            ->where('lots.status', LotStatus::OPEN->value)
            ->selectRaw('lots.supplier_id, parties.name as supplier_name, parties.code as supplier_code, COUNT(lots.id) as lot_count, SUM(lots.balance_qty) as total_qty, SUM(lots.balance_weight) as total_weight')
            ->groupBy('lots.supplier_id', 'parties.name', 'parties.code')
            ->orderBy('parties.name')
            ->get();
    }

    /**
     * Group open stock into 0-1, 2-3, 4-7, and 7+ day ageing buckets.
     *
     * @return array<string, array{bucket: string, lots: Collection<int, Lot>, total_qty: string, total_weight: string}>
     */
    public function ageingReport(): array
    {
        $lots = Lot::query()
            ->with(['item', 'supplier', 'store'])
            ->where('status', LotStatus::OPEN->value)
            ->where('balance_qty', '>', 0)
            ->orderBy('lot_date')
            ->get();

        $buckets = [];
        foreach (['0-1', '2-3', '4-7', '7+'] as $key) {
            $buckets[$key] = [
                'bucket' => $key,
                'lots' => collect(),
                'total_qty' => '0.000',
                'total_weight' => '0.000',
            ];
        }

        foreach ($lots as $lot) {
            $bucket = $lot->ageingBucket();
            $buckets[$bucket]['lots']->push($lot);
            $buckets[$bucket]['total_qty'] = bcadd($buckets[$bucket]['total_qty'], (string) $lot->balance_qty, 3);
            $buckets[$bucket]['total_weight'] = bcadd($buckets[$bucket]['total_weight'], (string) $lot->balance_weight, 3);
        }

        return $buckets;
    }

    public function stockLedger(?string $fromDate = null, ?string $toDate = null, ?int $itemId = null, ?int $storeId = null): Collection
    {
        return StockLedger::query()
            ->with(['lot', 'item', 'store'])
            ->when($fromDate, fn ($q) => $q->whereDate('date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('date', '<=', $toDate))
            ->when($itemId, fn ($q) => $q->where('item_id', $itemId))
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(250)
            ->get();
    }

    public function wastageReport(?string $fromDate = null, ?string $toDate = null): Collection
    {
        return StockAdjustment::query()
            ->with(['lot', 'item', 'store'])
            ->when($fromDate, fn ($q) => $q->whereDate('date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('date', '<=', $toDate))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();
    }

    public function transferReport(?string $fromDate = null, ?string $toDate = null): Collection
    {
        return StockTransfer::query()
            ->with(['lot', 'item', 'fromStore', 'toStore'])
            ->when($fromDate, fn ($q) => $q->whereDate('date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('date', '<=', $toDate))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Post physical stock verification variance for a lot.
     */
    public function postPhysicalVerification(Lot $lot, float|int|string $countedQty, float|int|string $countedWeight, string $reason = 'Physical stock verification'): ?StockAdjustment
    {
        $qtyDiff = bcsub((string) $lot->balance_qty, number_format((float) $countedQty, 3, '.', ''), 3);
        $wtDiff = bcsub((string) $lot->balance_weight, number_format((float) $countedWeight, 3, '.', ''), 3);

        if (bccomp($qtyDiff, '0.000', 3) <= 0 && bccomp($wtDiff, '0.000', 3) <= 0) {
            return null;
        }

        return app(StockService::class)->adjust(
            lot: $lot,
            type: StockAdjustmentType::PHYSICAL_VARIANCE,
            qty: max(0, (float) $qtyDiff),
            weight: max(0, (float) $wtDiff),
            reason: $reason
        );
    }
}
