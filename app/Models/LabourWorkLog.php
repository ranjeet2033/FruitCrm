<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LabourWorkLog extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'financial_year_id',
        'date',
        'labour_id',
        'challan_id',
        'sale_id',
        'crates_count',
        'rate_per_crate',
        'amount',
        'is_settled',
        'settlement_voucher_id',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'crates_count' => 'decimal:3',
            'rate_per_crate' => 'decimal:2',
            'amount' => 'decimal:2',
            'is_settled' => 'boolean',
        ];
    }

    public function labour(): BelongsTo
    {
        return $this->belongsTo(Labour::class);
    }
}
