<?php

namespace App\Models;

use App\Enums\ChargeAppliesTo;
use App\Enums\ChargeBasis;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChargeMaster extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'charge_master';

    protected $fillable = [
        'company_id',
        'branch_id',
        'name',
        'name_hindi',
        'applies_to',
        'basis',
        'value',
        'default_on',
        'account_head_id',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'applies_to' => ChargeAppliesTo::class,
            'basis' => ChargeBasis::class,
            'value' => 'decimal:2',
            'default_on' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function localizedName(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();

        return $loc === 'hi' && ! empty($this->name_hindi) ? $this->name_hindi : $this->name;
    }
}
