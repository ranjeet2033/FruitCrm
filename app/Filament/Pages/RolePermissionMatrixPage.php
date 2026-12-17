<?php

namespace App\Filament\Pages;

use App\Services\RolePermissionService;
use App\Support\PermissionRegistry;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Spatie\Permission\Models\Role;
use UnitEnum;

class RolePermissionMatrixPage extends Page
{
    protected string $view = 'filament.pages.role-permission-matrix';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-shield-check';

    protected static ?int $navigationSort = 9;

    public ?int $selectedRoleId = null;

    /**
     * @var list<string>
     */
    public array $selectedPermissions = [];

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('m02.roles_permissions');
    }

    public function getTitle(): string
    {
        return __('m02.roles_permissions');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('roles.view') || $user->can('staff.view'));
    }

    public function mount(RolePermissionService $service): void
    {
        $service->syncRegistryPermissions();

        $firstRole = Role::query()->orderBy('name')->first();
        if ($firstRole) {
            $this->selectedRoleId = $firstRole->id;
            $this->loadRolePermissions();
        }
    }

    public function updatedSelectedRoleId(): void
    {
        $this->loadRolePermissions();
    }

    public function loadRolePermissions(): void
    {
        $role = $this->selectedRoleId ? Role::query()->find($this->selectedRoleId) : null;
        $this->selectedPermissions = $role ? $role->permissions()->pluck('name')->values()->all() : [];
    }

    public function syncRegistry(RolePermissionService $service): void
    {
        $service->syncRegistryPermissions();
        Notification::make()->title(__('m02.registry_synced'))->success()->send();
    }

    public function toggleRow(string $screenKey): void
    {
        $matrix = PermissionRegistry::matrix();
        $rowPerms = array_values($matrix[$screenKey]['permissions'] ?? []);
        if ($rowPerms === []) {
            return;
        }

        $allSelected = count(array_intersect($rowPerms, $this->selectedPermissions)) === count($rowPerms);
        if ($allSelected) {
            $this->selectedPermissions = array_values(array_diff($this->selectedPermissions, $rowPerms));
        } else {
            $this->selectedPermissions = array_values(array_unique(array_merge($this->selectedPermissions, $rowPerms)));
        }
    }

    public function savePermissions(RolePermissionService $service): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('roles.update') || $user->can('staff.manage')), 403);

        $role = $this->selectedRoleId ? Role::query()->findOrFail($this->selectedRoleId) : null;
        if (! $role) {
            return;
        }

        $service->updateRolePermissions($role, $this->selectedPermissions);

        Notification::make()
            ->title(__('m02.permissions_saved', ['role' => $role->name]))
            ->success()
            ->send();
    }

    public function getRolesProperty()
    {
        return Role::query()->orderBy('name')->get();
    }

    public function getMatrixProperty(): array
    {
        return PermissionRegistry::matrix();
    }

    public function getActionsProperty(): array
    {
        return PermissionRegistry::actions();
    }
}
