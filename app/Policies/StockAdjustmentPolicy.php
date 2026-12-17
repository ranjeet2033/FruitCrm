<?php

namespace App\Policies;

use App\Models\StockAdjustment;
use App\Models\User;

class StockAdjustmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('stock_adjustments.view') || $user->can('stock.view') || $user->can('stock.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('stock_adjustments.add') || $user->can('stock.manage');
    }

    public function approve(User $user, StockAdjustment $adjustment): bool
    {
        return $user->can('stock_adjustments.approve') || $user->can('stock.manage');
    }
}
