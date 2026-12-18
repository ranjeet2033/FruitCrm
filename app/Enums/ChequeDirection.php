<?php

namespace App\Enums;

enum ChequeDirection: string
{
    case RECEIVED = 'received';
    case ISSUED = 'issued';
}
