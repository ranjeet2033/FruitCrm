<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class VoucherPolicy extends BaseModulePolicy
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

    /**
     * Posted accounting vouchers are never hard deleted (AGENTS.md Rule 6).
     */
    public function delete(User $user, Model $model): bool
    {
        return false;
    }
}
