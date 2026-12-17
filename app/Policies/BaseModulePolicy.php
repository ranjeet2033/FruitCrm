<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class BaseModulePolicy
{
    abstract protected function viewPermission(): string;

    abstract protected function managePermission(): string;

    public function viewAny(User $user): bool
    {
        return $user->hasRole('Super Admin') || $user->can($this->viewPermission());
    }

    public function view(User $user, Model $model): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Super Admin') || $user->can($this->managePermission());
    }

    public function update(User $user, Model $model): bool
    {
        return $user->hasRole('Super Admin') || $user->can($this->managePermission());
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->hasRole('Super Admin') || $user->can($this->managePermission());
    }
}
