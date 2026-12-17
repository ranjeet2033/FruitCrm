<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockLedger extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected $table = 'stock_ledger';

    protected string $activityLogName = 'stock_ledger';

    protected $fillable = [
        'company_id',
        'branch_id',
        'financial_year_id',
        'date',
        'store_id',
        'lot_id',
        'item_id',
        'qty_in',
        'qty_out',
        'weight_in',
        'weight_out',
        'value',
        'movement_type',
        'ref_type',
        'ref_id',
        'is_reversed',
        'reversed_of_id',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'qty_in' => 'decimal:3',
            'qty_out' => 'decimal:3',
            'weight_in' => 'decimal:3',
            'weight_out' => 'decimal:3',
            'value' => 'decimal:2',
            'is_reversed' => 'boolean',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function reversedOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversed_of_id');
    }
}
