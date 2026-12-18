<?php

namespace App\Policies;

use App\Models\Patti;
use App\Models\User;

class PattiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('pattis.view') || $user->can('patti.view') || $user->can('patti.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('pattis.add') || $user->can('patti.manage');
    }

    public function update(User $user, Patti $patti): bool
    {
        return $user->can('pattis.edit') || $user->can('patti.manage');
    }

    public function approve(User $user, Patti $patti): bool
    {
        return $user->can('pattis.approve') || $user->can('patti.manage');
    }

    public function print(User $user, Patti $patti): bool
    {
        return $user->can('pattis.print') || $this->viewAny($user);
    }
}
