<?php

namespace App\Enums;

enum LotStatus: string
{
    case OPEN = 'open';
    case AT_OTHER_MANDI = 'at_other_mandi';
    case CLOSED = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::AT_OTHER_MANDI => __('m05.lot_status_at_other_mandi'),
            default => __('m04.lot_status_' . $this->value),
        };
    }
}
