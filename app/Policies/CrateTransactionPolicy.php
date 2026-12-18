<?php

namespace App\Policies;

use App\Models\CrateTransaction;
use App\Models\User;

class CrateTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('crate_transactions.view') || $user->can('crates.view') || $user->can('crates.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('crate_transactions.add') || $user->can('crates.manage');
    }
}
