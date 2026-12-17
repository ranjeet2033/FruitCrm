<?php

namespace App\Traits;

use App\Models\FinancialYear;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToFinancialYear
{
    public static function bootBelongsToFinancialYear(): void
    {
        static::addGlobalScope('financial_year', function (Builder $builder): void {
            $fyId = TenantContext::financialYearId();
            if ($fyId !== null) {
                $builder->where($builder->qualifyColumn('financial_year_id'), $fyId);
            }
        });

        static::creating(function ($model): void {
            if (empty($model->financial_year_id)) {
                $fyId = TenantContext::financialYearId();
                if ($fyId !== null) {
                    $model->financial_year_id = $fyId;
                }
            }
        });
    }

    public function financialYear(): BelongsTo
    {
        return $this->belongsTo(FinancialYear::class, 'financial_year_id');
    }
}
