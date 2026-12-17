<?php

namespace App\Enums;

enum StockTransferType: string
{
    case STORE_TO_STORE = 'store_to_store';
    case OTHER_MANDI = 'other_mandi';

    public function label(): string
    {
        return __('m05.transfer_type_' . $this->value);
    }
}
