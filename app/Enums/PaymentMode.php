<?php

namespace App\Enums;

enum PaymentMode: string
{
    case CASH = 'cash';
    case CREDIT = 'credit';
    case UPI = 'upi';
    case MIXED = 'mixed';

    public function label(): string
    {
        return __('m06.payment_mode_' . $this->value);
    }
}
