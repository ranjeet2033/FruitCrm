<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemPacking extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'item_packing';

    protected $fillable = [
        'company_id',
        'branch_id',
        'item_id',
        'name',
        'kg_per_pack',
        'tare_kg',
        'is_default',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'kg_per_pack' => 'decimal:3',
            'tare_kg' => 'decimal:3',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
