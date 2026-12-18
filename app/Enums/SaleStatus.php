<?php

namespace App\Enums;

enum SaleStatus: string
{
    case ACTIVE = 'active';
    case HELD = 'held';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return __('m06.sale_status_' . $this->value);
    }
}
