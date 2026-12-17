<?php

namespace App\Enums;

enum RiskRating: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';

    public function label(): string
    {
        return match ($this) {
            self::A => __('m03.risk_a'),
            self::B => __('m03.risk_b'),
            self::C => __('m03.risk_c'),
        };
    }
}
