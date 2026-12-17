<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AccountGroupPolicy extends BaseModulePolicy
{
    protected function screenKey(): ?string
    {
        return 'accounts';
    }

    protected function viewPermission(): string
    {
        return 'accounts.view';
    }

    protected function managePermission(): string
    {
        return 'accounts.manage';
    }

    public function delete(User $user, Model $model): bool
    {
        if ($model->getAttribute('is_system')) {
            return false;
        }

        return parent::delete($user, $model);
    }
}
