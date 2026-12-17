<?php

namespace App\Policies;

class RolePolicy extends BaseModulePolicy
{
    protected function screenKey(): ?string
    {
        return 'roles';
    }

    protected function viewPermission(): string
    {
        return 'staff.view';
    }

    protected function managePermission(): string
    {
        return 'staff.manage';
    }
}
