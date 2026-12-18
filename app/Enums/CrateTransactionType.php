<?php

namespace App\Enums;

enum CrateTransactionType: string
{
    case ISSUE = 'issue';
    case RECEIVE = 'receive';
    case RETURN_TO_SUPPLIER = 'return_to_supplier';
    case LOST_CHARGE = 'lost_charge';
    case OWN_PURCHASE = 'own_purchase';
    case OWN_LOSS = 'own_loss';

    public function label(): string
    {
        return __('m10.tx_type_' . $this->value);
    }
}
