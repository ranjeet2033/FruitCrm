<?php

namespace App\Policies;

class SettingPolicy extends BaseModulePolicy
{
    protected function screenKey(): ?string
    {
        return 'settings';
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
