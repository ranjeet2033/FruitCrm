<?php

namespace App\Enums;

enum StockTransferStatus: string
{
    case TRANSFERRED = 'transferred';
    case PROCEEDS_RECEIVED = 'proceeds_received';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return __('m05.transfer_status_' . $this->value);
    }
}
