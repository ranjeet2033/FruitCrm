<?php

namespace App\Models;

use App\Enums\StockTransferStatus;
use App\Enums\StockTransferType;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockTransfer extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'stock_transfer';

    protected $fillable = [
        'company_id',
        'branch_id',
        'financial_year_id',
        'transfer_no',
        'date',
        'transfer_type',
        'from_store_id',
        'to_store_id',
        'destination_mandi',
        'vehicle_no',
        'lot_id',
        'item_id',
        'qty',
        'weight',
        'status',
        'proceeds_date',
        'proceeds_qty_sold',
        'proceeds_weight_sold',
        'proceeds_gross_amount',
        'proceeds_expenses',
        'proceeds_net_amount',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'proceeds_date' => 'date',
            'transfer_type' => StockTransferType::class,
            'status' => StockTransferStatus::class,
            'qty' => 'decimal:3',
            'weight' => 'decimal:3',
            'proceeds_qty_sold' => 'decimal:3',
            'proceeds_weight_sold' => 'decimal:3',
            'proceeds_gross_amount' => 'decimal:2',
            'proceeds_expenses' => 'decimal:2',
            'proceeds_net_amount' => 'decimal:2',
        ];
    }

    public function fromStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'from_store_id');
    }

    public function toStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'to_store_id');
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
