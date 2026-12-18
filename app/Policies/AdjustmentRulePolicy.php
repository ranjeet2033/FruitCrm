<?php

namespace App\Policies;

use App\Models\AdjustmentRule;
use App\Models\User;

class AdjustmentRulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('Owner');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Owner');
    }

    public function update(User $user, AdjustmentRule $rule): bool
    {
        return $user->hasRole('Owner');
    }

    public function delete(User $user, AdjustmentRule $rule): bool
    {
        return $user->hasRole('Owner');
    }
}
