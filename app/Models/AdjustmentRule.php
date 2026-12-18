<?php

namespace App\Models;

use App\Enums\AdjustmentMode;
use App\Enums\AdjustmentType;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AdjustmentRule extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'adjustment_rule';

    protected $fillable = [
        'company_id',
        'branch_id',
        'supplier_id',
        'item_id',
        'type',
        'mode',
        'value',
        'from_date',
        'to_date',
        'priority',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => AdjustmentType::class,
            'mode' => AdjustmentMode::class,
            'value' => 'decimal:3',
            'from_date' => 'date',
            'to_date' => 'date',
            'priority' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'supplier_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
