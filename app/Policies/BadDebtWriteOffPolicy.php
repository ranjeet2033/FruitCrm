<?php

namespace App\Policies;

use App\Models\BadDebtWriteOff;
use App\Models\User;

class BadDebtWriteOffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('bad_debt_write_offs.view') || $user->can('collection.manage');
    }

    public function approve(User $user, BadDebtWriteOff $writeOff): bool
    {
        return $user->hasRole('Owner') || $user->can('bad_debt_write_offs.approve');
    }
}
