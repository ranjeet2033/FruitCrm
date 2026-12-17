<?php

namespace App\Policies;

class FinancialYearPolicy extends BaseModulePolicy
{
    protected function viewPermission(): string
    {
        return 'settings.view';
    }

    protected function managePermission(): string
    {
        return 'period.lock';
    }
}
