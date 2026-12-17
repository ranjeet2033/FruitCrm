<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DayClose extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'day_close';

    protected $fillable = [
        'company_id',
        'branch_id',
        'financial_year_id',
        'close_date',
        'cash_account_id',
        'book_balance',
        'physical_cash',
        'difference_amount',
        'denominations',
        'notes',
        'closed_by',
        'closed_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'close_date' => 'date',
            'book_balance' => 'decimal:2',
            'physical_cash' => 'decimal:2',
            'difference_amount' => 'decimal:2',
            'denominations' => 'array',
            'closed_at' => 'datetime',
        ];
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'cash_account_id');
    }

    public function closedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
