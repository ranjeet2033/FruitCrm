<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SaleLine extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'sale_id',
        'line_no',
        'lot_id',
        'supplier_id',
        'item_id',
        'hsn_code',
        'taxability',
        'gst_percent',
        'grade_id',
        'qty',
        'weight',
        'rate',
        'amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'is_return',
        'return_against_sale_id',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'line_no' => 'integer',
            'gst_percent' => 'decimal:2',
            'qty' => 'decimal:3',
            'weight' => 'decimal:3',
            'rate' => 'decimal:2',
            'amount' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'is_return' => 'boolean',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'supplier_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(ItemGrade::class, 'grade_id');
    }
}
