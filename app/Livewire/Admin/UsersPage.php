<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

#[Layout('layouts.app')]
class UsersPage extends Component
{
    use WithPagination;

    public string $search = '';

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
        abort_unless(auth()->user()?->can('users.view'), 403);
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'name', 'email', 'mobile', 'password', 'branch_id']);
        $this->role = 'Sale Operator';
        $this->language = 'en';
        $this->is_active = true;
        $this->must_change_password = true;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $u = User::query()->with('roles')->findOrFail($id);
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
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email' . ($this->editingId ? ',' . $this->editingId : '')],
            'mobile' => ['nullable', 'string', 'max:20'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'role' => ['required', 'string', 'exists:roles,name'],
            'language' => ['required', 'in:en,hi'],
            'is_active' => ['boolean'],
            'must_change_password' => ['boolean'],
            'password' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:6'],
        ];

        $data = $this->validate($rules);

        $payload = [
            'company_id' => current_company_id(),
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

        if ($this->editingId) {
            $user = User::query()->findOrFail($this->editingId);
            $user->update($payload);
            $msg = 'User updated.';
        } else {
            $user = User::query()->create($payload);
            $msg = 'User created.';
        }

        $user->syncRoles([$data['role']]);

        $this->showForm = false;
        $this->editingId = null;
        $this->dispatch('mandi-toast', type: 'success', message: $msg);
    }

    public function toggleActive(int $id): void
    {
        $u = User::query()->findOrFail($id);
        if ($u->id === auth()->id()) {
            $this->dispatch('mandi-toast', type: 'error', message: 'You cannot deactivate your own account.');
            return;
        }
        $u->update(['is_active' => ! (bool) $u->is_active]);
        $this->dispatch('mandi-toast', type: 'success', message: 'User status updated.');
    }

    public function render(): View
    {
        $query = User::query()->with(['roles', 'branch'])
            ->when(current_company_id(), fn ($q, $cid) => $q->where('company_id', $cid));

        if ($this->search !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('mobile', 'like', $term));
        }

        return view('livewire.admin.users-page', [
            'users' => $query->latest('id')->paginate(15),
            'roles' => Role::query()->orderBy('name')->pluck('name'),
            'branches' => Branch::query()->orderBy('name')->get(),
        ]);
    }
}
