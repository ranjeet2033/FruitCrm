<?php

namespace App\Enums;

enum PattiStatus: string
{
    case DRAFT = 'draft';
    case APPROVED = 'approved';
    case FINAL = 'final';
    case PAID = 'paid';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return __('m07_m08.patti_status_' . $this->value);
    }
}
