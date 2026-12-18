<?php

namespace App\Models;

use App\Enums\PaymentMode;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PattiPayment extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'patti_id',
        'date',
        'mode',
        'amount',
        'ref_no',
        'voucher_id',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'mode' => PaymentMode::class,
            'amount' => 'decimal:2',
        ];
    }

    public function patti(): BelongsTo
    {
        return $this->belongsTo(Patti::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }
}
