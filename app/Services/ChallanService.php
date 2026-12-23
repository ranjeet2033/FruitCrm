<?php

namespace App\Services;

use App\Enums\ChallanStatus;
use App\Enums\DocumentType;
use App\Enums\FreightPaidBy;
use App\Enums\LotStatus;
use App\Enums\PurchaseMode;
use App\Models\Challan;
use App\Models\ChallanCrateEntry;
use App\Models\ChallanLine;
use App\Models\ChallanPhoto;
use App\Models\Lot;
use App\Support\NumberSeries;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ChallanService extends BaseService
{
    /**
     * Compute tare_weight, net_weight, and amount using exact bcmath decimal arithmetic.
     *
     * @return array{qty_units: string, gross_weight: string, tare_per_unit: string, tare_weight: string, net_weight: string, rate: string, amount: string}
     */
    public function calculateLineWeights(
        float|int|string $qtyUnits,
        float|int|string $grossWeight,
        float|int|string $tarePerUnit = 0,
        float|int|string|null $manualTareWeight = null,
        float|int|string $rate = 0
    ): array {
        $qty = $this->formatDecimal($qtyUnits, 3);
        $gross = $this->formatDecimal($grossWeight, 3);
        $tareUnit = $this->formatDecimal($tarePerUnit, 3);
        $rateDec = $this->formatDecimal($rate, 2);

        $computedTare = bcmul($qty, $tareUnit, 3);
        $tareWeight = $manualTareWeight !== null && $manualTareWeight !== ''
            ? $this->formatDecimal($manualTareWeight, 3)
            : $computedTare;

        if (bccomp($tareWeight, '0.000', 3) < 0) {
            $tareWeight = '0.000';
        }

        $netWeight = bcsub($gross, $tareWeight, 3);
        if (bccomp($netWeight, '0.000', 3) < 0) {
            $netWeight = '0.000';
        }

        $basis = bccomp($netWeight, '0.000', 3) > 0 ? $netWeight : $qty;
        $amount = bcmul($basis, $rateDec, 2);

        return [
            'qty_units' => $qty,
            'gross_weight' => $gross,
            'tare_per_unit' => $tareUnit,
            'tare_weight' => $tareWeight,
            'net_weight' => $netWeight,
            'rate' => $rateDec,
            'amount' => $amount,
        ];
    }

    /**
     * Save or update an inward challan. When $confirm is true, generates/updates Lots,
     * calls StockService & CrateService stubs, and posts accounting vouchers.
     *
     * @param  array<string, mixed>  $header
     * @param  list<array<string, mixed>>  $lines
     * @param  list<array<string, mixed>>  $crateEntries
     * @param  list<array{file_path: string, caption?: string|null}>  $photos
     */
    public function saveChallan(
        array $header,
        array $lines,
        array $crateEntries = [],
        array $photos = [],
        bool $confirm = true,
        ?Challan $existing = null
    ): Challan {
        $companyId = (int) ($header['company_id'] ?? $existing?->company_id ?? TenantContext::companyId());
        $branchId = isset($header['branch_id']) ? (int) $header['branch_id'] : ($existing?->branch_id ?? TenantContext::branchId());

        if ($companyId <= 0) {
            throw ValidationException::withMessages([
                'company_id' => __('m03.company_required'),
            ]);
        }

        $validLines = array_values(array_filter(
            $lines,
            fn (array $line): bool => ! empty($line['supplier_id']) && ! empty($line['item_id'])
        ));

        if ($validLines === []) {
            throw ValidationException::withMessages([
                'lines' => __('m04.at_least_one_line'),
            ]);
        }

        if ((float) ($header['freight_amount'] ?? 0) < 0 || (float) ($header['freight_paid_cash'] ?? 0) < 0) {
            throw ValidationException::withMessages([
                'freight_amount' => __('m04.negative_values_not_allowed'),
            ]);
        }

        foreach ($validLines as $idx => $line) {
            $lineNo = $idx + 1;
            $qty = (float) ($line['qty_units'] ?? 0);
            $gross = (float) ($line['gross_weight'] ?? 0);
            $tarePerUnit = (float) ($line['tare_per_unit'] ?? 0);
            $manualTare = ($line['tare_weight'] ?? null) !== null && $line['tare_weight'] !== ''
                ? (float) $line['tare_weight']
                : null;
            $rate = (float) ($line['rate'] ?? 0);
            $advance = (float) ($line['advance_given'] ?? 0);

            if ($qty < 0 || $gross < 0 || $tarePerUnit < 0 || ($manualTare !== null && $manualTare < 0) || $rate < 0 || $advance < 0) {
                throw ValidationException::withMessages([
                    "lines.{$idx}" => __('m04.negative_values_not_allowed'),
                ]);
            }

            if ($qty <= 0 && $gross <= 0) {
                throw ValidationException::withMessages([
                    "lines.{$idx}" => __('m04.zero_line_not_allowed', ['line' => $lineNo]),
                ]);
            }

            $effectiveTare = $manualTare !== null ? $manualTare : ($qty * $tarePerUnit);
            if ($gross > 0 && $effectiveTare > $gross) {
                throw ValidationException::withMessages([
                    "lines.{$idx}.tare_weight" => __('m04.tare_exceeds_gross', ['line' => $lineNo]),
                ]);
            }
        }

        foreach ($crateEntries as $cIdx => $entry) {
            if (! empty($entry['crate_type_id']) && (float) ($entry['qty_received'] ?? 0) < 0) {
                throw ValidationException::withMessages([
                    "crateEntries.{$cIdx}.qty_received" => __('m04.negative_values_not_allowed'),
                ]);
            }
        }

        return $this->transaction(function () use (
            $header,
            $validLines,
            $crateEntries,
            $photos,
            $confirm,
            $existing,
            $companyId,
            $branchId
        ): Challan {
            $date = $header['date'] ?? now()->toDateString();
            $financialYear = $this->assertPeriodOpen($date, $companyId, $branchId);
            $challanDate = $this->parseDate($date)->toDateString();

            if ($existing) {
                $existing = Challan::withoutGlobalScope('company')
                    ->with(['lots', 'lines'])
                    ->lockForUpdate()
                    ->findOrFail($existing->id);

                $this->assertPeriodOpen($existing->date, $companyId, $branchId);
                $this->assertEditable($existing);

                app(PostingService::class)->cancelSourceVouchers(
                    $existing,
                    'Challan ' . $existing->challan_no . ' updated'
                );

                app(CrateService::class)->reverseChallanCrates($existing);

                foreach ($existing->lots as $oldLot) {
                    app(StockService::class)->reverseLotIn($oldLot);
                    $oldLot->delete();
                }

                $existing->lines()->delete();
                $existing->crateEntries()->delete();
            }

            $challanNo = $existing?->challan_no
                ?? (! empty($header['challan_no'])
                    ? (string) $header['challan_no']
                    : NumberSeries::next(DocumentType::CHALLAN, $companyId, $branchId, $financialYear->id));

            if (! $existing && Challan::withoutGlobalScope('company')
                ->where('company_id', $companyId)
                ->where('challan_no', $challanNo)
                ->exists()) {
                throw ValidationException::withMessages([
                    'challan_no' => __('m04.duplicate_challan_no', ['no' => $challanNo]),
                ]);
            }

            $totalCrates = '0.000';
            $totalNetWeight = '0.000';
            $computedLines = [];

            foreach ($validLines as $idx => $line) {
                $calc = $this->calculateLineWeights(
                    $line['qty_units'] ?? 0,
                    $line['gross_weight'] ?? 0,
                    $line['tare_per_unit'] ?? 0,
                    $line['tare_weight'] ?? null,
                    $line['rate'] ?? 0
                );

                $totalCrates = bcadd($totalCrates, $calc['qty_units'], 3);
                $totalNetWeight = bcadd($totalNetWeight, $calc['net_weight'], 3);

                $modeValue = ($line['purchase_mode'] ?? null) instanceof PurchaseMode
                    ? $line['purchase_mode']
                    : PurchaseMode::tryFrom((string) ($line['purchase_mode'] ?? 'commission')) ?? PurchaseMode::COMMISSION;

                $computedLines[] = [
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'line_no' => $idx + 1,
                    'supplier_id' => (int) $line['supplier_id'],
                    'item_id' => (int) $line['item_id'],
                    'grade_id' => ! empty($line['grade_id']) ? (int) $line['grade_id'] : null,
                    'packing_id' => ! empty($line['packing_id']) ? (int) $line['packing_id'] : null,
                    'store_id' => ! empty($line['store_id']) ? (int) $line['store_id'] : null,
                    'purchase_mode' => $modeValue,
                    'qty_units' => $calc['qty_units'],
                    'gross_weight' => $calc['gross_weight'],
                    'tare_per_unit' => $calc['tare_per_unit'],
                    'tare_weight' => $calc['tare_weight'],
                    'net_weight' => $calc['net_weight'],
                    'rate' => $calc['rate'],
                    'amount' => $calc['amount'],
                    'advance_given' => $this->formatDecimal($line['advance_given'] ?? 0, 2),
                    'remarks' => $line['remarks'] ?? null,
                ];
            }

            $paidBy = ($header['freight_paid_by'] ?? null) instanceof FreightPaidBy
                ? $header['freight_paid_by']
                : FreightPaidBy::tryFrom((string) ($header['freight_paid_by'] ?? 'to_pay')) ?? FreightPaidBy::TO_PAY;

            $status = $confirm ? ChallanStatus::CONFIRMED : ChallanStatus::DRAFT;

            $payload = [
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'financial_year_id' => $financialYear->id,
                'challan_no' => $challanNo,
                'date' => $challanDate,
                'time' => $header['time'] ?? now()->format('H:i:s'),
                'vehicle_id' => ! empty($header['vehicle_id']) ? (int) $header['vehicle_id'] : null,
                'driver_name' => $header['driver_name'] ?? null,
                'driver_mobile' => $header['driver_mobile'] ?? null,
                'source_place' => $header['source_place'] ?? null,
                'transporter_id' => ! empty($header['transporter_id']) ? (int) $header['transporter_id'] : null,
                'freight_amount' => $this->formatDecimal($header['freight_amount'] ?? 0, 2),
                'freight_paid_by' => $paidBy,
                'freight_paid_cash' => $this->formatDecimal($header['freight_paid_cash'] ?? 0, 2),
                'total_crates' => $totalCrates,
                'total_net_weight' => $totalNetWeight,
                'status' => $status,
                'remarks' => $header['remarks'] ?? null,
                'confirmed_at' => $confirm ? ($existing?->confirmed_at ?? now()) : null,
            ];

            if ($existing) {
                $existing->update($payload);
                $challan = $existing;
            } else {
                $challan = Challan::withoutGlobalScope('company')->create($payload);
            }

            $createdLines = [];
            foreach ($computedLines as $lineData) {
                $lineData['challan_id'] = $challan->id;
                $createdLines[] = ChallanLine::withoutGlobalScope('company')->create($lineData);
            }

            $savedCrateEntries = [];
            foreach ($crateEntries as $entry) {
                if (empty($entry['crate_type_id']) || (float) ($entry['qty_received'] ?? 0) <= 0) {
                    continue;
                }
                $savedCrateEntries[] = ChallanCrateEntry::withoutGlobalScope('company')->create([
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'challan_id' => $challan->id,
                    'crate_type_id' => (int) $entry['crate_type_id'],
                    'supplier_id' => ! empty($entry['supplier_id']) ? (int) $entry['supplier_id'] : null,
                    'qty_received' => $this->formatDecimal($entry['qty_received'], 3),
                    'remarks' => $entry['remarks'] ?? null,
                ]);
            }

            foreach ($photos as $photo) {
                if (empty($photo['file_path'])) {
                    continue;
                }
                ChallanPhoto::withoutGlobalScope('company')->create([
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'challan_id' => $challan->id,
                    'file_path' => (string) $photo['file_path'],
                    'caption' => $photo['caption'] ?? null,
                ]);
            }

            if ($confirm) {
                $postingService = app(PostingService::class);
                $stockService = app(StockService::class);
                $crateService = app(CrateService::class);

                foreach ($createdLines as $line) {
                    $lotNo = NumberSeries::next(DocumentType::LOT, $companyId, $branchId, $financialYear->id);

                    $lot = Lot::withoutGlobalScope('company')->create([
                        'company_id' => $companyId,
                        'branch_id' => $branchId,
                        'financial_year_id' => $financialYear->id,
                        'lot_no' => $lotNo,
                        'challan_id' => $challan->id,
                        'challan_line_id' => $line->id,
                        'supplier_id' => $line->supplier_id,
                        'item_id' => $line->item_id,
                        'grade_id' => $line->grade_id,
                        'store_id' => $line->store_id,
                        'in_qty' => $line->qty_units,
                        'in_weight' => $line->net_weight,
                        'sold_qty' => '0.000',
                        'sold_weight' => '0.000',
                        'wastage_qty' => '0.000',
                        'wastage_weight' => '0.000',
                        'balance_qty' => '0.000',
                        'balance_weight' => '0.000',
                        'purchase_mode' => $line->purchase_mode,
                        'cost_rate' => $line->purchase_mode === PurchaseMode::OUTRIGHT ? $line->rate : '0.00',
                        'cost_amount' => $line->purchase_mode === PurchaseMode::OUTRIGHT ? $line->amount : '0.00',
                        'status' => LotStatus::OPEN,
                        'lot_date' => $challanDate,
                    ]);

                    $stockService->postLotIn($lot);
                    $postingService->postChallanPurchase($challan, $line);
                    $postingService->postSupplierAdvance($challan, $line);
                }

                $crateService->receiveFromSupplier($challan, $savedCrateEntries);
                $postingService->postChallanFreightCash($challan);
            }

            $this->logActivity($challan, ($existing ? 'Updated' : 'Created') . ' challan ' . $challan->challan_no, [
                'challan_no' => $challan->challan_no,
                'status' => $challan->status->value,
                'total_crates' => $totalCrates,
                'total_net_weight' => $totalNetWeight,
            ], $existing ? 'updated' : 'created');

            return $challan->fresh([
                'vehicle',
                'transporter',
                'lines.supplier',
                'lines.item',
                'lines.grade',
                'lines.packing',
                'lines.lot',
                'crateEntries.crateType',
                'photos',
                'lots',
            ]);
        });
    }

    /**
     * Cancel an inward challan if none of its lots have sales. Reverses linked vouchers, stock & crates.
     */
    public function cancelChallan(Challan $challan, ?string $reason = null): Challan
    {
        return $this->transaction(function () use ($challan, $reason): Challan {
            $locked = Challan::withoutGlobalScope('company')
                ->with(['lots', 'lines'])
                ->lockForUpdate()
                ->findOrFail($challan->id);

            $this->assertPeriodOpen($locked->date, $locked->company_id, $locked->branch_id);
            $this->assertEditable($locked);

            app(PostingService::class)->cancelSourceVouchers(
                $locked,
                $reason ?: ('Challan ' . $locked->challan_no . ' cancelled')
            );

            app(CrateService::class)->reverseChallanCrates($locked);

            foreach ($locked->lots as $lot) {
                app(StockService::class)->reverseLotIn($lot);
                $lot->update([
                    'balance_qty' => '0.000',
                    'balance_weight' => '0.000',
                    'status' => LotStatus::CLOSED,
                ]);
            }

            $locked->update([
                'status' => ChallanStatus::CANCELLED,
            ]);

            $this->logActivity($locked, 'Cancelled challan ' . $locked->challan_no, [
                'challan_no' => $locked->challan_no,
                'reason' => $reason,
            ], 'cancelled');

            return $locked->fresh();
        });
    }

    /**
     * Delete a challan if none of its lots have sales. Reverses linked vouchers, stock & crates.
     */
    public function deleteChallan(Challan $challan): void
    {
        $this->transaction(function () use ($challan): void {
            $locked = Challan::withoutGlobalScope('company')
                ->with(['lots', 'lines'])
                ->lockForUpdate()
                ->findOrFail($challan->id);

            $this->assertPeriodOpen($locked->date, $locked->company_id, $locked->branch_id);
            $this->assertEditable($locked);

            app(PostingService::class)->cancelSourceVouchers(
                $locked,
                'Challan ' . $locked->challan_no . ' deleted'
            );

            app(CrateService::class)->reverseChallanCrates($locked);

            foreach ($locked->lots as $lot) {
                app(StockService::class)->reverseLotIn($lot);
                $lot->delete();
            }

            $locked->lines()->delete();
            $locked->crateEntries()->delete();
            $locked->photos()->delete();
            $locked->delete();

            $this->logActivity($locked, 'Deleted challan ' . $locked->challan_no, [
                'challan_no' => $locked->challan_no,
            ], 'deleted');
        });
    }

    /**
     * Check whether any lot belonging to this challan has recorded sales.
     *
     * @return list<string>
     */
    public function getBlockingSalesInfo(Challan $challan): array
    {
        $lots = Lot::withoutGlobalScope('company')
            ->where('challan_id', $challan->id)
            ->get();

        $blockers = [];
        $lotIds = [];

        foreach ($lots as $lot) {
            if ((float) $lot->sold_qty > 0 || (float) $lot->sold_weight > 0) {
                $lotIds[] = $lot->id;
                $blockers[] = $lot->lot_no . ' (' . __('m04.sold') . ': ' . weight($lot->sold_weight) . ' kg / ' . number_format((float) $lot->sold_qty, 0) . ')';
            }
        }

        if ($lotIds !== [] && Schema::hasTable('sale_lines') && Schema::hasTable('sales')) {
            $saleNos = DB::table('sale_lines')
                ->join('sales', 'sales.id', '=', 'sale_lines.sale_id')
                ->whereIn('sale_lines.lot_id', $lotIds)
                ->whereNull('sale_lines.deleted_at')
                ->whereNull('sales.deleted_at')
                ->distinct()
                ->pluck('sales.bill_no')
                ->filter()
                ->all();

            if ($saleNos !== []) {
                $blockers[] = __('m04.blocking_bills') . ': ' . implode(', ', $saleNos);
            }
        }

        return $blockers;
    }

    public function assertEditable(Challan $challan): void
    {
        if ($challan->status === ChallanStatus::CANCELLED) {
            throw ValidationException::withMessages([
                'challan' => __('m04.cannot_edit_cancelled', ['no' => $challan->challan_no]),
            ]);
        }

        $blockers = $this->getBlockingSalesInfo($challan);
        if ($blockers !== []) {
            throw ValidationException::withMessages([
                'challan' => __('m04.cannot_modify_sold_challan', [
                    'details' => implode('; ', $blockers),
                ]),
            ]);
        }
    }

    protected function formatDecimal(float|int|string|null $value, int $scale): string
    {
        $num = is_numeric($value) ? (float) $value : 0.0;

        return number_format($num, $scale, '.', '');
    }
}
