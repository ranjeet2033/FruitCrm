<?php

namespace App\Enums;

enum SettingGroup: string
{
    case GENERAL = 'general';
    case COMMISSION = 'commission';
    case MANDI_FEE = 'mandi_fee';
    case TAX = 'tax';
    case SECURITY = 'security';
}
