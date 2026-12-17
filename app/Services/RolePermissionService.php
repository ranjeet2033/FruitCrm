<?php

namespace App\Services;

use App\Support\PermissionRegistry;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionService extends BaseService
{
    /**
     * Ensure all registry permissions exist in Spatie permissions table.
     *
     * @return list<string>
     */
    public function syncRegistryPermissions(): array
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $all = PermissionRegistry::allPermissionNames();
        foreach ($all as $permissionName) {
            Permission::query()->firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $all;
    }

    /**
     * @param  list<string>  $permissions
     */
    public function updateRolePermissions(Role $role, array $permissions): Role
    {
        return $this->transaction(function () use ($role, $permissions): Role {
            $this->syncRegistryPermissions();

            $old = $role->permissions()->pluck('name')->values()->all();
            $role->syncPermissions($permissions);

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $this->logActivity($role, 'Updated permissions for role ' . $role->name, [
                'old' => ['permissions' => $old],
                'attributes' => ['permissions' => array_values($permissions)],
            ], 'updated');

            return $role;
        });
    }
}
