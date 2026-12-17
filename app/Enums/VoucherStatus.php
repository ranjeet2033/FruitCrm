<?php

namespace App\Enums;

enum VoucherStatus: string
{
    case POSTED = 'posted';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::POSTED => __('m12.status_posted'),
            self::CANCELLED => __('m12.status_cancelled'),
        };
    }
}
