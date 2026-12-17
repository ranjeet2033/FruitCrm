<?php

namespace App\Policies;

class DayClosePolicy extends BaseModulePolicy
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
}
