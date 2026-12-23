<?php

namespace App\Services;

use App\Enums\ChargeAppliesTo;
use App\Enums\ChargeBasis;
use App\Enums\DocumentType;
use App\Enums\PattiBasis;
use App\Enums\PattiStatus;
use App\Enums\PaymentMode;
use App\Enums\SaleStatus;
use App\Models\Challan;
use App\Models\ChargeMaster;
use App\Models\Party;
use App\Models\Patti;
use App\Models\PattiCharge;
use App\Models\PattiLine;
use App\Models\PattiPayment;
use App\Models\SaleLine;
use App\Models\SaleLineSupplierView;
use App\Support\NumberSeries;
use App\Support\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class PattiService extends BaseService
{
    /**
     * Generate a draft Supplier Patti from sale_line_supplier_views.
     *
     * @param  array<string, mixed>  $params
     */
    public function generateDraft(array $params): Patti
    {
        $companyId = (int) ($params['company_id'] ?? TenantContext::companyId());
        $branchId = isset($params['branch_id']) ? (int) $params['branch_id'] : TenantContext::branchId();
        $supplierId = (int) ($params['supplier_id'] ?? 0);

        if ($companyId <= 0 || $supplierId <= 0) {
            throw ValidationException::withMessages(['supplier_id' => __('m07_m08.supplier_required')]);
        }

        if ((float) ($params['advance_adjusted'] ?? 0) < 0 || (float) ($params['other_deductions'] ?? 0) < 0) {
            throw ValidationException::withMessages(['advance_adjusted' => __('m07_m08.negative_deductions_blocked')]);
        }

        return $this->transaction(function () use ($params, $companyId, $branchId, $supplierId): Patti {
            $pattiDate = $params['patti_date'] ?? now()->toDateString();
            $fy = $this->assertPeriodOpen($pattiDate, $companyId, $branchId);
            $basis = ($params['basis'] ?? null) instanceof PattiBasis
                ? $params['basis']
                : PattiBasis::tryFrom((string) ($params['basis'] ?? 'lot')) ?? PattiBasis::LOT;

            $supplier = Party::withoutGlobalScope('company')->findOrFail($supplierId);

            $saleLinesQuery = SaleLine::withoutGlobalScope('company')
                ->with(['sale', 'lot', 'item'])
                ->where('company_id', $companyId)
                ->where('supplier_id', $supplierId)
                ->where('is_return', false)
                ->whereNotIn('id', function ($sub) use ($companyId): void {
                    $sub->select('patti_lines.sale_line_id')
                        ->from('patti_lines')
                        ->join('pattis', 'pattis.id', '=', 'patti_lines.patti_id')
                        ->where('pattis.company_id', $companyId)
                        ->whereNull('patti_lines.deleted_at')
                        ->whereNull('pattis.deleted_at')
                        ->where('pattis.status', '!=', PattiStatus::CANCELLED->value);
                })
                ->whereHas('sale', function ($q) use ($params): void {
                    $q->where('status', SaleStatus::ACTIVE->value)
                        ->when(! empty($params['from_date']), fn ($sq) => $sq->whereDate('date', '>=', $params['from_date']))
                        ->when(! empty($params['to_date']), fn ($sq) => $sq->whereDate('date', '<=', $params['to_date']));
                });

            if (! empty($params['lot_ids'])) {
                $saleLinesQuery->whereIn('lot_id', (array) $params['lot_ids']);
            }

            if (! empty($params['challan_id'])) {
                $saleLinesQuery->whereHas('lot', fn ($lq) => $lq->where('challan_id', (int) $params['challan_id']));
            }

            if (! empty($params['vehicle_id'])) {
                $saleLinesQuery->whereHas('lot.challan', fn ($cq) => $cq->where('vehicle_id', (int) $params['vehicle_id']));
            }

            $saleLines = $saleLinesQuery->get();
            if ($saleLines->isEmpty()) {
                throw ValidationException::withMessages(['lines' => __('m07_m08.no_sale_lines_for_patti')]);
            }

            $pattiNo = ! empty($params['patti_no'])
                ? (string) $params['patti_no']
                : NumberSeries::next(DocumentType::PATTI, $companyId, $branchId, $fy->id);

            if (Patti::withoutGlobalScope('company')->where('company_id', $companyId)->where('patti_no', $pattiNo)->exists()) {
                throw ValidationException::withMessages(['patti_no' => __('m07_m08.duplicate_patti_no', ['no' => $pattiNo])]);
            }

            $patti = Patti::withoutGlobalScope('company')->create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'financial_year_id' => $fy->id,
                'patti_no' => $pattiNo,
                'patti_date' => $this->parseDate($pattiDate)->toDateString(),
                'supplier_id' => $supplierId,
                'from_date' => $params['from_date'] ?? null,
                'to_date' => $params['to_date'] ?? null,
                'basis' => $basis,
                'advance_adjusted' => number_format((float) ($params['advance_adjusted'] ?? 0), 2, '.', ''),
                'other_deductions' => number_format((float) ($params['other_deductions'] ?? 0), 2, '.', ''),
                'status' => PattiStatus::DRAFT,
                'version' => 1,
                'remarks' => $params['remarks'] ?? null,
            ]);

            $adjService = app(AdjustmentService::class);
            $totalQty = '0.000';
            $totalWeight = '0.000';
            $grossSupplier = '0.00';
            $grossActual = '0.00';
            $firstItem = null;

            foreach ($saleLines as $sLine) {
                $view = SaleLineSupplierView::withoutGlobalScope('company')
                    ->where('sale_line_id', $sLine->id)
                    ->first()
                    ?? $adjService->applyForSaleLine($sLine);

                $firstItem ??= $sLine->item;
                $totalQty = bcadd($totalQty, (string) $sLine->qty, 3);
                $totalWeight = bcadd($totalWeight, (string) $view->supplier_weight, 3);
                $grossSupplier = bcadd($grossSupplier, (string) $view->supplier_amount, 2);
                $grossActual = bcadd($grossActual, (string) $view->actual_amount, 2);

                PattiLine::withoutGlobalScope('company')->create([
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'patti_id' => $patti->id,
                    'lot_id' => $sLine->lot_id,
                    'sale_line_id' => $sLine->id,
                    'item_id' => $sLine->item_id,
                    'qty' => $sLine->qty,
                    'weight' => $view->supplier_weight,
                    'rate' => $view->supplier_rate,
                    'amount' => $view->supplier_amount,
                    'actual_amount' => $view->actual_amount,
                    'description' => $sLine->item?->localizedName(),
                ]);
            }

            // Apply supplier charges from custom_charges or ChargeMaster defaults
            if (! empty($params['charges'])) {
                foreach ($params['charges'] as $ch) {
                    $cBasis = (string) ($ch['basis'] ?? ChargeBasis::FIXED->value);
                    $cRate = number_format((float) ($ch['rate'] ?? 0), 2, '.', '');
                    $cQty = $ch['qty'] ?? match ($cBasis) {
                        ChargeBasis::PER_CRATE->value => $totalQty,
                        ChargeBasis::PER_KG->value => $totalWeight,
                        default => '1.000',
                    };
                    $cAmt = isset($ch['amount'])
                        ? number_format((float) $ch['amount'], 2, '.', '')
                        : $this->computeChargeAmount($cBasis, $cRate, (string) $cQty, $grossSupplier);

                    PattiCharge::withoutGlobalScope('company')->create([
                        'company_id' => $companyId,
                        'branch_id' => $branchId,
                        'patti_id' => $patti->id,
                        'charge_id' => $ch['charge_id'] ?? null,
                        'name' => (string) ($ch['name'] ?? 'Charge'),
                        'basis' => $cBasis,
                        'qty' => number_format((float) $cQty, 3, '.', ''),
                        'rate' => $cRate,
                        'amount' => $cAmt,
                        'is_commission' => ! empty($ch['is_commission']),
                    ]);
                }
            } else {
                $masters = ChargeMaster::withoutGlobalScope('company')
                    ->where('company_id', $companyId)
                    ->where('is_active', true)
                    ->whereIn('applies_to', [ChargeAppliesTo::SUPPLIER->value, ChargeAppliesTo::BOTH->value])
                    ->where('default_on', true)
                    ->get();

                foreach ($masters as $cm) {
                    $isComm = str_contains(strtolower($cm->name), 'commission');
                    $rate = $cm->value;
                    if ($isComm) {
                        if ((float) ($supplier->default_commission_percent ?? 0) > 0) {
                            $rate = $supplier->default_commission_percent;
                        } elseif ($firstItem && (float) ($firstItem->default_commission_percent ?? 0) > 0) {
                            $rate = $firstItem->default_commission_percent;
                        }
                    }

                    $cBasis = $cm->basis->value;
                    $cQty = match ($cBasis) {
                        ChargeBasis::PER_CRATE->value => $totalQty,
                        ChargeBasis::PER_KG->value => $totalWeight,
                        default => '1.000',
                    };
                    $cAmt = $this->computeChargeAmount($cBasis, (string) $rate, (string) $cQty, $grossSupplier);

                    PattiCharge::withoutGlobalScope('company')->create([
                        'company_id' => $companyId,
                        'branch_id' => $branchId,
                        'patti_id' => $patti->id,
                        'charge_id' => $cm->id,
                        'name' => $cm->name,
                        'basis' => $cBasis,
                        'qty' => number_format((float) $cQty, 3, '.', ''),
                        'rate' => number_format((float) $rate, 2, '.', ''),
                        'amount' => $cAmt,
                        'is_commission' => $isComm,
                    ]);
                }
            }

            return $this->recalculateTotals($patti);
        });
    }

    public function computeChargeAmount(string $basis, string $rate, string $qty, string $grossAmount): string
    {
        return match ($basis) {
            ChargeBasis::PERCENT_OF_AMOUNT->value => bcmul($grossAmount, bcdiv($rate, '100', 6), 2),
            ChargeBasis::PER_CRATE->value, ChargeBasis::PER_KG->value => bcmul($qty, $rate, 2),
            default => number_format((float) $rate, 2, '.', ''),
        };
    }

    public function recalculateTotals(Patti $patti): Patti
    {
        $patti->load(['lines', 'charges']);

        $gross = '0.00';
        $actualGross = '0.00';
        foreach ($patti->lines as $l) {
            $gross = bcadd($gross, (string) $l->amount, 2);
            $actualGross = bcadd($actualGross, (string) $l->actual_amount, 2);
        }

        $totalComm = '0.00';
        $totalCharges = '0.00';
        foreach ($patti->charges as $c) {
            if ($c->is_commission) {
                $totalComm = bcadd($totalComm, (string) $c->amount, 2);
            } else {
                $totalCharges = bcadd($totalCharges, (string) $c->amount, 2);
            }
        }

        $net = bcsub($gross, $totalComm, 2);
        $net = bcsub($net, $totalCharges, 2);
        $net = bcsub($net, (string) $patti->advance_adjusted, 2);
        $net = bcsub($net, (string) $patti->other_deductions, 2);

        $patti->update([
            'actual_gross_amount' => $actualGross,
            'gross_amount' => $gross,
            'adjustment_margin' => bcsub($actualGross, $gross, 2),
            'total_commission' => $totalComm,
            'total_charges' => $totalCharges,
            'net_payable' => $net,
        ]);

        return $patti->fresh(['supplier', 'lines.item', 'lines.lot', 'charges.charge', 'payments']);
    }

    public function approve(Patti $patti): Patti
    {
        $patti->update([
            'status' => PattiStatus::APPROVED,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return $patti->fresh();
    }

    public function finalise(Patti $patti): Patti
    {
        return $this->transaction(function () use ($patti): Patti {
            $locked = Patti::withoutGlobalScope('company')->lockForUpdate()->findOrFail($patti->id);
            $this->assertPeriodOpen($locked->patti_date, $locked->company_id, $locked->branch_id);

            $locked->update([
                'status' => PattiStatus::FINAL,
                'finalised_at' => now(),
                'needs_revision' => false,
            ]);

            app(SupplierFinanceService::class)->autoAdjustAdvancesInPatti($locked);
            app(PostingService::class)->postPatti($locked);

            return $locked->fresh(['supplier', 'lines', 'charges', 'payments']);
        });
    }

    public function revise(Patti $patti): Patti
    {
        return $this->transaction(function () use ($patti): Patti {
            $locked = Patti::withoutGlobalScope('company')->with(['lines', 'charges'])->lockForUpdate()->findOrFail($patti->id);

            if (in_array($locked->status, [PattiStatus::FINAL, PattiStatus::PAID], true)) {
                app(PostingService::class)->cancelSourceVouchers($locked, "Patti {$locked->patti_no} v{$locked->version} revised");
            }

            $locked->update(['status' => PattiStatus::CANCELLED]);

            $newPatti = Patti::withoutGlobalScope('company')->create([
                'company_id' => $locked->company_id,
                'branch_id' => $locked->branch_id,
                'financial_year_id' => $locked->financial_year_id,
                'patti_no' => $locked->patti_no,
                'patti_date' => $locked->patti_date,
                'supplier_id' => $locked->supplier_id,
                'from_date' => $locked->from_date,
                'to_date' => $locked->to_date,
                'basis' => $locked->basis,
                'advance_adjusted' => $locked->advance_adjusted,
                'other_deductions' => $locked->other_deductions,
                'status' => PattiStatus::DRAFT,
                'version' => $locked->version + 1,
                'parent_patti_id' => $locked->id,
                'needs_revision' => false,
                'remarks' => $locked->remarks,
            ]);

            foreach ($locked->lines as $l) {
                PattiLine::withoutGlobalScope('company')->create([
                    'company_id' => $locked->company_id,
                    'branch_id' => $locked->branch_id,
                    'patti_id' => $newPatti->id,
                    'lot_id' => $l->lot_id,
                    'sale_line_id' => $l->sale_line_id,
                    'item_id' => $l->item_id,
                    'qty' => $l->qty,
                    'weight' => $l->weight,
                    'rate' => $l->rate,
                    'amount' => $l->amount,
                    'actual_amount' => $l->actual_amount,
                    'description' => $l->description,
                ]);
            }

            foreach ($locked->charges as $c) {
                PattiCharge::withoutGlobalScope('company')->create([
                    'company_id' => $locked->company_id,
                    'branch_id' => $locked->branch_id,
                    'patti_id' => $newPatti->id,
                    'charge_id' => $c->charge_id,
                    'name' => $c->name,
                    'basis' => $c->basis,
                    'qty' => $c->qty,
                    'rate' => $c->rate,
                    'amount' => $c->amount,
                    'is_commission' => $c->is_commission,
                ]);
            }

            return $this->recalculateTotals($newPatti);
        });
    }

    public function cancel(Patti $patti, string $reason = 'Cancelled'): Patti
    {
        return $this->transaction(function () use ($patti, $reason): Patti {
            $locked = Patti::withoutGlobalScope('company')->with('payments')->lockForUpdate()->findOrFail($patti->id);

            if ($locked->status === PattiStatus::CANCELLED) {
                throw ValidationException::withMessages(['patti' => __('m07_m08.already_cancelled')]);
            }

            $this->assertPeriodOpen($locked->patti_date, $locked->company_id, $locked->branch_id);

            if (in_array($locked->status, [PattiStatus::FINAL, PattiStatus::PAID], true)) {
                app(PostingService::class)->cancelSourceVouchers($locked, $reason);
            }

            foreach ($locked->payments as $pmt) {
                if ($pmt->voucher_id) {
                    $voucher = \App\Models\Voucher::withoutGlobalScope('company')->find($pmt->voucher_id);
                    if ($voucher && $voucher->status === \App\Enums\VoucherStatus::POSTED) {
                        app(PostingService::class)->cancelVoucher($voucher, $reason);
                    }
                }
            }

            $locked->update([
                'status' => PattiStatus::CANCELLED,
                'remarks' => trim(($locked->remarks ? $locked->remarks . ' | ' : '') . 'Cancelled: ' . $reason),
            ]);

            $this->logActivity($locked, "Cancelled patti {$locked->patti_no}", ['reason' => $reason], 'cancelled');

            return $locked->fresh();
        });
    }

    public function recordPayment(Patti $patti, array $data): PattiPayment
    {
        return $this->transaction(function () use ($patti, $data): PattiPayment {
            $locked = Patti::withoutGlobalScope('company')->lockForUpdate()->findOrFail($patti->id);
            if (! in_array($locked->status, [PattiStatus::FINAL, PattiStatus::APPROVED, PattiStatus::PAID], true)) {
                throw ValidationException::withMessages(['patti' => __('m07_m08.patti_cancelled_cannot_pay')]);
            }
            $payDate = $data['date'] ?? now()->toDateString();
            $this->assertPeriodOpen($payDate, $locked->company_id, $locked->branch_id);

            $amt = number_format((float) ($data['amount'] ?? 0), 2, '.', '');
            if (bccomp($amt, '0.00', 2) <= 0) {
                throw ValidationException::withMessages(['amount' => __('m07_m08.payment_amount_positive')]);
            }

            $mode = ($data['mode'] ?? null) instanceof PaymentMode
                ? $data['mode']
                : PaymentMode::tryFrom((string) ($data['mode'] ?? 'cash')) ?? PaymentMode::CASH;

            $payment = PattiPayment::withoutGlobalScope('company')->create([
                'company_id' => $locked->company_id,
                'branch_id' => $locked->branch_id,
                'patti_id' => $locked->id,
                'date' => $this->parseDate($payDate)->toDateString(),
                'mode' => $mode,
                'amount' => $amt,
                'ref_no' => $data['ref_no'] ?? null,
                'remarks' => $data['remarks'] ?? null,
            ]);

            $voucher = app(PostingService::class)->postPattiPayment($locked, $payment);
            if ($voucher) {
                $payment->update(['voucher_id' => $voucher->id]);
            }

            $newPaid = bcadd((string) $locked->paid_amount, $amt, 2);
            $locked->update([
                'paid_amount' => $newPaid,
                'status' => bccomp($newPaid, (string) $locked->net_payable, 2) >= 0 ? PattiStatus::PAID : $locked->status,
            ]);

            return $payment;
        });
    }

    /**
     * Vehicle / Challan Profit Report.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function vehicleProfitReport(?string $fromDate = null, ?string $toDate = null): Collection
    {
        $challans = Challan::query()
            ->with(['vehicle', 'lots'])
            ->where('status', '!=', \App\Enums\ChallanStatus::CANCELLED->value)
            ->when($fromDate, fn ($q) => $q->whereDate('date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('date', '<=', $toDate))
            ->orderByDesc('date')
            ->limit(100)
            ->get();

        return $challans->map(function (Challan $ch): array {
            $lotIds = $ch->lots->pluck('id')->all();
            $views = $lotIds !== []
                ? SaleLineSupplierView::query()
                    ->whereHas('saleLine', fn ($q) => $q->whereIn('lot_id', $lotIds))
                    ->whereHas('saleLine.sale', fn ($q) => $q->where('status', SaleStatus::ACTIVE->value))
                    ->get()
                : collect();

            $actual = '0.00';
            $supplier = '0.00';
            foreach ($views as $v) {
                $actual = bcadd($actual, (string) $v->actual_amount, 2);
                $supplier = bcadd($supplier, (string) $v->supplier_amount, 2);
            }

            return [
                'challan_no' => $ch->challan_no,
                'date' => $ch->date,
                'vehicle' => $ch->vehicle?->number ?? '-',
                'actual_sale' => $actual,
                'supplier_amount' => $supplier,
                'margin' => bcsub($actual, $supplier, 2),
                'freight' => $ch->freight_amount,
            ];
        });
    }
}
