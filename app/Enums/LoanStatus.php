<?php

namespace App\Enums;

enum LoanStatus: string
{
    case ACTIVE = 'active';
    case CLOSED = 'closed';
    case WRITTEN_OFF = 'written_off';
}
