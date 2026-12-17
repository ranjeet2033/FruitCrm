<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class LoginHistoryPolicy extends BaseModulePolicy
{
    protected function screenKey(): ?string
    {
        return 'login_histories';
    }

    protected function viewPermission(): string
    {
        return 'staff.view';
    }

    protected function managePermission(): string
    {
        return 'staff.manage';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $model): bool
    {
        return false;
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }
}
