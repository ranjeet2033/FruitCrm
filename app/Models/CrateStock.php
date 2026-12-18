<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrateStock extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'crate_type_id',
        'total_own_qty',
        'in_godown_qty',
        'with_parties_qty',
        'lost_damaged_qty',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'total_own_qty' => 'decimal:3',
            'in_godown_qty' => 'decimal:3',
            'with_parties_qty' => 'decimal:3',
            'lost_damaged_qty' => 'decimal:3',
        ];
    }

    public function crateType(): BelongsTo
    {
        return $this->belongsTo(CrateType::class);
    }
}
