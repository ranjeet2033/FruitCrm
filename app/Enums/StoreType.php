<?php

namespace App\Enums;

enum StoreType: string
{
    case GODOWN = 'godown';
    case SHOP = 'shop';
    case MANDI = 'mandi';

    public function label(): string
    {
        return match ($this) {
            self::GODOWN => __('m03.store_godown'),
            self::SHOP => __('m03.store_shop'),
            self::MANDI => __('m03.store_mandi'),
        };
    }
}
