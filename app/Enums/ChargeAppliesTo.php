<?php

namespace App\Enums;

enum ChargeAppliesTo: string
{
    case SUPPLIER = 'supplier';
    case CUSTOMER = 'customer';
    case BOTH = 'both';

    public function label(): string
    {
        return match ($this) {
            self::SUPPLIER => __('m03.party_supplier'),
            self::CUSTOMER => __('m03.party_customer'),
            self::BOTH => __('m03.party_both'),
        };
    }
}
