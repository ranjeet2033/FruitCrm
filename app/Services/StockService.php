<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\DocumentType;
use App\Enums\LotStatus;
use App\Enums\PurchaseMode;
use App\Enums\StockAdjustmentType;
use App\Enums\StockTransferStatus;
use App\Enums\StockTransferType;
use App\Models\ChallanLine;
use App\Models\Lot;
use App\Models\StockAdjustment;
use App\Models\StockLedger;
use App\Models\StockTransfer;
use App\Support\NumberSeries;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class StockService extends BaseService
{
    /**
     * Wire inward challan lot creation to StockService::in().
     */
    public function postLotIn(Lot $lot): StockLedger
    {
        return $this->in(
            lot: $lot,
            qty: $lot->in_qty,
            weight: $lot->in_weight,
            storeId: $lot->store_id,
            date: $lot->lot_date,
            refType: ChallanLine::class,
            refId: $lot->challan_line_id,
            movementType: 'in',
            remarks: 'Inward challan lot ' . $lot->lot_no
        );
    }

    /**
     * Reverse stock-in entries when a challan/lot is edited or deleted.
     */
    public function reverseLotIn(Lot $lot): void
    {
        $entries = StockLedger::withoutGlobalScope('company')
            ->where('lot_id', $lot->id)
            ->where('is_reversed', false)
            ->whereNull('reversed_of_id')
            ->get();

        foreach ($entries as $entry) {
            $this->reverse($entry, 'Inward lot ' . $lot->lot_no . ' reversed');
        }
    }

    /**
     * Record stock IN into stock_ledger and increment lot balance atomically.
     */
    public function in(
        Lot $lot,
        float|int|string $qty,
        float|int|string $weight,
        ?int $storeId = null,
        CarbonInterface|string|null $date = null,
        ?string $refType = null,
        ?int $refId = null,
        string $movementType = 'in',
        ?string $remarks = null
    ): StockLedger {
        return $this->transaction(function () use (
            $lot,
            $qty,
            $weight,
            $storeId,
            $date,
            $refType,
            $refId,
            $movementType,
            $remarks
        ): StockLedger {
            $lockedLot = Lot::withoutGlobalScope('company')->lockForUpdate()->findOrFail($lot->id);
            $resolvedDate = $date ?? $lockedLot->lot_date ?? now()->toDateString();
            $fy = $this->assertPeriodOpen($resolvedDate, $lockedLot->company_id, $lockedLot->branch_id);

            $qtyDec = $this->dec($qty, 3);
            $weightDec = $this->dec($weight, 3);
            $valueDec = $this->computeValue($lockedLot, $qtyDec, $weightDec);

            $entry = StockLedger::withoutGlobalScope('company')->create([
                'company_id' => $lockedLot->company_id,
                'branch_id' => $lockedLot->branch_id,
                'financial_year_id' => $fy->id,
                'date' => $this->parseDate($resolvedDate)->toDateString(),
                'store_id' => $storeId ?? $lockedLot->store_id,
                'lot_id' => $lockedLot->id,
                'item_id' => $lockedLot->item_id,
                'qty_in' => $qtyDec,
                'qty_out' => '0.000',
                'weight_in' => $weightDec,
                'weight_out' => '0.000',
                'value' => $valueDec,
                'movement_type' => $movementType,
                'ref_type' => $refType,
                'ref_id' => $refId,
                'remarks' => $remarks,
            ]);

            $lockedLot->update([
                'balance_qty' => bcadd((string) $lockedLot->balance_qty, $qtyDec, 3),
                'balance_weight' => bcadd((string) $lockedLot->balance_weight, $weightDec, 3),
            ]);

            $this->logActivity($lockedLot, "Stock IN {$qtyDec} / {$weightDec}kg for {$lockedLot->lot_no}", [
                'stock_ledger_id' => $entry->id,
                'qty_in' => $qtyDec,
                'weight_in' => $weightDec,
                'value' => $valueDec,
            ], 'stock_in');

            return $entry;
        });
    }

    /**
     * Record stock OUT into stock_ledger and decrement lot balance atomically.
     * Rejects negative stock unless setting `stock.allow_negative` is enabled.
     */
    public function out(
        Lot $lot,
        float|int|string $qty,
        float|int|string $weight,
        ?int $storeId = null,
        CarbonInterface|string|null $date = null,
        ?string $refType = null,
        ?int $refId = null,
        string $movementType = 'out',
        ?string $remarks = null,
        bool $countAsSold = true,
        bool $countAsWastage = false
    ): StockLedger {
        return $this->transaction(function () use (
            $lot,
            $qty,
            $weight,
            $storeId,
            $date,
            $refType,
            $refId,
            $movementType,
            $remarks,
            $countAsSold,
            $countAsWastage
        ): StockLedger {
            $lockedLot = Lot::withoutGlobalScope('company')->lockForUpdate()->findOrFail($lot->id);
            $resolvedDate = $date ?? now()->toDateString();
            $fy = $this->assertPeriodOpen($resolvedDate, $lockedLot->company_id, $lockedLot->branch_id);

            $qtyDec = $this->dec($qty, 3);
            $weightDec = $this->dec($weight, 3);

            if (bccomp($qtyDec, '0.000', 3) < 0 || bccomp($weightDec, '0.000', 3) < 0 || (bccomp($qtyDec, '0.000', 3) <= 0 && bccomp($weightDec, '0.000', 3) <= 0)) {
                throw ValidationException::withMessages(['qty' => __('m05.invalid_qty_or_weight')]);
            }

            $newBalQty = bcsub((string) $lockedLot->balance_qty, $qtyDec, 3);
            $newBalWeight = bcsub((string) $lockedLot->balance_weight, $weightDec, 3);

            $allowNegative = (bool) $this->getSetting('stock.allow_negative', false, $lockedLot->company_id, $lockedLot->branch_id);

            if (! $allowNegative && (bccomp($newBalQty, '0.000', 3) < 0 || bccomp($newBalWeight, '0.000', 3) < 0)) {
                throw ValidationException::withMessages([
                    'qty' => __('m05.negative_stock_blocked', [
                        'lot' => $lockedLot->lot_no,
                        'bal_qty' => number_format((float) $lockedLot->balance_qty, 3),
                        'bal_weight' => weight($lockedLot->balance_weight),
                    ]),
                ]);
            }

            $valueDec = $this->computeValue($lockedLot, $qtyDec, $weightDec);

            $entry = StockLedger::withoutGlobalScope('company')->create([
                'company_id' => $lockedLot->company_id,
                'branch_id' => $lockedLot->branch_id,
                'financial_year_id' => $fy->id,
                'date' => $this->parseDate($resolvedDate)->toDateString(),
                'store_id' => $storeId ?? $lockedLot->store_id,
                'lot_id' => $lockedLot->id,
                'item_id' => $lockedLot->item_id,
                'qty_in' => '0.000',
                'qty_out' => $qtyDec,
                'weight_in' => '0.000',
                'weight_out' => $weightDec,
                'value' => $valueDec,
                'movement_type' => $movementType,
                'ref_type' => $refType,
                'ref_id' => $refId,
                'remarks' => $remarks,
            ]);

            $updates = [
                'balance_qty' => $newBalQty,
                'balance_weight' => $newBalWeight,
            ];

            if ($countAsSold) {
                $updates['sold_qty'] = bcadd((string) $lockedLot->sold_qty, $qtyDec, 3);
                $updates['sold_weight'] = bcadd((string) $lockedLot->sold_weight, $weightDec, 3);
            }

            if ($countAsWastage) {
                $updates['wastage_qty'] = bcadd((string) $lockedLot->wastage_qty, $qtyDec, 3);
                $updates['wastage_weight'] = bcadd((string) $lockedLot->wastage_weight, $weightDec, 3);
            }

            if (bccomp($newBalQty, '0.000', 3) <= 0 && bccomp($newBalWeight, '0.000', 3) <= 0 && $lockedLot->status === LotStatus::OPEN) {
                $updates['status'] = LotStatus::CLOSED;
            }

            $lockedLot->update($updates);

            $this->logActivity($lockedLot, "Stock OUT {$qtyDec} / {$weightDec}kg for {$lockedLot->lot_no}", [
                'stock_ledger_id' => $entry->id,
                'qty_out' => $qtyDec,
                'weight_out' => $weightDec,
            ], 'stock_out');

            return $entry;
        });
    }

    /**
     * Transfer stock between stores or send unsold goods to another mandi.
     */
    public function transfer(
        Lot $lot,
        StockTransferType $type,
        float|int|string $qty,
        float|int|string $weight,
        ?int $toStoreId = null,
        ?string $destinationMandi = null,
        ?string $vehicleNo = null,
        CarbonInterface|string|null $date = null,
        ?string $remarks = null
    ): StockTransfer {
        return $this->transaction(function () use (
            $lot,
            $type,
            $qty,
            $weight,
            $toStoreId,
            $destinationMandi,
            $vehicleNo,
            $date,
            $remarks
        ): StockTransfer {
            $lockedLot = Lot::withoutGlobalScope('company')->lockForUpdate()->findOrFail($lot->id);
            $resolvedDate = $date ?? now()->toDateString();
            $fy = $this->assertPeriodOpen($resolvedDate, $lockedLot->company_id, $lockedLot->branch_id);

            $qtyDec = $this->dec($qty, 3);
            $weightDec = $this->dec($weight, 3);

            if (bccomp($qtyDec, '0.000', 3) < 0 || bccomp($weightDec, '0.000', 3) < 0 || (bccomp($qtyDec, '0.000', 3) <= 0 && bccomp($weightDec, '0.000', 3) <= 0)) {
                throw ValidationException::withMessages(['qty' => __('m05.invalid_qty_or_weight')]);
            }

            if ($type === StockTransferType::STORE_TO_STORE) {
                if (! $toStoreId) {
                    throw ValidationException::withMessages(['to_store_id' => __('m05.destination_store_required')]);
                }

                if ((int) $toStoreId === (int) $lockedLot->store_id) {
                    throw ValidationException::withMessages(['to_store_id' => __('m05.same_store_transfer_blocked')]);
                }

                $destStoreExists = \App\Models\Store::withoutGlobalScope('company')
                    ->where('company_id', $lockedLot->company_id)
                    ->where('id', $toStoreId)
                    ->exists();
                if (! $destStoreExists) {
                    throw ValidationException::withMessages(['to_store_id' => __('m05.destination_store_required')]);
                }
            }

            if ($type === StockTransferType::OTHER_MANDI && empty(trim((string) $destinationMandi))) {
                throw ValidationException::withMessages(['destination_mandi' => __('m05.destination_mandi_required')]);
            }

            $allowNegative = (bool) $this->getSetting('stock.allow_negative', false, $lockedLot->company_id, $lockedLot->branch_id);
            if (! $allowNegative && (bccomp((string) $lockedLot->balance_qty, $qtyDec, 3) < 0 || bccomp((string) $lockedLot->balance_weight, $weightDec, 3) < 0)) {
                throw ValidationException::withMessages([
                    'qty' => __('m05.negative_stock_blocked', [
                        'lot' => $lockedLot->lot_no,
                        'bal_qty' => number_format((float) $lockedLot->balance_qty, 3),
                        'bal_weight' => weight($lockedLot->balance_weight),
                    ]),
                ]);
            }

            $transferNo = NumberSeries::next(DocumentType::STOCK_TRANSFER, $lockedLot->company_id, $lockedLot->branch_id, $fy->id);

            $transfer = StockTransfer::withoutGlobalScope('company')->create([
                'company_id' => $lockedLot->company_id,
                'branch_id' => $lockedLot->branch_id,
                'financial_year_id' => $fy->id,
                'transfer_no' => $transferNo,
                'date' => $this->parseDate($resolvedDate)->toDateString(),
                'transfer_type' => $type,
                'from_store_id' => $lockedLot->store_id,
                'to_store_id' => $type === StockTransferType::STORE_TO_STORE ? $toStoreId : null,
                'destination_mandi' => $type === StockTransferType::OTHER_MANDI ? $destinationMandi : null,
                'vehicle_no' => $vehicleNo,
                'lot_id' => $lockedLot->id,
                'item_id' => $lockedLot->item_id,
                'qty' => $qtyDec,
                'weight' => $weightDec,
                'status' => StockTransferStatus::TRANSFERRED,
                'remarks' => $remarks,
            ]);

            if ($type === StockTransferType::STORE_TO_STORE) {
                $valueDec = $this->computeValue($lockedLot, $qtyDec, $weightDec);
                $dateStr = $this->parseDate($resolvedDate)->toDateString();

                StockLedger::withoutGlobalScope('company')->create([
                    'company_id' => $lockedLot->company_id,
                    'branch_id' => $lockedLot->branch_id,
                    'financial_year_id' => $fy->id,
                    'date' => $dateStr,
                    'store_id' => $lockedLot->store_id,
                    'lot_id' => $lockedLot->id,
                    'item_id' => $lockedLot->item_id,
                    'qty_in' => '0.000',
                    'qty_out' => $qtyDec,
                    'weight_in' => '0.000',
                    'weight_out' => $weightDec,
                    'value' => $valueDec,
                    'movement_type' => 'transfer_out',
                    'ref_type' => StockTransfer::class,
                    'ref_id' => $transfer->id,
                    'remarks' => "Transfer {$transferNo} out",
                ]);

                StockLedger::withoutGlobalScope('company')->create([
                    'company_id' => $lockedLot->company_id,
                    'branch_id' => $lockedLot->branch_id,
                    'financial_year_id' => $fy->id,
                    'date' => $dateStr,
                    'store_id' => $toStoreId,
                    'lot_id' => $lockedLot->id,
                    'item_id' => $lockedLot->item_id,
                    'qty_in' => $qtyDec,
                    'qty_out' => '0.000',
                    'weight_in' => $weightDec,
                    'weight_out' => '0.000',
                    'value' => $valueDec,
                    'movement_type' => 'transfer_in',
                    'ref_type' => StockTransfer::class,
                    'ref_id' => $transfer->id,
                    'remarks' => "Transfer {$transferNo} in",
                ]);

                $lockedLot->update(['store_id' => $toStoreId]);
            } else {
                $this->out(
                    lot: $lockedLot,
                    qty: $qtyDec,
                    weight: $weightDec,
                    storeId: $lockedLot->store_id,
                    date: $resolvedDate,
                    refType: StockTransfer::class,
                    refId: $transfer->id,
                    movementType: 'other_mandi_out',
                    remarks: "Sent to {$destinationMandi} ({$transferNo})",
                    countAsSold: false,
                    countAsWastage: false
                );

                $lockedLot->update(['status' => LotStatus::AT_OTHER_MANDI]);
            }

            return $transfer->fresh(['lot', 'fromStore', 'toStore', 'item']);
        });
    }

    /**
     * Record sale proceeds received from another mandi for a transferred lot.
     *
     * @param  array{date?: string, qty_sold: float|int|string, weight_sold: float|int|string, gross_amount: float|int|string, expenses?: float|int|string, remarks?: string|null}  $data
     */
    public function receiveOtherMandiProceeds(StockTransfer $transfer, array $data): StockTransfer
    {
        return $this->transaction(function () use ($transfer, $data): StockTransfer {
            $locked = StockTransfer::withoutGlobalScope('company')->lockForUpdate()->findOrFail($transfer->id);

            if ($locked->transfer_type !== StockTransferType::OTHER_MANDI) {
                throw ValidationException::withMessages(['transfer' => __('m05.not_other_mandi_transfer')]);
            }

            if ($locked->status === StockTransferStatus::PROCEEDS_RECEIVED) {
                throw ValidationException::withMessages(['transfer' => __('m05.proceeds_already_received')]);
            }

            $proceedsDate = $data['date'] ?? now()->toDateString();
            $this->assertPeriodOpen($proceedsDate, $locked->company_id, $locked->branch_id);

            $qtySold = $this->dec($data['qty_sold'] ?? $locked->qty, 3);
            $weightSold = $this->dec($data['weight_sold'] ?? $locked->weight, 3);
            $gross = $this->dec($data['gross_amount'] ?? 0, 2);
            $expenses = $this->dec($data['expenses'] ?? 0, 2);
            $net = bcsub($gross, $expenses, 2);

            $locked->update([
                'status' => StockTransferStatus::PROCEEDS_RECEIVED,
                'proceeds_date' => $this->parseDate($proceedsDate)->toDateString(),
                'proceeds_qty_sold' => $qtySold,
                'proceeds_weight_sold' => $weightSold,
                'proceeds_gross_amount' => $gross,
                'proceeds_expenses' => $expenses,
                'proceeds_net_amount' => $net,
                'remarks' => $data['remarks'] ?? $locked->remarks,
            ]);

            $lot = Lot::withoutGlobalScope('company')->lockForUpdate()->findOrFail($locked->lot_id);
            $lot->update([
                'sold_qty' => bcadd((string) $lot->sold_qty, $qtySold, 3),
                'sold_weight' => bcadd((string) $lot->sold_weight, $weightSold, 3),
                'status' => bccomp((string) $lot->balance_qty, '0.000', 3) <= 0 ? LotStatus::CLOSED : LotStatus::OPEN,
            ]);

            $this->logActivity($locked, "Received other-mandi proceeds for {$locked->transfer_no}", [
                'lot_no' => $lot->lot_no,
                'qty_sold' => $qtySold,
                'gross_amount' => $gross,
                'expenses' => $expenses,
                'net_amount' => $net,
            ], 'other_mandi_proceeds');

            return $locked->fresh(['lot', 'item']);
        });
    }

    /**
     * Record a stock adjustment (damage/rot, shortage, weight loss, sample/gift, physical variance).
     */
    public function adjust(
        Lot $lot,
        StockAdjustmentType $type,
        float|int|string $qty,
        float|int|string $weight,
        string $reason,
        CarbonInterface|string|null $date = null
    ): StockAdjustment {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => __('m05.reason_required')]);
        }

        return $this->transaction(function () use ($lot, $type, $qty, $weight, $reason, $date): StockAdjustment {
            $lockedLot = Lot::withoutGlobalScope('company')->lockForUpdate()->findOrFail($lot->id);
            $resolvedDate = $date ?? now()->toDateString();
            $fy = $this->assertPeriodOpen($resolvedDate, $lockedLot->company_id, $lockedLot->branch_id);

            $qtyDec = $this->dec($qty, 3);
            $weightDec = $this->dec($weight, 3);

            if (bccomp($qtyDec, '0.000', 3) < 0 || bccomp($weightDec, '0.000', 3) < 0 || (bccomp($qtyDec, '0.000', 3) <= 0 && bccomp($weightDec, '0.000', 3) <= 0)) {
                throw ValidationException::withMessages(['qty' => __('m05.invalid_qty_or_weight')]);
            }

            $valueDec = $this->computeValue($lockedLot, $qtyDec, $weightDec);

            $approvalLimit = $this->dec(
                (string) $this->getSetting('stock.adjustment_approval_limit', '5000.00', $lockedLot->company_id, $lockedLot->branch_id),
                2
            );
            $requiresApproval = bccomp($valueDec, $approvalLimit, 2) > 0;

            $adjNo = NumberSeries::next(DocumentType::STOCK_ADJUSTMENT, $lockedLot->company_id, $lockedLot->branch_id, $fy->id);

            $adjustment = StockAdjustment::withoutGlobalScope('company')->create([
                'company_id' => $lockedLot->company_id,
                'branch_id' => $lockedLot->branch_id,
                'financial_year_id' => $fy->id,
                'adjustment_no' => $adjNo,
                'date' => $this->parseDate($resolvedDate)->toDateString(),
                'lot_id' => $lockedLot->id,
                'store_id' => $lockedLot->store_id,
                'item_id' => $lockedLot->item_id,
                'adjustment_type' => $type,
                'qty' => $qtyDec,
                'weight' => $weightDec,
                'value' => $valueDec,
                'reason' => trim($reason),
                'requires_approval' => $requiresApproval,
                'approval_status' => $requiresApproval ? ApprovalStatus::PENDING : ApprovalStatus::APPROVED,
                'approved_by' => $requiresApproval ? null : auth()->id(),
                'approved_at' => $requiresApproval ? null : now(),
            ]);

            if (! $requiresApproval) {
                $this->postAdjustmentStock($adjustment, $lockedLot);
            }

            return $adjustment->fresh(['lot', 'item', 'store']);
        });
    }

    /**
     * Approve a pending high-value stock adjustment and post stock deduction.
     */
    public function approveAdjustment(StockAdjustment $adjustment): StockAdjustment
    {
        return $this->transaction(function () use ($adjustment): StockAdjustment {
            $locked = StockAdjustment::withoutGlobalScope('company')->lockForUpdate()->findOrFail($adjustment->id);
            if ($locked->approval_status !== ApprovalStatus::PENDING) {
                return $locked;
            }

            $lot = Lot::withoutGlobalScope('company')->lockForUpdate()->findOrFail($locked->lot_id);

            $locked->update([
                'approval_status' => ApprovalStatus::APPROVED,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            $this->postAdjustmentStock($locked, $lot);

            return $locked->fresh(['lot', 'item', 'store']);
        });
    }

    /**
     * Reverse a stock ledger entry and restore lot balances exactly.
     */
    public function reverse(StockLedger $entry, ?string $reason = null): StockLedger
    {
        return $this->transaction(function () use ($entry, $reason): StockLedger {
            $locked = StockLedger::withoutGlobalScope('company')->lockForUpdate()->findOrFail($entry->id);

            if ($locked->is_reversed) {
                throw ValidationException::withMessages(['stock_ledger' => __('m05.already_reversed')]);
            }

            $fy = $this->assertPeriodOpen($locked->date, $locked->company_id, $locked->branch_id);

            $reversal = StockLedger::withoutGlobalScope('company')->create([
                'company_id' => $locked->company_id,
                'branch_id' => $locked->branch_id,
                'financial_year_id' => $fy->id,
                'date' => $locked->date->toDateString(),
                'store_id' => $locked->store_id,
                'lot_id' => $locked->lot_id,
                'item_id' => $locked->item_id,
                'qty_in' => $locked->qty_out,
                'qty_out' => $locked->qty_in,
                'weight_in' => $locked->weight_out,
                'weight_out' => $locked->weight_in,
                'value' => $locked->value,
                'movement_type' => 'reversal',
                'ref_type' => $locked->ref_type,
                'ref_id' => $locked->ref_id,
                'reversed_of_id' => $locked->id,
                'remarks' => $reason ?: ('Reversal of #' . $locked->id),
            ]);

            $locked->update(['is_reversed' => true]);

            if ($locked->lot_id) {
                $lot = Lot::withoutGlobalScope('company')->lockForUpdate()->findOrFail($locked->lot_id);
                $netQtyDelta = bcsub((string) $reversal->qty_in, (string) $reversal->qty_out, 3);
                $netWeightDelta = bcsub((string) $reversal->weight_in, (string) $reversal->weight_out, 3);

                $newBalQty = bcadd((string) $lot->balance_qty, $netQtyDelta, 3);
                $newBalWeight = bcadd((string) $lot->balance_weight, $netWeightDelta, 3);

                $updates = [
                    'balance_qty' => $newBalQty,
                    'balance_weight' => $newBalWeight,
                ];

                if ($locked->movement_type === 'out') {
                    $updates['sold_qty'] = max('0.000', bcsub((string) $lot->sold_qty, (string) $locked->qty_out, 3));
                    $updates['sold_weight'] = max('0.000', bcsub((string) $lot->sold_weight, (string) $locked->weight_out, 3));
                }

                if ($locked->movement_type === 'adjustment') {
                    $updates['wastage_qty'] = max('0.000', bcsub((string) $lot->wastage_qty, (string) $locked->qty_out, 3));
                    $updates['wastage_weight'] = max('0.000', bcsub((string) $lot->wastage_weight, (string) $locked->weight_out, 3));
                }

                if ((bccomp($newBalQty, '0.000', 3) > 0 || bccomp($newBalWeight, '0.000', 3) > 0) && $lot->status === LotStatus::CLOSED) {
                    $updates['status'] = LotStatus::OPEN;
                }

                $lot->update($updates);
            }

            $this->logActivity($reversal, "Reversed stock ledger #{$locked->id}", [
                'original_id' => $locked->id,
                'reversal_id' => $reversal->id,
            ], 'stock_reverse');

            return $reversal;
        });
    }

    protected function postAdjustmentStock(StockAdjustment $adjustment, Lot $lot): void
    {
        $this->out(
            lot: $lot,
            qty: $adjustment->qty,
            weight: $adjustment->weight,
            storeId: $adjustment->store_id,
            date: $adjustment->date,
            refType: StockAdjustment::class,
            refId: $adjustment->id,
            movementType: 'adjustment',
            remarks: "{$adjustment->adjustment_no}: {$adjustment->reason}",
            countAsSold: false,
            countAsWastage: true
        );
    }

    /**
     * Commission lots are valued at zero (qty only); outright/own lots are valued at proportional cost.
     */
    public function computeValue(Lot $lot, string $qty, string $weight): string
    {
        if ($lot->purchase_mode === PurchaseMode::COMMISSION || bccomp((string) $lot->cost_amount, '0.00', 2) <= 0) {
            return '0.00';
        }

        $totalWeight = (string) $lot->in_weight;
        if (bccomp($totalWeight, '0.000', 3) > 0 && bccomp($weight, '0.000', 3) > 0) {
            $ratio = bcdiv($weight, $totalWeight, 6);

            return bcmul((string) $lot->cost_amount, $ratio, 2);
        }

        $totalQty = (string) $lot->in_qty;
        if (bccomp($totalQty, '0.000', 3) > 0 && bccomp($qty, '0.000', 3) > 0) {
            $ratio = bcdiv($qty, $totalQty, 6);

            return bcmul((string) $lot->cost_amount, $ratio, 2);
        }

        return '0.00';
    }

    protected function dec(float|int|string $value, int $scale): string
    {
        return number_format((float) $value, $scale, '.', '');
    }
}
