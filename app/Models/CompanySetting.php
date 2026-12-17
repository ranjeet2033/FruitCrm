<?php

namespace App\Models;

use App\Enums\SettingGroup;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompanySetting extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'company_setting';

    protected $fillable = [
        'company_id',
        'branch_id',
        'group',
        'key',
        'value',
        'label',
        'label_hi',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'group' => SettingGroup::class,
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
