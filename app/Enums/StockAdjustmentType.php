<?php

namespace App\Enums;

enum StockAdjustmentType: string
{
    case DAMAGE = 'damage';
    case SHORTAGE = 'shortage';
    case WEIGHT_LOSS = 'weight_loss';
    case SAMPLE_GIFT = 'sample_gift';
    case PHYSICAL_VARIANCE = 'physical_variance';

    public function label(): string
    {
        return __('m05.adj_type_' . $this->value);
    }
}
