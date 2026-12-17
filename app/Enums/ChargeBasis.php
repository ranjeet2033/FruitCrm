<?php

namespace App\Enums;

enum ChargeBasis: string
{
    case PER_KG = 'per_kg';
    case PER_CRATE = 'per_crate';
    case PERCENT_OF_AMOUNT = 'percent_of_amount';
    case FIXED = 'fixed';

    public function label(): string
    {
        return match ($this) {
            self::PER_KG => __('m03.basis_per_kg'),
            self::PER_CRATE => __('m03.basis_per_crate'),
            self::PERCENT_OF_AMOUNT => __('m03.basis_percent'),
            self::FIXED => __('m03.basis_fixed'),
        };
    }
}
