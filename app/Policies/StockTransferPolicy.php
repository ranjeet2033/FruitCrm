<?php

namespace App\Policies;

use App\Models\StockTransfer;
use App\Models\User;

class StockTransferPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('stock_transfers.view') || $user->can('stock.view') || $user->can('stock.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('stock_transfers.add') || $user->can('stock.manage');
    }
}
