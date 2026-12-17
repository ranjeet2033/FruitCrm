<?php

namespace App\Enums;

enum FinancialYearStatus: string
{
    case OPEN = 'open';
    case CLOSED = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => __('app.status_open'),
            self::CLOSED => __('app.status_closed'),
        };
    }
}
