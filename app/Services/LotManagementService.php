<?php

namespace App\Services;

use App\Enums\LotStatus;
use App\Enums\RipeningStage;
use App\Models\Lot;
use App\Support\TenantContext;

class LotManagementService extends BaseService
{
    public function closeLot(Lot $lot): Lot
    {
        return $this->transaction(function () use ($lot): Lot {
            $locked = Lot::withoutGlobalScope('company')->lockForUpdate()->findOrFail($lot->id);
            $locked->update(['status' => LotStatus::CLOSED]);

            $this->logActivity($locked, "Closed lot {$locked->lot_no}", ['status' => LotStatus::CLOSED->value], 'lot_closed');

            return $locked->fresh();
        });
    }

    public function reopenLot(Lot $lot): Lot
    {
        return $this->transaction(function () use ($lot): Lot {
            $locked = Lot::withoutGlobalScope('company')->lockForUpdate()->findOrFail($lot->id);
            $locked->update(['status' => LotStatus::OPEN]);

            $this->logActivity($locked, "Reopened lot {$locked->lot_no}", ['status' => LotStatus::OPEN->value], 'lot_reopened');

            return $locked->fresh();
        });
    }

    /**
     * @param  array{grade_label?: string|null, box_size?: string|null, ripening_stage?: string|RipeningStage|null, best_before_date?: string|null}  $data
     */
    public function updateFruitDetails(Lot $lot, array $data): Lot
    {
        return $this->transaction(function () use ($lot, $data): Lot {
            $locked = Lot::withoutGlobalScope('company')->lockForUpdate()->findOrFail($lot->id);
            $locked->update([
                'grade_label' => $data['grade_label'] ?? $locked->grade_label,
                'box_size' => $data['box_size'] ?? $locked->box_size,
                'ripening_stage' => $data['ripening_stage'] ?? $locked->ripening_stage,
                'best_before_date' => $data['best_before_date'] ?? $locked->best_before_date,
            ]);

            return $locked->fresh(['item', 'supplier', 'store']);
        });
    }

    /**
     * Dashboard hooks: ageing lots and low-stock lots driven by company settings.
     *
     * @return array{ageing_lots: \Illuminate\Support\Collection<int, Lot>, low_stock_lots: \Illuminate\Support\Collection<int, Lot>, ageing_threshold_days: int, low_stock_qty: float}
     */
    public function getAlerts(?int $companyId = null): array
    {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $ageingDays = (int) $this->getSetting('stock.ageing_alert_days', 3, $resolvedCompanyId);
        $lowStockQty = (float) $this->getSetting('stock.low_stock_qty', 5, $resolvedCompanyId);

        $cutoffDate = now()->subDays($ageingDays)->toDateString();

        $ageingLots = Lot::withoutGlobalScope('company')
            ->with(['item', 'supplier', 'store'])
            ->where('company_id', $resolvedCompanyId)
            ->where('status', LotStatus::OPEN)
            ->where('balance_qty', '>', 0)
            ->whereDate('lot_date', '<=', $cutoffDate)
            ->orderBy('lot_date')
            ->limit(25)
            ->get();

        $lowStockLots = Lot::withoutGlobalScope('company')
            ->with(['item', 'supplier', 'store'])
            ->where('company_id', $resolvedCompanyId)
            ->where('status', LotStatus::OPEN)
            ->where('balance_qty', '>', 0)
            ->where('balance_qty', '<=', $lowStockQty)
            ->orderBy('balance_qty')
            ->limit(25)
            ->get();

        return [
            'ageing_lots' => $ageingLots,
            'low_stock_lots' => $lowStockLots,
            'ageing_threshold_days' => $ageingDays,
            'low_stock_qty' => $lowStockQty,
        ];
    }
}
