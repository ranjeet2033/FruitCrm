<?php

namespace App\Services;

use App\Enums\SettingGroup;
use App\Models\Setting as SettingModel;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Cache;

class SettingService extends BaseService
{
    public function get(
        string $key,
        mixed $default = null,
        ?int $companyId = null,
        ?int $branchId = null
    ): mixed {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $resolvedBranchId = $branchId ?? TenantContext::branchId();

        if ($resolvedCompanyId === null) {
            return $default;
        }

        if ($resolvedBranchId !== null) {
            $branchValue = $this->fetchCachedValue($resolvedCompanyId, $resolvedBranchId, $key);
            if ($branchValue !== '__SETTING_MISSING__') {
                return $branchValue;
            }
        }

        $companyValue = $this->fetchCachedValue($resolvedCompanyId, null, $key);

        return $companyValue !== '__SETTING_MISSING__' ? $companyValue : $default;
    }

    public function set(
        string $key,
        mixed $value,
        SettingGroup|string $group = SettingGroup::GENERAL,
        ?int $companyId = null,
        ?int $branchId = null,
        ?string $label = null,
        ?string $labelHi = null
    ): SettingModel {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $resolvedGroup = $group instanceof SettingGroup ? $group : (SettingGroup::tryFrom($group) ?? SettingGroup::GENERAL);

        return $this->transaction(function () use (
            $resolvedCompanyId,
            $branchId,
            $key,
            $value,
            $resolvedGroup,
            $label,
            $labelHi
        ): SettingModel {
            $setting = SettingModel::withoutGlobalScope('company')->updateOrCreate(
                [
                    'company_id' => $resolvedCompanyId,
                    'branch_id' => $branchId,
                    'key' => $key,
                ],
                [
                    'value' => $value,
                    'group' => $resolvedGroup,
                    'label' => $label,
                    'label_hi' => $labelHi,
                ]
            );

            $this->forgetCache($resolvedCompanyId, $branchId, $key);

            return $setting;
        });
    }

    public function forgetCache(?int $companyId, ?int $branchId, string $key): void
    {
        if ($companyId === null) {
            return;
        }

        Cache::forget($this->cacheKey($companyId, $branchId, $key));
    }

    private function fetchCachedValue(int $companyId, ?int $branchId, string $key): mixed
    {
        $cacheKey = $this->cacheKey($companyId, $branchId, $key);

        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($companyId, $branchId, $key): mixed {
            $record = SettingModel::withoutGlobalScope('company')
                ->where('company_id', $companyId)
                ->when($branchId === null, fn ($q) => $q->whereNull('branch_id'), fn ($q) => $q->where('branch_id', $branchId))
                ->where('key', $key)
                ->first();

            return $record ? $record->value : '__SETTING_MISSING__';
        });
    }

    private function cacheKey(int $companyId, ?int $branchId, string $key): string
    {
        return sprintf('mandi_setting:%d:%s:%s', $companyId, $branchId ?? 'global', $key);
    }
}
