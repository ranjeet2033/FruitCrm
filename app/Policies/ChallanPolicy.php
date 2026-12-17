<?php

namespace App\Policies;

use App\Models\Challan;
use App\Models\User;

class ChallanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('challans.view') || $user->can('inward.view') || $user->can('inward.manage');
    }

    public function view(User $user, Challan $challan): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('challans.add') || $user->can('inward.manage');
    }

    public function update(User $user, Challan $challan): bool
    {
        return $user->can('challans.edit') || $user->can('inward.manage');
    }

    public function delete(User $user, Challan $challan): bool
    {
        return $user->can('challans.delete') || $user->can('inward.manage');
    }

    public function print(User $user, Challan $challan): bool
    {
        return $user->can('challans.print') || $this->viewAny($user);
    }
}
