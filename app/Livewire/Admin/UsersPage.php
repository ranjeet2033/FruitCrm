<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\Branch;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

#[Layout('layouts.app')]
class UsersPage extends Component
{
    use WithPagination;

    public string $search = '';

    public string $roleFilter = '';

    public string $statusFilter = 'all';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $mobile = '';

    public string $password = '';

    public ?int $branch_id = null;

    public string $role = 'Sale Operator';

    public string $language = 'en';

    public bool $is_active = true;

    public bool $must_change_password = false;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('users.view') || $user->can('staff.view')), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetErrorBag();
        $this->reset(['editingId', 'name', 'email', 'mobile', 'password', 'branch_id']);
        $this->role = 'Sale Operator';
        $this->language = 'en';
        $this->is_active = true;
        $this->must_change_password = true;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetErrorBag();
        $cid = TenantContext::companyId();
        $u = User::query()
            ->with('roles')
            ->when($cid, fn ($q) => $q->where('company_id', $cid))
            ->findOrFail($id);
        $this->editingId = $u->id;
        $this->name = (string) $u->name;
        $this->email = (string) $u->email;
        $this->mobile = (string) ($u->mobile ?? '');
        $this->password = '';
        $this->branch_id = $u->branch_id;
        $this->role = (string) ($u->roles->first()?->name ?? 'Sale Operator');
        $this->language = (string) ($u->language ?? 'en');
        $this->is_active = (bool) $u->is_active;
        $this->must_change_password = (bool) ($u->must_change_password ?? false);
        $this->showForm = true;
    }

    public function save(): void
    {
        $actor = auth()->user();
        $perm = $this->editingId ? 'users.update' : 'users.create';
        abort_unless($actor && ($actor->hasAnyRole(['Super Admin', 'Owner']) || $actor->can($perm) || $actor->can('staff.manage')), 403);

        $this->resetErrorBag();
        $cid = TenantContext::companyId();
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email' . ($this->editingId ? ',' . $this->editingId : '')],
            'mobile' => ['nullable', 'string', 'max:20'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where(fn ($q) => $cid ? $q->where('company_id', $cid) : $q)],
            'role' => ['required', 'string', 'exists:roles,name'],
            'language' => ['required', 'in:en,hi,ur'],
            'is_active' => ['boolean'],
            'must_change_password' => ['boolean'],
            'password' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:6'],
        ];

        $data = $this->validate($rules);

        if ($data['role'] === 'Super Admin' && ! $actor->hasRole('Super Admin')) {
            abort(403, 'Only Super Admin can assign the Super Admin role.');
        }

        $payload = [
            'company_id' => $cid,
            'name' => $data['name'],
            'email' => $data['email'],
            'mobile' => $data['mobile'],
            'branch_id' => $data['branch_id'],
            'default_branch_id' => $data['branch_id'],
            'language' => $data['language'],
            'is_active' => $data['is_active'],
            'must_change_password' => $data['must_change_password'],
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        try {
            DB::transaction(function () use ($payload, $data, $cid): void {
                if ($this->editingId) {
                    $user = User::query()
                        ->when($cid, fn ($q) => $q->where('company_id', $cid))
                        ->findOrFail($this->editingId);
                    $user->update($payload);
                } else {
                    $user = User::query()->create($payload);
                }

                $user->syncRoles([$data['role']]);
            });

            $msg = $this->editingId ? 'User updated.' : 'User created.';
            $this->showForm = false;
            $this->editingId = null;
            $this->dispatch('mandi-toast', type: 'success', message: $msg);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->addError('save', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function toggleActive(int $id): void
    {
        $actor = auth()->user();
        abort_unless($actor && ($actor->hasAnyRole(['Super Admin', 'Owner']) || $actor->can('users.update') || $actor->can('staff.manage')), 403);

        try {
            $cid = TenantContext::companyId();
            $u = User::query()
                ->when($cid, fn ($q) => $q->where('company_id', $cid))
                ->findOrFail($id);
            if ($u->id === auth()->id()) {
                $this->dispatch('mandi-toast', type: 'error', message: 'You cannot deactivate your own account.');

                return;
            }
            $u->update(['is_active' => ! (bool) $u->is_active]);
            $this->dispatch('mandi-toast', type: 'success', message: 'User status updated.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function render(): View
    {
        $cid = TenantContext::companyId();
        $query = User::query()->with(['roles', 'branch'])
            ->when($cid, fn ($q) => $q->where('company_id', $cid));

        if (trim($this->search) !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('mobile', 'like', $term));
        }

        if ($this->roleFilter !== '') {
            $roleName = $this->roleFilter;
            $query->whereHas('roles', fn ($q) => $q->where('name', $roleName));
        }

        if ($this->statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        return view('livewire.admin.users-page', [
            'users' => $query->latest('id')->paginate(15),
            'roles' => Role::query()->orderBy('name')->pluck('name'),
            'branches' => Branch::query()->orderBy('name')->get(),
        ]);
    }
}
