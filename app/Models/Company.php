<?php

namespace App\Models;

use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'company';

    protected $fillable = [
        'name',
        'name_hi',
        'owner_name',
        'code',
        'gstin',
        'pan',
        'mandi_license_no',
        'mandi_licence_no',
        'mandi_licence_expiry',
        'phone',
        'mobile',
        'email',
        'address',
        'city',
        'state',
        'pincode',
        'logo',
        'signature',
        'bank_name',
        'bank_account_no',
        'bank_ifsc',
        'bank_branch',
        'currency',
        'default_commission_rate',
        'default_mandi_fee_rate',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'mandi_licence_expiry' => 'date',
            'default_commission_rate' => 'decimal:2',
            'default_mandi_fee_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $company): void {
            if (! empty($company->mandi_licence_no) && empty($company->mandi_license_no)) {
                $company->mandi_license_no = $company->mandi_licence_no;
            } elseif (! empty($company->mandi_license_no) && empty($company->mandi_licence_no)) {
                $company->mandi_licence_no = $company->mandi_license_no;
            }

            if (! empty($company->mobile) && empty($company->phone)) {
                $company->phone = $company->mobile;
            } elseif (! empty($company->phone) && empty($company->mobile)) {
                $company->mobile = $company->phone;
            }
        });
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function financialYears(): HasMany
    {
        return $this->hasMany(FinancialYear::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class);
    }

    public function legacySettings(): HasMany
    {
        return $this->hasMany(CompanySetting::class);
    }

    public function numberSeries(): HasMany
    {
        return $this->hasMany(NumberSeries::class);
    }

    public function localizedName(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();

        return $loc === 'hi' && ! empty($this->name_hi) ? $this->name_hi : $this->name;
    }
}
