<?php

namespace App\Enums;

enum ReceiptMode: string
{
    case CASH = 'cash';
    case CHEQUE = 'cheque';
    case UPI = 'upi';
    case BANK = 'bank';

    public function label(): string
    {
        return __('m11.receipt_mode_' . $this->value);
    }
}
