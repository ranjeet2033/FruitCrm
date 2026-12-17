<?php

namespace App\Enums;

enum ChallanStatus: string
{
    case DRAFT = 'draft';
    case CONFIRMED = 'confirmed';
    case CLOSED = 'closed';

    public function label(): string
    {
        return __('m04.challan_status_' . $this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::DRAFT => 'amber',
            self::CONFIRMED => 'emerald',
            self::CLOSED => 'slate',
        };
    }
}
