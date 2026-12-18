<?php

namespace App\Enums;

enum PrintPaperSize: string
{
    case THERMAL_58MM = '58mm';
    case THERMAL_80MM = '80mm';
    case A5 = 'a5';
    case A4 = 'a4';
    case DOT_MATRIX = 'dot_matrix';

    public function label(): string
    {
        return __('m09_m25.paper_' . $this->value);
    }
}
