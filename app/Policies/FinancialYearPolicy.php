<?php

namespace App\Policies;

class FinancialYearPolicy extends BaseModulePolicy
{
    protected function screenKey(): ?string
    {
        return 'financial_years';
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
