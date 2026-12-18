<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\Branch;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class BranchesPage extends Component
{
    use WithPagination;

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
        abort_unless(auth()->user()?->can('branches.view') || auth()->user()?->can('settings.view'), 403);
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'name', 'name_hi', 'code', 'phone', 'address']);
        $this->is_default = false;
        $this->is_active = true;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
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
        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_hi' => ['nullable', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        if ($data['is_default']) {
            Branch::query()->update(['is_default' => false]);
        }

        if ($this->editingId) {
            Branch::query()->findOrFail($this->editingId)->update($data);
            $msg = 'Branch updated.';
        } else {
            Branch::query()->create($data);
            $msg = 'Branch created.';
        }

        $this->showForm = false;
        $this->editingId = null;
        $this->dispatch('mandi-toast', type: 'success', message: $msg);
    }

    public function render(): View
    {
        return view('livewire.admin.branches-page', [
            'branches' => Branch::query()->latest('id')->paginate(15),
        ]);
    }
}
