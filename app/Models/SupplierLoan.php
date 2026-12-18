<?php

namespace App\Models;

use App\Enums\InterestType;
use App\Enums\LoanStatus;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SupplierLoan extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'supplier_loan';

    protected $fillable = [
        'company_id',
        'branch_id',
        'financial_year_id',
        'loan_no',
        'supplier_id',
        'principal_amount',
        'interest_type',
        'interest_rate_percent',
        'start_date',
        'due_date',
        'recovered_principal',
        'recovered_interest',
        'recovery_priority',
        'status',
        'voucher_id',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'interest_type' => InterestType::class,
            'status' => LoanStatus::class,
            'start_date' => 'date',
            'due_date' => 'date',
            'principal_amount' => 'decimal:2',
            'interest_rate_percent' => 'decimal:2',
            'recovered_principal' => 'decimal:2',
            'recovered_interest' => 'decimal:2',
            'recovery_priority' => 'integer',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'supplier_id');
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(SupplierLoanRepayment::class, 'loan_id');
    }
}
