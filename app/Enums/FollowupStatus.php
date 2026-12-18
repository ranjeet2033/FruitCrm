<?php

namespace App\Enums;

enum FollowupStatus: string
{
    case PENDING = 'pending';
    case COMPLETED = 'completed';
    case BROKEN = 'broken';

    public function label(): string
    {
        return __('m11.followup_status_' . $this->value);
    }
}
