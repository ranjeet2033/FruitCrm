<?php

namespace Database\Seeders;

use App\Services\RolePermissionService;
use App\Support\PermissionRegistry;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $allPermissions = app(RolePermissionService::class)->syncRegistryPermissions();

        $expandScreens = function (array $screens, array $actions = ['view', 'create', 'update', 'delete', 'print', 'export', 'approve']): array {
            $perms = [];
            foreach ($screens as $screen) {
                foreach ($actions as $action) {
                    $perms[] = PermissionRegistry::permissionName($screen, $action);
                }
            }

            return $perms;
        };

        $rolesMap = [
            'Super Admin' => $allPermissions,
            'Owner' => $allPermissions,
            'Manager' => array_merge(
                ['admin.access', 'period.lock', 'masters.manage', 'inward.manage', 'sales.manage', 'patti.manage', 'collection.manage', 'stock.manage', 'crates.manage', 'accounts.manage', 'expenses.manage', 'staff.manage', 'settings.manage'],
                $expandScreens(['dashboard', 'masters', 'inward', 'sales', 'patti', 'collection', 'stock', 'crates', 'accounts', 'expenses', 'payroll_runs', 'reports', 'report_centre', 'retail_pos', 'gst_compliance', 'mandi_fee_enam', 'messaging', 'staff', 'branches', 'financial_years', 'date_locks', 'number_series']),
                $expandScreens(['companies', 'settings', 'audit_logs', 'login_histories'], ['view', 'print', 'export'])
            ),
            'Accountant' => array_merge(
                ['admin.access', 'accounts.manage', 'expenses.manage', 'patti.manage'],
                $expandScreens(['dashboard', 'patti', 'accounts', 'expenses', 'payroll_runs', 'reports', 'report_centre', 'gst_compliance', 'mandi_fee_enam']),
                $expandScreens(['masters', 'inward', 'sales', 'collection', 'financial_years', 'date_locks', 'audit_logs', 'settings'], ['view', 'print', 'export']),
                ['collection.approve']
            ),
            'Sale Operator' => array_merge(
                ['sales.manage', 'crates.manage'],
                $expandScreens(['dashboard', 'sales', 'reports']),
                $expandScreens(['crates'], ['view', 'create', 'update', 'print']),
                $expandScreens(['masters', 'stock'], ['view'])
            ),
            'Gate Operator' => array_merge(
                ['inward.manage', 'crates.manage'],
                $expandScreens(['dashboard'], ['view']),
                $expandScreens(['inward', 'crates'], ['view', 'create', 'update', 'print']),
                $expandScreens(['stock'], ['view'])
            ),
            'Collection Agent' => array_merge(
                ['collection.manage'],
                $expandScreens(['dashboard'], ['view']),
                $expandScreens(['collection'], ['view', 'create', 'update', 'print']),
                $expandScreens(['masters', 'reports'], ['view', 'print'])
            ),
            'Salesman' => array_merge(
                ['sales.manage', 'collection.manage'],
                $expandScreens(['dashboard', 'masters', 'stock'], ['view']),
                $expandScreens(['sales', 'collection'], ['view', 'create', 'print'])
            ),
            'Munim' => array_merge(
                ['inward.manage', 'sales.manage', 'patti.manage', 'collection.manage', 'crates.manage'],
                $expandScreens(['dashboard', 'masters', 'stock', 'reports'], ['view', 'print']),
                $expandScreens(['inward', 'sales', 'patti', 'collection', 'crates'], ['view', 'create', 'update', 'print'])
            ),
        ];

        foreach ($rolesMap as $roleName => $permissions) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $validPermissions = array_values(array_intersect(array_unique($permissions), $allPermissions));
            $role->syncPermissions($validPermissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
