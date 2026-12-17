<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Labour extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'labour';

    protected $fillable = [
        'company_id',
        'branch_id',
        'name',
        'gang_name',
        'mobile',
        'rate_per_crate',
        'rate_per_kg',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'rate_per_crate' => 'decimal:2',
            'rate_per_kg' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
