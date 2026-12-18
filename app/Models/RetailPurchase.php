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

class RetailPurchase extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'retail_purchase';

    protected $fillable = [
        'company_id',
        'branch_id',
        'financial_year_id',
        'bill_no',
        'date',
        'supplier_id',
        'store_id',
        'sub_total',
        'gst_amount',
        'total',
        'voucher_id',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'sub_total' => 'decimal:2',
            'gst_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'supplier_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(RetailPurchaseLine::class);
    }
}
