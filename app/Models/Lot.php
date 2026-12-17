<?php

namespace App\Models;

use App\Enums\LotStatus;
use App\Enums\PurchaseMode;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lot extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'lot';

    protected $fillable = [
        'company_id',
        'branch_id',
        'financial_year_id',
        'lot_no',
        'challan_id',
        'challan_line_id',
        'supplier_id',
        'item_id',
        'grade_id',
        'store_id',
        'in_qty',
        'in_weight',
        'sold_qty',
        'sold_weight',
        'wastage_qty',
        'wastage_weight',
        'balance_qty',
        'balance_weight',
        'purchase_mode',
        'cost_rate',
        'cost_amount',
        'status',
        'lot_date',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'in_qty' => 'decimal:3',
            'in_weight' => 'decimal:3',
            'sold_qty' => 'decimal:3',
            'sold_weight' => 'decimal:3',
            'wastage_qty' => 'decimal:3',
            'wastage_weight' => 'decimal:3',
            'balance_qty' => 'decimal:3',
            'balance_weight' => 'decimal:3',
            'purchase_mode' => PurchaseMode::class,
            'cost_rate' => 'decimal:2',
            'cost_amount' => 'decimal:2',
            'status' => LotStatus::class,
            'lot_date' => 'date',
        ];
    }

    public function challan(): BelongsTo
    {
        return $this->belongsTo(Challan::class);
    }

    public function challanLine(): BelongsTo
    {
        return $this->belongsTo(ChallanLine::class);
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

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
