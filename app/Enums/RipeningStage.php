<?php

namespace App\Enums;

enum RipeningStage: string
{
    case GREEN = 'green';
    case TURNING = 'turning';
    case RIPE = 'ripe';
    case OVER_RIPE = 'over_ripe';

    public function label(): string
    {
        return __('m05.ripening_' . $this->value);
    }
}
