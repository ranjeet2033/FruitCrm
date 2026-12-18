<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RetailSale extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'retail_sale';

    protected $fillable = [
        'company_id',
        'branch_id',
        'financial_year_id',
        'shift_id',
        'counter_id',
        'store_id',
        'bill_no',
        'date',
        'customer_id',
        'walk_in_name',
        'sub_total',
        'item_discount_total',
        'bill_discount',
        'gst_amount',
        'total',
        'cash_paid',
        'upi_paid',
        'card_paid',
        'credit_amount',
        'loyalty_redeemed_amount',
        'change_returned',
        'loyalty_points_earned',
        'loyalty_points_redeemed',
        'status',
        'is_return',
        'return_reason',
        'is_home_delivery',
        'delivery_address',
        'delivery_boy_name',
        'delivery_status',
        'voucher_id',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'sub_total' => 'decimal:2',
            'item_discount_total' => 'decimal:2',
            'bill_discount' => 'decimal:2',
            'gst_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'cash_paid' => 'decimal:2',
            'upi_paid' => 'decimal:2',
            'card_paid' => 'decimal:2',
            'credit_amount' => 'decimal:2',
            'loyalty_redeemed_amount' => 'decimal:2',
            'change_returned' => 'decimal:2',
            'loyalty_points_earned' => 'decimal:2',
            'loyalty_points_redeemed' => 'decimal:2',
            'is_return' => 'boolean',
            'is_home_delivery' => 'boolean',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(PosShift::class, 'shift_id');
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(PosCounter::class, 'counter_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'customer_id');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(RetailSaleLine::class);
    }
}
