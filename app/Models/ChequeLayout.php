<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChequeLayout extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'bank_id',
        'bank_name',
        'width_mm',
        'height_mm',
        'date_x_mm',
        'date_y_mm',
        'payee_x_mm',
        'payee_y_mm',
        'words_x_mm',
        'words_y_mm',
        'amount_x_mm',
        'amount_y_mm',
        'is_ac_payee',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'width_mm' => 'decimal:2',
            'height_mm' => 'decimal:2',
            'date_x_mm' => 'decimal:2',
            'date_y_mm' => 'decimal:2',
            'payee_x_mm' => 'decimal:2',
            'payee_y_mm' => 'decimal:2',
            'words_x_mm' => 'decimal:2',
            'words_y_mm' => 'decimal:2',
            'amount_x_mm' => 'decimal:2',
            'amount_y_mm' => 'decimal:2',
            'is_ac_payee' => 'boolean',
        ];
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }
}
