<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;

class SalePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('sales.view') || $user->can('sales.manage');
    }

    public function view(User $user, Sale $sale): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('sales.add') || $user->can('sales.manage');
    }

    public function update(User $user, Sale $sale): bool
    {
        return $user->can('sales.edit') || $user->can('sales.manage');
    }

    public function delete(User $user, Sale $sale): bool
    {
        return $user->can('sales.delete') || $user->can('sales.manage');
    }

    public function print(User $user, Sale $sale): bool
    {
        return $user->can('sales.print') || $this->viewAny($user);
    }
}
