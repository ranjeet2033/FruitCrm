<?php

namespace App\Enums;

enum UnitType: string
{
    case WEIGHT = 'weight';
    case COUNT = 'count';
    case CRATE = 'crate';

    public function label(): string
    {
        return match ($this) {
            self::WEIGHT => __('m03.unit_weight'),
            self::COUNT => __('m03.unit_count'),
            self::CRATE => __('m03.unit_crate'),
        };
    }
}
