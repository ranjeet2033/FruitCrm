<?php

namespace App\Enums;

enum SalesmanType: string
{
    case SALESMAN = 'salesman';
    case BROKER = 'broker';
    case BOTH = 'both';

    public function label(): string
    {
        return match ($this) {
            self::SALESMAN => __('m03.salesman_only'),
            self::BROKER => __('m03.broker_only'),
            self::BOTH => __('m03.salesman_both'),
        };
    }
}
