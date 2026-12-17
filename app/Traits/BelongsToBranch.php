<?php

namespace App\Traits;

use App\Models\Branch;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToBranch
{
    public static function bootBelongsToBranch(): void
    {
        static::addGlobalScope('branch', function (Builder $builder): void {
            $branchId = TenantContext::branchId();
            if ($branchId !== null) {
                $builder->where(function (Builder $q) use ($builder, $branchId): void {
                    $q->where($builder->qualifyColumn('branch_id'), $branchId)
                        ->orWhereNull($builder->qualifyColumn('branch_id'));
                });
            }
        });

        static::creating(function ($model): void {
            if (empty($model->branch_id)) {
                $branchId = TenantContext::branchId();
                if ($branchId !== null) {
                    $model->branch_id = $branchId;
                }
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function scopeForBranch(Builder $query, int $branchId): Builder
    {
        return $query->withoutGlobalScope('branch')->where($query->qualifyColumn('branch_id'), $branchId);
    }
}
