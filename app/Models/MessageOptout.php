<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MessageOptout extends Model
{
    use BelongsToCompany, HasAuditFields, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'message_optout';

    protected $fillable = [
        'company_id',
        'branch_id',
        'party_id',
        'channel',
        'reason',
        'created_by',
        'updated_by',
    ];

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }
}
