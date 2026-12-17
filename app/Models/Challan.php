<?php

namespace App\Models;

use App\Enums\ChallanStatus;
use App\Enums\FreightPaidBy;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Challan extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'challan';

    protected $fillable = [
        'company_id',
        'branch_id',
        'financial_year_id',
        'challan_no',
        'date',
        'time',
        'vehicle_id',
        'driver_name',
        'driver_mobile',
        'source_place',
        'transporter_id',
        'freight_amount',
        'freight_paid_by',
        'freight_paid_cash',
        'total_crates',
        'total_net_weight',
        'status',
        'remarks',
        'confirmed_at',
        'closed_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'freight_amount' => 'decimal:2',
            'freight_paid_cash' => 'decimal:2',
            'total_crates' => 'decimal:3',
            'total_net_weight' => 'decimal:3',
            'freight_paid_by' => FreightPaidBy::class,
            'status' => ChallanStatus::class,
            'confirmed_at' => 'datetime',
            'closed_at' => 'datetime',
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

    public function financialYear(): BelongsTo
    {
        return $this->belongsTo(FinancialYear::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function transporter(): BelongsTo
    {
        return $this->belongsTo(Transporter::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ChallanLine::class)->orderBy('line_no');
    }

    public function crateEntries(): HasMany
    {
        return $this->hasMany(ChallanCrateEntry::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ChallanPhoto::class);
    }

    public function lots(): HasMany
    {
        return $this->hasMany(Lot::class);
    }
}
