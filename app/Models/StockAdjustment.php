<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\StockAdjustmentType;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockAdjustment extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'stock_adjustment';

    protected $fillable = [
        'company_id',
        'branch_id',
        'financial_year_id',
        'adjustment_no',
        'date',
        'lot_id',
        'store_id',
        'item_id',
        'adjustment_type',
        'qty',
        'weight',
        'value',
        'reason',
        'requires_approval',
        'approval_status',
        'approved_by',
        'approved_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'adjustment_type' => StockAdjustmentType::class,
            'approval_status' => ApprovalStatus::class,
            'requires_approval' => 'boolean',
            'approved_at' => 'datetime',
            'qty' => 'decimal:3',
            'weight' => 'decimal:3',
            'value' => 'decimal:2',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
