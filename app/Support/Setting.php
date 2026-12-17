<?php

namespace App\Support;

use App\Enums\SettingGroup;
use App\Models\Setting as SettingModel;
use App\Services\SettingService;

class Setting
{
    public static function get(
        string $key,
        mixed $default = null,
        ?int $companyId = null,
        ?int $branchId = null
    ): mixed {
        return app(SettingService::class)->get($key, $default, $companyId, $branchId);
    }

    public static function set(
        string $key,
        mixed $value,
        SettingGroup|string $group = SettingGroup::GENERAL,
        ?int $companyId = null,
        ?int $branchId = null,
        ?string $label = null,
        ?string $labelHi = null
    ): SettingModel {
        return app(SettingService::class)->set($key, $value, $group, $companyId, $branchId, $label, $labelHi);
    }
}
