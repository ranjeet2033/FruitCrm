<?php

namespace App\Livewire\Pages;

use App\Services\RolePermissionService;
use App\Support\PermissionRegistry;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;
#[Layout('layouts.app')]
class RolePermissionMatrixPage extends Component
{
    protected string $view = 'livewire.pages.role-permission-matrix';

    public ?int $selectedRoleId = null;

    public string $screenSearch = '';

    /**
     * @var list<string>
     */
    public array $selectedPermissions = [];

    public static function getNavigationGroup(): ?string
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

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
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
        try {
            $service->syncRegistryPermissions();
            $this->dispatch('mandi-toast', type: 'success', message: __('m02.registry_synced'));
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function selectAllPermissions(): void
    {
        $all = [];
        foreach (PermissionRegistry::matrix() as $row) {
            foreach ($row['permissions'] ?? [] as $perm) {
                $all[] = $perm;
            }
        }
        $this->selectedPermissions = array_values(array_unique($all));
    }

    public function clearAllPermissions(): void
    {
        $this->selectedPermissions = [];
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

        try {
            $role = $this->selectedRoleId ? Role::query()->findOrFail($this->selectedRoleId) : null;
            if (! $role) {
                return;
            }

            $service->updateRolePermissions($role, $this->selectedPermissions);

            $this->dispatch('mandi-toast', type: 'success', message: __('m02.permissions_saved', ['role' => $role->name]));
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function getRolesProperty()
    {
        return Role::query()->orderBy('name')->get();
    }

    public function getMatrixProperty(): array
    {
        $matrix = PermissionRegistry::matrix();
        $q = mb_strtolower(trim($this->screenSearch));
        if ($q === '') {
            return $matrix;
        }

        return array_filter($matrix, function (array $row, string $key) use ($q): bool {
            return str_contains(mb_strtolower($key . ' ' . ($row['label'] ?? '')), $q);
        }, ARRAY_FILTER_USE_BOTH);
    }

    public function getActionsProperty(): array
    {
        return PermissionRegistry::actions();
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.role-permission-matrix');
    }
}
