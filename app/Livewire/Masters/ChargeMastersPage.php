<?php

declare(strict_types=1);

namespace App\Livewire\Masters;

use App\Models\Account;
use App\Models\ChargeMaster;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ChargeMastersPage extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $name_hindi = '';

    public string $applies_to = 'both';

    public string $basis = 'per_crate';

    public string $value = '0';

    public bool $default_on = true;

    public ?int $account_head_id = null;

    public bool $is_active = true;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('masters.view') || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'name', 'name_hindi', 'account_head_id']);
        $this->applies_to = 'both';
        $this->basis = 'per_crate';
        $this->value = '0';
        $this->default_on = true;
        $this->is_active = true;
        $this->showForm = true;
        $this->dispatch('scroll-to-charge-form');
    }

    public function openEdit(int $id): void
    {
        $c = ChargeMaster::query()->findOrFail($id);
        $this->editingId = $c->id;
        $this->name = (string) $c->name;
        $this->name_hindi = (string) ($c->name_hindi ?? '');
        $this->applies_to = $c->applies_to instanceof \BackedEnum ? (string) $c->applies_to->value : (string) $c->applies_to;
        $this->basis = $c->basis instanceof \BackedEnum ? (string) $c->basis->value : (string) $c->basis;
        $this->value = (string) $c->value;
        $this->default_on = (bool) $c->default_on;
        $this->account_head_id = $c->account_head_id;
        $this->is_active = (bool) $c->is_active;
        $this->showForm = true;
        $this->dispatch('scroll-to-charge-form');
    }

    public function save(): void
    {
        $perm = $this->editingId ? 'masters.update' : 'masters.create';
        abort_unless(auth()->user()?->can('masters.manage') || auth()->user()?->can($perm) || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);

        $this->name = trim($this->name);
        $this->name_hindi = trim($this->name_hindi);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_hindi' => ['nullable', 'string', 'max:120'],
            'applies_to' => ['required', 'in:supplier,customer,both'],
            'basis' => ['required', 'in:per_kg,per_crate,percent_of_amount,fixed'],
            'value' => array_filter([
                'required',
                'numeric',
                'min:0',
                $this->basis === 'percent_of_amount' ? 'max:100' : null,
            ]),
            'default_on' => ['boolean'],
            'account_head_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'is_active' => ['boolean'],
        ], [
            'value.max' => 'Percentage value cannot exceed 100%.',
        ]);

        $data['name_hindi'] = $data['name_hindi'] ?: null;
        $data['account_head_id'] = $data['account_head_id'] ?: null;

        if ($this->editingId) {
            ChargeMaster::query()->findOrFail($this->editingId)->update($data);
            $msg = 'Charge updated.';
        } else {
            ChargeMaster::query()->create($data);
            $msg = 'Charge created.';
        }

        $this->showForm = false;
        $this->editingId = null;
        $this->dispatch('mandi-toast', type: 'success', message: $msg);
    }

    public function toggleActive(int $id): void
    {
        abort_unless(auth()->user()?->can('masters.manage') || auth()->user()?->can('masters.update') || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);

        $c = ChargeMaster::query()->findOrFail($id);
        $c->update(['is_active' => ! (bool) $c->is_active]);
        $this->dispatch('mandi-toast', type: 'success', message: 'Status updated.');
    }

    public function render(): View
    {
        $query = ChargeMaster::query();
        if ($this->search !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('name_hindi', 'like', $term));
        }

        return view('livewire.masters.charge-masters-page', [
            'charges' => $query->latest('id')->paginate(15),
            'accounts' => Account::query()->orderBy('name')->get(),
        ]);
    }
}
