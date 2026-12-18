<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EinvoiceEwayLog extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'einvoice_eway_log';

    protected $fillable = [
        'company_id',
        'branch_id',
        'doc_type',
        'source_type',
        'source_id',
        'doc_no',
        'provider',
        'status',
        'irn',
        'ack_no',
        'eway_bill_no',
        'request_payload',
        'response_payload',
        'error_message',
        'attempts',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'request_payload' => 'array',
            'response_payload' => 'array',
            'attempts' => 'integer',
        ];
    }
}
