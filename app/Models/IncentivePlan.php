<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class IncentivePlan extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'salesman_id',
        'user_id',
        'basis',
        'percent',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
        {
        return [
            'percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function salesman(): BelongsTo
    {
        return $this->belongsTo(Salesman::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
