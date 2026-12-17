<?php

namespace App\Policies;

class NumberSeriesPolicy extends BaseModulePolicy
{
    protected function screenKey(): ?string
    {
        return 'number_series';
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
