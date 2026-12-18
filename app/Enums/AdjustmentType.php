<?php

namespace App\Enums;

enum AdjustmentType: string
{
    case RATE = 'rate';
    case WEIGHT = 'weight';

    public function label(): string
    {
        return __('m07_m08.adj_type_' . $this->value);
    }
}
