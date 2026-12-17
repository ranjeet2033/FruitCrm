<?php

namespace App\Policies;

use App\Models\Lot;
use App\Models\User;

class LotPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('lots.view') || $user->can('inward.view') || $user->can('stock.view');
    }

    public function view(User $user, Lot $lot): bool
    {
        return $this->viewAny($user);
    }

    public function close(User $user, Lot $lot): bool
    {
        return $user->can('lots.edit') || $user->can('stock.manage');
    }

    public function reopen(User $user, Lot $lot): bool
    {
        return $user->can('lots.approve') || $user->can('stock.manage');
    }
}
