<?php

namespace App\Enums;

enum FreightPaidBy: string
{
    case MANDI_CASH = 'mandi_cash';
    case SUPPLIER = 'supplier';
    case TO_PAY = 'to_pay';

    public function label(): string
    {
        return __('m04.freight_paid_by_' . $this->value);
    }
}
