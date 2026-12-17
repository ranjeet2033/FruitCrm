<?php

namespace App\Policies;

class UserPolicy extends BaseModulePolicy
{
    protected function viewPermission(): string
    {
        return 'staff.view';
    }

    protected function managePermission(): string
    {
        return 'staff.manage';
    }
}
