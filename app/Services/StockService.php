<?php

namespace App\Services;

use App\Models\Lot;

class StockService extends BaseService
{
    /**
     * Stub for M08 Stock module: record stock-in for a newly created/updated inward lot.
     */
    public function postLotIn(Lot $lot): void
    {
        $this->logActivity($lot, 'Stock in recorded for lot ' . $lot->lot_no, [
            'lot_no' => $lot->lot_no,
            'item_id' => $lot->item_id,
            'in_qty' => $lot->in_qty,
            'in_weight' => $lot->in_weight,
            'purchase_mode' => $lot->purchase_mode?->value,
        ], 'stock_in');
    }

    /**
     * Stub for M08 Stock module: reverse stock-in when a challan/lot is edited or deleted.
     */
    public function reverseLotIn(Lot $lot): void
    {
        $this->logActivity($lot, 'Stock in reversed for lot ' . $lot->lot_no, [
            'lot_no' => $lot->lot_no,
            'item_id' => $lot->item_id,
            'in_qty' => $lot->in_qty,
            'in_weight' => $lot->in_weight,
        ], 'stock_reverse');
    }
}
