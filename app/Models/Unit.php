<?php

namespace App\Models;

use App\Enums\UnitType;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unit extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'unit';

    protected $fillable = [
        'company_id',
        'branch_id',
        'name',
        'short_name',
        'type',
        'kg_conversion',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => UnitType::class,
            'kg_conversion' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }
}
