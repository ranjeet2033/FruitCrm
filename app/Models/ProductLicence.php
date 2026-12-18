<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductLicence extends Model
{
    use BelongsToCompany, HasAuditFields, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'product_licence';

    protected $fillable = [
        'company_id',
        'licence_key',
        'offline_token',
        'max_users',
        'max_devices',
        'expires_at',
        'grace_days',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'max_users' => 'integer',
            'max_devices' => 'integer',
            'expires_at' => 'date',
            'grace_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
