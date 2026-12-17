<?php

namespace App\Enums;

enum LotStatus: string
{
    case OPEN = 'open';
    case CLOSED = 'closed';

    public function label(): string
    {
        return __('m04.lot_status_' . $this->value);
    }
}
