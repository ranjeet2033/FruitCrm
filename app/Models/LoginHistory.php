<?php

namespace App\Models;

use App\Enums\LoginEventType;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LoginHistory extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'login_history';

    protected $fillable = [
        'company_id',
        'branch_id',
        'user_id',
        'email',
        'event',
        'ip_address',
        'user_agent',
        'is_successful',
        'failure_reason',
        'logged_in_at',
        'logged_out_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'event' => LoginEventType::class,
            'is_successful' => 'boolean',
            'logged_in_at' => 'datetime',
            'logged_out_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
