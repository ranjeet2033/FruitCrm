<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\Branch;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class BranchesPage extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $name_hi = '';

    public string $code = '';

    public string $phone = '';

    public string $address = '';

    public bool $is_default = false;

    public bool $is_active = true;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('branches.view') || $user->can('settings.view')), 403);
    }

    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && (
                $user->hasAnyRole(['Super Admin', 'Owner'])
                || $user->can('branches.create')
                || $user->can('branches.edit')
                || $user->can('branches.manage')
                || $user->can('settings.manage')
            ),
            403
        );
    }

    public function updatedSearch(): void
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
        $this->reset(['editingId', 'name', 'name_hi', 'code', 'phone', 'address']);
        $this->is_default = false;
        $this->is_active = true;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetErrorBag();
        $b = Branch::query()->findOrFail($id);
        $this->editingId = $b->id;
        $this->name = (string) $b->name;
        $this->name_hi = (string) ($b->name_hi ?? '');
        $this->code = (string) ($b->code ?? '');
        $this->phone = (string) ($b->phone ?? '');
        $this->address = (string) ($b->address ?? '');
        $this->is_default = (bool) $b->is_default;
        $this->is_active = (bool) $b->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();
        $companyId = TenantContext::companyId();

        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_hi' => ['nullable', 'string', 'max:120'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('branches', 'code')
                    ->where(fn ($q) => $q->where('company_id', $companyId))
                    ->ignore($this->editingId),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        if ($data['is_default'] && ! $data['is_active']) {
            $this->addError('is_active', 'Default branch must remain active.');

            return;
        }

        try {
            DB::transaction(function () use ($data): void {
                if ($data['is_default']) {
                    Branch::query()->update(['is_default' => false, 'is_main' => false]);
                }

                $data['is_main'] = $data['is_default'];

                if ($this->editingId) {
                    Branch::query()->findOrFail($this->editingId)->update($data);
                } else {
                    Branch::query()->create($data);
                }
            });

            $msg = $this->editingId ? 'Branch updated.' : 'Branch created.';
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
        $this->authorizeWrite();

        try {
            $branch = Branch::query()->findOrFail($id);
            if ($branch->is_default && $branch->is_active) {
                $this->dispatch('mandi-toast', type: 'error', message: 'Cannot deactivate the default branch.');

                return;
            }
            $branch->update(['is_active' => ! $branch->is_active]);
            $this->dispatch('mandi-toast', type: 'success', message: $branch->is_active ? 'Branch activated.' : 'Branch deactivated.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function render(): View
    {
        $query = Branch::query();

        if (trim($this->search) !== '') {
            $q = '%' . trim($this->search) . '%';
            $query->where(function ($sub) use ($q): void {
                $sub->where('name', 'like', $q)
                    ->orWhere('name_hi', 'like', $q)
                    ->orWhere('code', 'like', $q)
                    ->orWhere('phone', 'like', $q);
            });
        }

        if ($this->statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        return view('livewire.admin.branches-page', [
            'branches' => $query->orderByDesc('is_default')->latest('id')->paginate(15),
        ]);
    }
}
