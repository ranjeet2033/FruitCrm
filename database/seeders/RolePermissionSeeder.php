<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'admin.access',
            'period.lock',
            'dashboard.view',
            'masters.view',
            'masters.manage',
            'inward.view',
            'inward.manage',
            'sales.view',
            'sales.manage',
            'patti.view',
            'patti.manage',
            'collection.view',
            'collection.manage',
            'stock.view',
            'stock.manage',
            'crates.view',
            'crates.manage',
            'accounts.view',
            'accounts.manage',
            'expenses.view',
            'expenses.manage',
            'reports.view',
            'staff.view',
            'staff.manage',
            'settings.view',
            'settings.manage',
        ];

        foreach ($permissions as $permissionName) {
            Permission::query()->firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $superAdmin = Role::query()->firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $owner = Role::query()->firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $munim = Role::query()->firstOrCreate(['name' => 'Munim', 'guard_name' => 'web']);
        $accountant = Role::query()->firstOrCreate(['name' => 'Accountant', 'guard_name' => 'web']);

        $superAdmin->syncPermissions($permissions);
        $owner->syncPermissions($permissions);

        $munim->syncPermissions([
            'dashboard.view',
            'masters.view',
            'inward.view',
            'inward.manage',
            'sales.view',
            'sales.manage',
            'patti.view',
            'patti.manage',
            'collection.view',
            'collection.manage',
            'stock.view',
            'crates.view',
            'crates.manage',
            'reports.view',
        ]);

        $accountant->syncPermissions([
            'admin.access',
            'dashboard.view',
            'masters.view',
            'inward.view',
            'sales.view',
            'patti.view',
            'collection.view',
            'accounts.view',
            'accounts.manage',
            'expenses.view',
            'expenses.manage',
            'reports.view',
            'settings.view',
        ]);
    }
}
