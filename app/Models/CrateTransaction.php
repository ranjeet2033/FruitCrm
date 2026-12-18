<?php

namespace App\Models;

use App\Enums\CrateTransactionType;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrateTransaction extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'crate_transaction';

    protected $fillable = [
        'company_id',
        'branch_id',
        'financial_year_id',
        'date',
        'party_id',
        'party_type',
        'crate_type_id',
        'transaction_type',
        'issued',
        'received',
        'unit_value',
        'charge_amount',
        'is_lost_charged',
        'vehicle_no',
        'ref_type',
        'ref_id',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'transaction_type' => CrateTransactionType::class,
            'issued' => 'decimal:3',
            'received' => 'decimal:3',
            'unit_value' => 'decimal:2',
            'charge_amount' => 'decimal:2',
            'is_lost_charged' => 'boolean',
        ];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function crateType(): BelongsTo
    {
        return $this->belongsTo(CrateType::class);
    }
}
