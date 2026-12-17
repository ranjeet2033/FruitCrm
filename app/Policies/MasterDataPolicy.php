<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MasterDataPolicy extends BaseModulePolicy
{
    protected function screenKey(): ?string
    {
        return 'masters';
    }

    protected function viewPermission(): string
    {
        return 'masters.view';
    }

    protected function managePermission(): string
    {
        return 'masters.manage';
    }

    /**
     * Masters use "Inactive" instead of hard deletion (AGENTS.md / M03 rule).
     */
    public function delete(User $user, Model $model): bool
    {
        return false;
    }
}
