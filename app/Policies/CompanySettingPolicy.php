<?php

namespace App\Policies;

class CompanySettingPolicy extends BaseModulePolicy
{
    protected function viewPermission(): string
    {
        return 'settings.view';
    }

    protected function managePermission(): string
    {
        return 'settings.manage';
    }
}
