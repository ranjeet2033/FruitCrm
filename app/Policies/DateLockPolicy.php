<?php

namespace App\Policies;

class DateLockPolicy extends BaseModulePolicy
{
    protected function screenKey(): ?string
    {
        return 'date_locks';
    }

    protected function viewPermission(): string
    {
        return 'settings.view';
    }

    protected function managePermission(): string
    {
        return 'period.lock';
    }
}
