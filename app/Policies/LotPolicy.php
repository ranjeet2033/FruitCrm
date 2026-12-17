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
}
