<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SaleLineSupplierView extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'sale_line_supplier_view';

    protected $fillable = [
        'company_id',
        'branch_id',
        'sale_line_id',
        'actual_qty',
        'actual_weight',
        'actual_rate',
        'actual_amount',
        'supplier_weight',
        'supplier_rate',
        'supplier_amount',
        'weight_rule_id',
        'rate_rule_id',
        'is_manual_override',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'actual_qty' => 'decimal:3',
            'actual_weight' => 'decimal:3',
            'actual_rate' => 'decimal:2',
            'actual_amount' => 'decimal:2',
            'supplier_weight' => 'decimal:3',
            'supplier_rate' => 'decimal:2',
            'supplier_amount' => 'decimal:2',
            'is_manual_override' => 'boolean',
        ];
    }

    public function saleLine(): BelongsTo
    {
        return $this->belongsTo(SaleLine::class);
    }

    public function weightRule(): BelongsTo
    {
        return $this->belongsTo(AdjustmentRule::class, 'weight_rule_id');
    }

    public function rateRule(): BelongsTo
    {
        return $this->belongsTo(AdjustmentRule::class, 'rate_rule_id');
    }
}
