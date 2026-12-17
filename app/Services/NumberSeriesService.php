<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Models\FinancialYear;
use App\Models\NumberSeries as NumberSeriesModel;
use App\Support\TenantContext;
use Illuminate\Database\QueryException;
use RuntimeException;

class NumberSeriesService extends BaseService
{
    /**
     * Atomically generate the next document number using SELECT ... FOR UPDATE inside a DB transaction.
     */
    public function next(
        DocumentType|string $docType,
        ?int $companyId = null,
        ?int $branchId = null,
        ?int $financialYearId = null
    ): string {
        $typeValue = $docType instanceof DocumentType ? $docType->value : strtolower(trim($docType));
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $resolvedBranchId = $branchId ?? TenantContext::branchId();

        if ($resolvedCompanyId === null) {
            throw new RuntimeException('Cannot generate number series without an active company.');
        }

        return $this->transaction(function () use ($typeValue, $resolvedCompanyId, $resolvedBranchId, $financialYearId): string {
            $series = $this->lockMatchingSeries($typeValue, $resolvedCompanyId, $resolvedBranchId);

            if (! $series) {
                $series = $this->createDefaultSeries($typeValue, $resolvedCompanyId, $resolvedBranchId);
            }

            $activeFyId = $financialYearId ?? $this->resolveCurrentFinancialYearId($resolvedCompanyId);

            if ($series->reset_yearly && $activeFyId !== null) {
                if ($series->last_reset_fy_id !== null && (int) $series->last_reset_fy_id !== $activeFyId) {
                    $series->next_no = 1;
                }
                $series->last_reset_fy_id = $activeFyId;
            }

            $currentNumber = max(1, (int) $series->next_no);
            $padding = max(1, (int) $series->padding);
            $formatted = $series->prefix . str_pad((string) $currentNumber, $padding, '0', STR_PAD_LEFT);

            $series->next_no = $currentNumber + 1;
            $series->save();

            return $formatted;
        });
    }

    public function previewNext(
        DocumentType|string $docType,
        ?int $companyId = null,
        ?int $branchId = null
    ): string {
        $typeValue = $docType instanceof DocumentType ? $docType->value : strtolower(trim($docType));
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $resolvedBranchId = $branchId ?? TenantContext::branchId();

        $series = NumberSeriesModel::withoutGlobalScope('company')
            ->where('company_id', $resolvedCompanyId)
            ->where('doc_type', $typeValue)
            ->where('is_active', true)
            ->when($resolvedBranchId !== null, function ($q) use ($resolvedBranchId): void {
                $q->where(function ($sub) use ($resolvedBranchId): void {
                    $sub->where('branch_id', $resolvedBranchId)->orWhereNull('branch_id');
                })->orderByRaw('CASE WHEN branch_id IS NULL THEN 1 ELSE 0 END');
            }, fn ($q) => $q->whereNull('branch_id'))
            ->first();

        if ($series) {
            return $series->formatNextPreview();
        }

        $enum = DocumentType::tryFrom($typeValue);
        $prefix = $enum?->defaultPrefix() ?? strtoupper(substr($typeValue, 0, 2)) . '-';

        return $prefix . str_pad('1', 4, '0', STR_PAD_LEFT);
    }

    private function lockMatchingSeries(string $typeValue, int $companyId, ?int $branchId): ?NumberSeriesModel
    {
        if ($branchId !== null) {
            $branchSeries = NumberSeriesModel::withoutGlobalScope('company')
                ->where('company_id', $companyId)
                ->where('branch_id', $branchId)
                ->where('doc_type', $typeValue)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if ($branchSeries) {
                return $branchSeries;
            }
        }

        return NumberSeriesModel::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->whereNull('branch_id')
            ->where('doc_type', $typeValue)
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();
    }

    private function createDefaultSeries(string $typeValue, int $companyId, ?int $branchId): NumberSeriesModel
    {
        $enum = DocumentType::tryFrom($typeValue);
        $prefix = $enum?->defaultPrefix() ?? strtoupper(substr($typeValue, 0, 2)) . '-';

        try {
            NumberSeriesModel::withoutGlobalScope('company')->create([
                'company_id' => $companyId,
                'branch_id' => null,
                'doc_type' => $typeValue,
                'prefix' => $prefix,
                'next_no' => 1,
                'padding' => 4,
                'reset_yearly' => true,
                'is_active' => true,
            ]);
        } catch (QueryException) {
            // Concurrent transaction already inserted this series row; lock and read it below.
        }

        return $this->lockMatchingSeries($typeValue, $companyId, $branchId)
            ?? throw new RuntimeException("Unable to initialize number series [{$typeValue}].");
    }

    private function resolveCurrentFinancialYearId(int $companyId): ?int
    {
        return FinancialYear::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->value('id');
    }
}
