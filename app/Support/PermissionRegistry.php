<?php

namespace App\Support;

use App\Enums\ModuleKey;
use App\Enums\PermissionAction;
use Filament\Facades\Filament;
use Illuminate\Support\Str;

class PermissionRegistry
{
    /**
     * @var array<string, string>
     */
    protected static array $customScreens = [];

    public static function registerScreen(string $key, string $label): void
    {
        static::$customScreens[Str::snake($key)] = $label;
    }

    /**
     * @return array<string, string>
     */
    public static function screens(): array
    {
        $screens = [];

        foreach (ModuleKey::cases() as $module) {
            $screens[$module->value] = __($module->translationKey());
        }

        $adminScreens = [
            'companies' => __('m01.company_profile'),
            'branches' => __('app.branch'),
            'financial_years' => __('app.financial_year'),
            'date_locks' => __('m01.date_lock'),
            'number_series' => __('m01.number_series'),
            'challans' => __('m04.challan_register'),
            'lots' => __('m04.lot'),
            'stock_transfers' => __('m05.stock_transfers'),
            'stock_adjustments' => __('m05.stock_adjustments'),
            'crate_transactions' => __('m10.crate_management'),
            'pattis' => __('m07_m08.patti_manager'),
            'print_formats' => __('m09_m25.print_designer'),
            'receipts' => __('m11.fast_receipt'),
            'bad_debt_write_offs' => 'Bad Debt Write-Off',
            'expenses' => __('m17_m18.expense_manager'),
            'payroll_runs' => __('m17_m18.staff_and_labour'),
            'retail_pos' => __('m15.title'),
            'gst_compliance' => __('m19_m20.title'),
            'mandi_fee_enam' => __('m19_m20.mandi_fee_enam'),
            'report_centre' => __('m21.title'),
            'profit_reports' => __('m21.rep_profit_daily'),
            'adjustment_reports' => __('m21.rep_profit_adjustment_margin'),
            'messaging' => __('m23.title'),
            'mobile_pwa' => __('m24.pwa_title'),
            'settings_centre' => __('m26_m28.title'),
            'backups' => __('m26_m28.backup_tab'),
            'multi_branch' => __('m26_m28.branch_tab'),
            'roles' => __('m02.roles_permissions'),
            'audit_logs' => __('m02.audit_logs'),
            'login_histories' => __('m02.login_history'),
        ];

        $screens = array_merge($screens, $adminScreens);

        // Auto-discover Filament resources & custom pages from registered panels.
        try {
            $panel = Filament::getPanel('admin');
            if ($panel) {
                foreach ($panel->getResources() as $resourceClass) {
                    $slug = method_exists($resourceClass, 'getSlug')
                        ? Str::snake(str_replace('-', '_', $resourceClass::getSlug()))
                        : Str::snake(Str::pluralStudly(str_replace('Resource', '', class_basename($resourceClass))));

                    if (! isset($screens[$slug])) {
                        $screens[$slug] = method_exists($resourceClass, 'getNavigationLabel')
                            ? $resourceClass::getNavigationLabel()
                            : Str::headline($slug);
                    }
                }

                foreach ($panel->getPages() as $pageClass) {
                    $base = class_basename($pageClass);
                    if ($base === 'Dashboard') {
                        continue;
                    }
                    $slug = method_exists($pageClass, 'getSlug')
                        ? Str::snake(str_replace('-', '_', $pageClass::getSlug()))
                        : Str::snake(str_replace('Page', '', $base));

                    if (! isset($screens[$slug])) {
                        $screens[$slug] = method_exists($pageClass, 'getNavigationLabel')
                            ? $pageClass::getNavigationLabel()
                            : Str::headline($slug);
                    }
                }
            }
        } catch (\Throwable) {
            // Safe during early CLI bootstrap before Filament panels resolve.
        }

        return array_merge($screens, static::$customScreens);
    }

    /**
     * @return list<PermissionAction>
     */
    public static function actions(): array
    {
        return PermissionAction::cases();
    }

    /**
     * @return list<string>
     */
    public static function specialPermissions(): array
    {
        return [
            'admin.access',
            'period.lock',
            'masters.manage',
            'inward.manage',
            'sales.manage',
            'patti.manage',
            'collection.manage',
            'stock.manage',
            'crates.manage',
            'accounts.manage',
            'expenses.manage',
            'staff.manage',
            'settings.manage',
        ];
    }

    /**
     * @return array<string, array{label: string, permissions: array<string, string>}>
     */
    public static function matrix(): array
    {
        $matrix = [];

        foreach (static::screens() as $screenKey => $label) {
            $perms = [];
            foreach (static::actions() as $action) {
                $perms[$action->value] = "{$screenKey}.{$action->value}";
            }

            $matrix[$screenKey] = [
                'label' => $label,
                'permissions' => $perms,
            ];
        }

        return $matrix;
    }

    /**
     * @return list<string>
     */
    public static function allPermissionNames(): array
    {
        $names = static::specialPermissions();

        foreach (static::matrix() as $screen) {
            foreach ($screen['permissions'] as $permName) {
                $names[] = $permName;
            }
        }

        return array_values(array_unique($names));
    }

    public static function permissionName(string $screen, PermissionAction|string $action): string
    {
        $actionVal = $action instanceof PermissionAction ? $action->value : $action;

        return Str::snake($screen) . '.' . $actionVal;
    }
}
