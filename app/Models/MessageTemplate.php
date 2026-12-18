<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MessageTemplate extends Model
{
    use BelongsToCompany, HasAuditFields, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'message_template';

    protected $fillable = [
        'company_id',
        'branch_id',
        'name',
        'code',
        'channel',
        'language',
        'body',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
