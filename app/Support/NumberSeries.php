<?php

namespace App\Support;

use App\Enums\DocumentType;
use App\Services\NumberSeriesService;

class NumberSeries
{
    public static function next(
        DocumentType|string $docType,
        ?int $companyId = null,
        ?int $branchId = null,
        ?int $financialYearId = null
    ): string {
        return app(NumberSeriesService::class)->next($docType, $companyId, $branchId, $financialYearId);
    }

    public static function preview(
        DocumentType|string $docType,
        ?int $companyId = null,
        ?int $branchId = null
    ): string {
        return app(NumberSeriesService::class)->previewNext($docType, $companyId, $branchId);
    }
}
