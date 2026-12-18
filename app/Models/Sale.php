<?php

namespace App\Models;

use App\Enums\PaymentMode;
use App\Enums\SaleStatus;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sale extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'sale';

    protected $fillable = [
        'company_id',
        'branch_id',
        'financial_year_id',
        'bill_no',
        'gst_doc_type',
        'is_reverse_charge',
        'place_of_supply_state',
        'date',
        'time',
        'customer_id',
        'walk_in_name',
        'salesman_id',
        'broker_id',
        'sub_total',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'total_gst_amount',
        'extra_charges',
        'discount',
        'round_off',
        'total',
        'paid_amount',
        'payment_mode',
        'status',
        'is_auction',
        'remarks',
        'cancellation_reason',
        'cancelled_by',
        'cancelled_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_reverse_charge' => 'boolean',
            'sub_total' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'total_gst_amount' => 'decimal:2',
            'extra_charges' => 'decimal:2',
            'discount' => 'decimal:2',
            'round_off' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'payment_mode' => PaymentMode::class,
            'status' => SaleStatus::class,
            'is_auction' => 'boolean',
            'cancelled_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'customer_id');
    }

    public function salesman(): BelongsTo
    {
        return $this->belongsTo(Salesman::class, 'salesman_id');
    }

    public function broker(): BelongsTo
    {
        return $this->belongsTo(Salesman::class, 'broker_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SaleLine::class)->orderBy('line_no');
    }

    public function charges(): HasMany
    {
        return $this->hasMany(SaleCharge::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }

    public function crateIssues(): HasMany
    {
        return $this->hasMany(SaleCrateIssue::class);
    }
}
