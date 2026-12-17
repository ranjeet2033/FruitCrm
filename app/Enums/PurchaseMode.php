<?php

namespace App\Enums;

enum PurchaseMode: string
{
    case COMMISSION = 'commission';
    case OUTRIGHT = 'outright';
    case OWN = 'own';

    public function label(): string
    {
        return __('m04.purchase_mode_' . $this->value);
    }
}
