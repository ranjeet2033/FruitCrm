<?php

namespace App\Policies;

class BranchPolicy extends BaseModulePolicy
{
    protected function screenKey(): ?string
    {
        return 'branches';
    }

    protected function viewPermission(): string
    {
        return 'settings.view';
    }

    protected function managePermission(): string
    {
        return 'settings.manage';
    }
}
