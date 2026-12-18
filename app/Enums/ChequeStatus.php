<?php

namespace App\Enums;

enum ChequeStatus: string
{
    case RECEIVED = 'received';
    case DEPOSITED = 'deposited';
    case CLEARED = 'cleared';
    case BOUNCED = 'bounced';
    case RETURNED = 'returned';
    case ISSUED = 'issued';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return __('m13_m14.cheque_status_' . $this->value);
    }
}
