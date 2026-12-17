<?php

namespace App\Enums;

enum DrCr: string
{
    case DR = 'dr';
    case CR = 'cr';

    public function label(): string
    {
        return match ($this) {
            self::DR => __('m03.dr_label'),
            self::CR => __('m03.cr_label'),
        };
    }
}
