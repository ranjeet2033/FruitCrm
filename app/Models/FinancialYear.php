<?php

namespace App\Models;

use App\Enums\FinancialYearStatus;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinancialYear extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'financial_year';

    protected $fillable = [
        'company_id',
        'branch_id',
        'name',
        'start_date',
        'end_date',
        'status',
        'is_current',
        'is_closed',
        'is_locked',
        'locked_before_date',
        'closed_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => FinancialYearStatus::class,
            'is_current' => 'boolean',
            'is_closed' => 'boolean',
            'is_locked' => 'boolean',
            'locked_before_date' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $fy): void {
            if ($fy->isDirty('is_locked') && ! $fy->isDirty('is_closed')) {
                $fy->is_closed = (bool) $fy->is_locked;
            } elseif ($fy->isDirty('is_closed') && ! $fy->isDirty('is_locked')) {
                $fy->is_locked = (bool) $fy->is_closed;
            } elseif ($fy->isDirty('status')) {
                $locked = $fy->status === FinancialYearStatus::CLOSED;
                $fy->is_closed = $locked;
                $fy->is_locked = $locked;
            }

            if ($fy->is_locked || $fy->is_closed) {
                $fy->status = FinancialYearStatus::CLOSED;
                $fy->is_locked = true;
                $fy->is_closed = true;
                $fy->closed_at ??= now();
            } else {
                $fy->status = FinancialYearStatus::OPEN;
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function dateLocks(): HasMany
    {
        return $this->hasMany(DateLock::class);
    }
}
