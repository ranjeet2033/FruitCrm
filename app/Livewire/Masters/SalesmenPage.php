<?php

declare(strict_types=1);

namespace App\Livewire\Masters;

use App\Models\Salesman;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class SalesmenPage extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $type = 'salesman';

    public string $name = '';

    public string $mobile = '';

    public string $commission_percent = '0';

    public ?int $user_id = null;

    public bool $is_active = true;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('masters.view'), 403);
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'name', 'mobile', 'user_id']);
        $this->type = 'salesman';
        $this->commission_percent = '0';
        $this->is_active = true;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $s = Salesman::query()->findOrFail($id);
        $this->editingId = $s->id;
        $this->type = (string) ($s->type ?? 'salesman');
        $this->name = (string) $s->name;
        $this->mobile = (string) ($s->mobile ?? '');
        $this->commission_percent = (string) ($s->commission_percent ?? 0);
        $this->user_id = $s->user_id;
        $this->is_active = (bool) $s->is_active;
        $this->showForm = true;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function save(): void
    {
        $perm = $this->editingId ? 'masters.update' : 'masters.create';
        abort_unless(auth()->user()?->can('masters.manage') || auth()->user()?->can($perm) || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);

        $data = $this->validate([
            'type' => ['required', 'in:salesman,broker'],
            'name' => ['required', 'string', 'max:120'],
            'mobile' => ['nullable', 'regex:/^[0-9+\-\s().]{10,20}$/'],
            'commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'user_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('users', 'id')->where(fn ($q) => \App\Support\TenantContext::companyId() ? $q->where('company_id', \App\Support\TenantContext::companyId()) : $q)],
            'is_active' => ['boolean'],
        ], [
            'mobile.regex' => 'Enter a valid 10 to 15 digit mobile number.',
        ]);

        if ($this->editingId) {
            Salesman::query()->findOrFail($this->editingId)->update($data);
            $msg = 'Salesman / Broker updated.';
        } else {
            Salesman::query()->create($data);
            $msg = 'Salesman / Broker created.';
        }

        $this->showForm = false;
        $this->editingId = null;
        $this->dispatch('mandi-toast', type: 'success', message: $msg);
    }

    public function toggleActive(int $id): void
    {
        abort_unless(auth()->user()?->can('masters.manage') || auth()->user()?->can('masters.update') || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);

        $s = Salesman::query()->findOrFail($id);
        $s->update(['is_active' => ! (bool) $s->is_active]);
        $this->dispatch('mandi-toast', type: 'success', message: 'Status updated.');
    }

    public function render(): View
    {
        $query = Salesman::query()->with('user');
        if ($this->search !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('mobile', 'like', $term));
        }

        $cid = \App\Support\TenantContext::companyId();

        return view('livewire.masters.salesmen-page', [
            'salesmen' => $query->latest('id')->paginate(15),
            'users' => User::query()
                ->when($cid, fn ($q) => $q->where('company_id', $cid))
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ]);
    }
}
