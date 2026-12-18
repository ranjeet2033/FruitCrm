<?php

namespace App\Models;

use App\Enums\PattiBasis;
use App\Enums\PattiStatus;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patti extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'patti';

    protected $fillable = [
        'company_id',
        'branch_id',
        'financial_year_id',
        'patti_no',
        'patti_date',
        'supplier_id',
        'from_date',
        'to_date',
        'basis',
        'actual_gross_amount',
        'gross_amount',
        'adjustment_margin',
        'total_commission',
        'total_charges',
        'advance_adjusted',
        'other_deductions',
        'net_payable',
        'paid_amount',
        'status',
        'version',
        'parent_patti_id',
        'needs_revision',
        'approved_by',
        'approved_at',
        'finalised_at',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'patti_date' => 'date',
            'from_date' => 'date',
            'to_date' => 'date',
            'basis' => PattiBasis::class,
            'status' => PattiStatus::class,
            'actual_gross_amount' => 'decimal:2',
            'gross_amount' => 'decimal:2',
            'adjustment_margin' => 'decimal:2',
            'total_commission' => 'decimal:2',
            'total_charges' => 'decimal:2',
            'advance_adjusted' => 'decimal:2',
            'other_deductions' => 'decimal:2',
            'net_payable' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'version' => 'integer',
            'needs_revision' => 'boolean',
            'approved_at' => 'datetime',
            'finalised_at' => 'datetime',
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

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'supplier_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PattiLine::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(PattiCharge::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PattiPayment::class);
    }
}
