<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrateChargeRule extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'crate_type_id',
        'party_type',
        'free_days',
        'lost_charge_per_crate',
        'auto_add_to_next_bill',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'free_days' => 'integer',
            'lost_charge_per_crate' => 'decimal:2',
            'auto_add_to_next_bill' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function crateType(): BelongsTo
    {
        return $this->belongsTo(CrateType::class);
    }
}
