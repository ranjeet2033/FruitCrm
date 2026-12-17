<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrateType extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'crate_type';

    protected $fillable = [
        'company_id',
        'branch_id',
        'name',
        'size',
        'value_amount',
        'is_own',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'value_amount' => 'decimal:2',
            'is_own' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
