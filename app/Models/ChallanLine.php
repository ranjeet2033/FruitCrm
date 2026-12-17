<?php

namespace App\Models;

use App\Enums\PurchaseMode;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChallanLine extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'challan_line';

    protected $fillable = [
        'company_id',
        'branch_id',
        'challan_id',
        'line_no',
        'supplier_id',
        'item_id',
        'grade_id',
        'packing_id',
        'store_id',
        'purchase_mode',
        'qty_units',
        'gross_weight',
        'tare_per_unit',
        'tare_weight',
        'net_weight',
        'rate',
        'amount',
        'advance_given',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'line_no' => 'integer',
            'purchase_mode' => PurchaseMode::class,
            'qty_units' => 'decimal:3',
            'gross_weight' => 'decimal:3',
            'tare_per_unit' => 'decimal:3',
            'tare_weight' => 'decimal:3',
            'net_weight' => 'decimal:3',
            'rate' => 'decimal:2',
            'amount' => 'decimal:2',
            'advance_given' => 'decimal:2',
        ];
    }

    public function challan(): BelongsTo
    {
        return $this->belongsTo(Challan::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'supplier_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(ItemGrade::class, 'grade_id');
    }

    public function packing(): BelongsTo
    {
        return $this->belongsTo(ItemPacking::class, 'packing_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function lot(): HasOne
    {
        return $this->hasOne(Lot::class);
    }
}
