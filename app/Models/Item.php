<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'item';

    protected $fillable = [
        'company_id',
        'branch_id',
        'group_id',
        'base_unit_id',
        'name',
        'name_hindi',
        'code',
        'hsn_code',
        'gst_percent',
        'taxability',
        'is_reverse_charge',
        'default_commission_percent',
        'default_commission_per_crate',
        'default_pack_kg',
        'default_tare_kg',
        'mandi_fee_applicable',
        'mandi_fee_percent',
        'is_fruit',
        'ripening_required',
        'default_ripening_days',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'gst_percent' => 'decimal:2',
            'is_reverse_charge' => 'boolean',
            'default_commission_percent' => 'decimal:2',
            'default_commission_per_crate' => 'decimal:2',
            'default_pack_kg' => 'decimal:3',
            'default_tare_kg' => 'decimal:3',
            'mandi_fee_applicable' => 'boolean',
            'mandi_fee_percent' => 'decimal:2',
            'is_fruit' => 'boolean',
            'ripening_required' => 'boolean',
            'default_ripening_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ItemGroup::class, 'group_id');
    }

    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'base_unit_id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(ItemGrade::class);
    }

    public function packings(): HasMany
    {
        return $this->hasMany(ItemPacking::class);
    }

    public function localizedName(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();

        return $loc === 'hi' && ! empty($this->name_hindi) ? $this->name_hindi : $this->name;
    }
}
