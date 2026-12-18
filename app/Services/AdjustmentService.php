<?php

namespace App\Services;

use App\Enums\AdjustmentMode;
use App\Enums\AdjustmentType;
use App\Models\AdjustmentRule;
use App\Models\SaleLine;
use App\Models\SaleLineSupplierView;
use App\Support\TenantContext;
use Illuminate\Support\Collection;

class AdjustmentService extends BaseService
{
    public function findMatchingRule(
        int $companyId,
        AdjustmentType $type,
        ?int $supplierId,
        ?int $itemId,
        string $date
    ): ?AdjustmentRule {
        return AdjustmentRule::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where('type', $type->value)
            ->where(fn ($q) => $q->where('supplier_id', $supplierId)->orWhereNull('supplier_id'))
            ->where(fn ($q) => $q->where('item_id', $itemId)->orWhereNull('item_id'))
            ->where(fn ($q) => $q->whereNull('from_date')->orWhereDate('from_date', '<=', $date))
            ->where(fn ($q) => $q->whereNull('to_date')->orWhereDate('to_date', '>=', $date))
            ->orderByRaw('CASE WHEN supplier_id IS NOT NULL THEN 1 ELSE 0 END DESC')
            ->orderByRaw('CASE WHEN item_id IS NOT NULL THEN 1 ELSE 0 END DESC')
            ->orderBy('priority')
            ->orderByDesc('id')
            ->first();
    }

    public function applyForSaleLine(SaleLine $saleLine, ?string $date = null): SaleLineSupplierView
    {
        $resolvedDate = $date ?? $saleLine->sale?->date?->toDateString() ?? now()->toDateString();

        $weightRule = $this->findMatchingRule(
            $saleLine->company_id,
            AdjustmentType::WEIGHT,
            $saleLine->supplier_id,
            $saleLine->item_id,
            $resolvedDate
        );

        $rateRule = $this->findMatchingRule(
            $saleLine->company_id,
            AdjustmentType::RATE,
            $saleLine->supplier_id,
            $saleLine->item_id,
            $resolvedDate
        );

        $actualQty = number_format((float) $saleLine->qty, 3, '.', '');
        $actualWeight = number_format((float) $saleLine->weight, 3, '.', '');
        $actualRate = number_format((float) $saleLine->rate, 2, '.', '');
        $actualAmount = number_format((float) $saleLine->amount, 2, '.', '');

        $supplierWeight = $this->applyRule($actualWeight, $actualQty, $weightRule, 3);
        $supplierRate = $this->applyRule($actualRate, $actualQty, $rateRule, 2);

        $basis = bccomp($supplierWeight, '0.000', 3) > 0 ? $supplierWeight : $actualQty;
        $supplierAmount = bcmul($basis, $supplierRate, 2);

        return SaleLineSupplierView::withoutGlobalScope('company')->updateOrCreate(
            ['sale_line_id' => $saleLine->id],
            [
                'company_id' => $saleLine->company_id,
                'branch_id' => $saleLine->branch_id,
                'actual_qty' => $actualQty,
                'actual_weight' => $actualWeight,
                'actual_rate' => $actualRate,
                'actual_amount' => $actualAmount,
                'supplier_weight' => $supplierWeight,
                'supplier_rate' => $supplierRate,
                'supplier_amount' => $supplierAmount,
                'weight_rule_id' => $weightRule?->id,
                'rate_rule_id' => $rateRule?->id,
                'is_manual_override' => false,
            ]
        );
    }

    protected function applyRule(string $baseValue, string $qty, ?AdjustmentRule $rule, int $scale): string
    {
        if (! $rule || $rule->mode === AdjustmentMode::MANUAL) {
            return $baseValue;
        }

        $val = number_format((float) $rule->value, $scale, '.', '');

        $adjusted = match ($rule->mode) {
            AdjustmentMode::FIXED_PER_KG => bcadd($baseValue, $val, $scale),
            AdjustmentMode::FIXED_PER_CRATE => $rule->type === AdjustmentType::WEIGHT
                ? bcadd($baseValue, bcmul($qty, $val, $scale), $scale)
                : bcadd($baseValue, $val, $scale),
            AdjustmentMode::PERCENT => bcadd(
                $baseValue,
                bcmul($baseValue, bcdiv($val, '100', 6), $scale),
                $scale
            ),
            default => $baseValue,
        };

        return bccomp($adjusted, number_format(0, $scale, '.', ''), $scale) < 0
            ? number_format(0, $scale, '.', '')
            : $adjusted;
    }

    public function manualOverride(SaleLineSupplierView $view, float|int|string $supplierWeight, float|int|string $supplierRate): SaleLineSupplierView
    {
        return $this->transaction(function () use ($view, $supplierWeight, $supplierRate): SaleLineSupplierView {
            $old = [
                'supplier_weight' => $view->supplier_weight,
                'supplier_rate' => $view->supplier_rate,
                'supplier_amount' => $view->supplier_amount,
            ];

            $wt = number_format((float) $supplierWeight, 3, '.', '');
            $rt = number_format((float) $supplierRate, 2, '.', '');
            $basis = bccomp($wt, '0.000', 3) > 0 ? $wt : (string) $view->actual_qty;
            $amt = bcmul($basis, $rt, 2);

            $view->update([
                'supplier_weight' => $wt,
                'supplier_rate' => $rt,
                'supplier_amount' => $amt,
                'is_manual_override' => true,
            ]);

            $this->logActivity($view, "Manual supplier view override on SaleLine #{$view->sale_line_id}", [
                'old' => $old,
                'attributes' => [
                    'supplier_weight' => $wt,
                    'supplier_rate' => $rt,
                    'supplier_amount' => $amt,
                ],
            ], 'manual_override');

            return $view->fresh();
        });
    }

    /**
     * @return array{rows: Collection<int, SaleLineSupplierView>, actual_total: string, supplier_total: string, margin_total: string}
     */
    public function marginReport(?string $fromDate = null, ?string $toDate = null, ?int $supplierId = null): array
    {
        $rows = SaleLineSupplierView::query()
            ->with(['saleLine.sale', 'saleLine.item', 'saleLine.supplier'])
            ->whereHas('saleLine.sale', function ($q) use ($fromDate, $toDate): void {
                $q->where('status', 'active')
                    ->when($fromDate, fn ($sq) => $sq->whereDate('date', '>=', $fromDate))
                    ->when($toDate, fn ($sq) => $sq->whereDate('date', '<=', $toDate));
            })
            ->when($supplierId, fn ($q) => $q->whereHas('saleLine', fn ($lq) => $lq->where('supplier_id', $supplierId)))
            ->orderByDesc('id')
            ->limit(250)
            ->get();

        $actual = '0.00';
        $supplier = '0.00';
        foreach ($rows as $r) {
            $actual = bcadd($actual, (string) $r->actual_amount, 2);
            $supplier = bcadd($supplier, (string) $r->supplier_amount, 2);
        }

        return [
            'rows' => $rows,
            'actual_total' => $actual,
            'supplier_total' => $supplier,
            'margin_total' => bcsub($actual, $supplier, 2),
        ];
    }
}
