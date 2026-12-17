<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class BaseModulePolicy
{
    abstract protected function viewPermission(): string;

    abstract protected function managePermission(): string;

    protected function screenKey(): ?string
    {
        return null;
    }

    protected function canAction(User $user, string $action, string $fallbackPermission): bool
    {
        if ($user->hasAnyRole(['Super Admin', 'Owner'])) {
            return true;
        }

        $screen = $this->screenKey();
        if ($screen !== null && $user->can("{$screen}.{$action}")) {
            return true;
        }

        return $user->can($fallbackPermission);
    }

    public function viewAny(User $user): bool
    {
        return $this->canAction($user, 'view', $this->viewPermission());
    }

    public function view(User $user, Model $model): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->canAction($user, 'create', $this->managePermission());
    }

    public function update(User $user, Model $model): bool
    {
        return $this->canAction($user, 'update', $this->managePermission());
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->canAction($user, 'delete', $this->managePermission());
    }
}
