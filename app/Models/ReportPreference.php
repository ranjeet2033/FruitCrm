<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReportPreference extends Model
{
    use BelongsToCompany, HasAuditFields, SoftDeletes;

    protected $fillable = [
        'company_id',
        'user_id',
        'report_key',
        'is_favourite',
        'saved_filters',
        'schedule_channel',
        'schedule_cron',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_favourite' => 'boolean',
            'saved_filters' => 'array',
        ];
    }
}
