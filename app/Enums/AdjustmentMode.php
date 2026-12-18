<?php

namespace App\Enums;

enum AdjustmentMode: string
{
    case FIXED_PER_KG = 'fixed_per_kg';
    case FIXED_PER_CRATE = 'fixed_per_crate';
    case PERCENT = 'percent';
    case MANUAL = 'manual';

    public function label(): string
    {
        return __('m07_m08.adj_mode_' . $this->value);
    }
}
