<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SaleCrateIssue extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'sale_id',
        'crate_type_id',
        'qty',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function crateType(): BelongsTo
    {
        return $this->belongsTo(CrateType::class);
    }
}
