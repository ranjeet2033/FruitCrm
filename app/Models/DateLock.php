<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DateLock extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'date_lock';

    protected $fillable = [
        'company_id',
        'branch_id',
        'financial_year_id',
        'lock_date',
        'locked_till_date',
        'is_locked',
        'reason',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'lock_date' => 'date',
            'locked_till_date' => 'date',
            'is_locked' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $lock): void {
            if (empty($lock->lock_date) && ! empty($lock->locked_till_date)) {
                $lock->lock_date = $lock->locked_till_date;
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function financialYear(): BelongsTo
    {
        return $this->belongsTo(FinancialYear::class);
    }
}
