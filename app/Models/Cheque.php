<?php

namespace App\Models;

use App\Enums\ChequeDirection;
use App\Enums\ChequeStatus;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cheque extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'cheque';

    protected $fillable = [
        'company_id',
        'branch_id',
        'financial_year_id',
        'direction',
        'party_id',
        'bank_id',
        'bank_name',
        'cheque_no',
        'cheque_date',
        'amount',
        'status',
        'deposited_date',
        'cleared_date',
        'bounced_date',
        'bounce_charge',
        'receipt_id',
        'voucher_id',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'direction' => ChequeDirection::class,
            'status' => ChequeStatus::class,
            'cheque_date' => 'date',
            'deposited_date' => 'date',
            'cleared_date' => 'date',
            'bounced_date' => 'date',
            'amount' => 'decimal:2',
            'bounce_charge' => 'decimal:2',
        ];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }
}
