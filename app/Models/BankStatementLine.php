<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BankStatementLine extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'bank_id',
        'statement_date',
        'description',
        'ref_no',
        'debit',
        'credit',
        'is_reconciled',
        'matched_voucher_id',
        'reconciled_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'statement_date' => 'date',
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
            'is_reconciled' => 'boolean',
            'reconciled_at' => 'datetime',
        ];
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function matchedVoucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'matched_voucher_id');
    }
}
