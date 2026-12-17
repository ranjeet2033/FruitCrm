<?php

namespace App\Policies;

class CompanyPolicy extends BaseModulePolicy
{
    protected function screenKey(): ?string
    {
        return 'companies';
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
