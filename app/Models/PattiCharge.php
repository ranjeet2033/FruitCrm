<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PattiCharge extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'patti_id',
        'charge_id',
        'name',
        'basis',
        'qty',
        'rate',
        'amount',
        'is_commission',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
            'rate' => 'decimal:2',
            'amount' => 'decimal:2',
            'is_commission' => 'boolean',
        ];
    }

    public function patti(): BelongsTo
    {
        return $this->belongsTo(Patti::class);
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(ChargeMaster::class, 'charge_id');
    }
}
