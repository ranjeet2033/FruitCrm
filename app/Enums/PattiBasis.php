<?php

namespace App\Enums;

enum PattiBasis: string
{
    case LOT = 'lot';
    case DAY = 'day';
    case VEHICLE = 'vehicle';

    public function label(): string
    {
        return __('m07_m08.patti_basis_' . $this->value);
    }
}
