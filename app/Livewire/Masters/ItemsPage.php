<?php

declare(strict_types=1);

namespace App\Livewire\Masters;

use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Unit;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ItemsPage extends Component
{
    use WithPagination;

    public string $search = '';

    public string $groupFilter = '';

    public string $statusFilter = 'all';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $name_hindi = '';

    public string $code = '';

    public ?int $group_id = null;

    public ?int $base_unit_id = null;

    public string $hsn_code = '';

    public string $gst_percent = '0';

    public string $taxability = 'exempt';

    public string $default_commission_percent = '0';

    public string $default_commission_per_crate = '0';

    public string $default_pack_kg = '20';

    public string $default_tare_kg = '1.5';

    public bool $mandi_fee_applicable = true;

    public bool $is_fruit = false;

    public bool $is_active = true;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('masters.view'), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingGroupFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->reset([
            'editingId', 'name', 'name_hindi', 'code', 'group_id', 'base_unit_id',
            'hsn_code',
        ]);
        $this->gst_percent = '0';
        $this->taxability = 'exempt';
        $this->default_commission_percent = '0';
        $this->default_commission_per_crate = '0';
        $this->default_pack_kg = '20';
        $this->default_tare_kg = '1.5';
        $this->mandi_fee_applicable = true;
        $this->is_fruit = false;
        $this->is_active = true;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $item = Item::query()->findOrFail($id);
        $this->editingId = $item->id;
        $this->name = (string) $item->name;
        $this->name_hindi = (string) ($item->name_hindi ?? '');
        $this->code = (string) ($item->code ?? '');
        $this->group_id = $item->group_id;
        $this->base_unit_id = $item->base_unit_id;
        $this->hsn_code = (string) ($item->hsn_code ?? '');
        $this->gst_percent = (string) ($item->gst_percent ?? 0);
        $this->taxability = $item->taxability instanceof \BackedEnum
            ? (string) $item->taxability->value
            : (string) ($item->taxability ?? 'exempt');
        $this->default_commission_percent = (string) ($item->default_commission_percent ?? 0);
        $this->default_commission_per_crate = (string) ($item->default_commission_per_crate ?? 0);
        $this->default_pack_kg = (string) ($item->default_pack_kg ?? 20);
        $this->default_tare_kg = (string) ($item->default_tare_kg ?? 1.5);
        $this->mandi_fee_applicable = (bool) $item->mandi_fee_applicable;
        $this->is_fruit = (bool) $item->is_fruit;
        $this->is_active = (bool) $item->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_hindi' => ['nullable', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:40'],
            'group_id' => ['nullable', 'integer', 'exists:item_groups,id'],
            'base_unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'hsn_code' => ['nullable', 'string', 'max:20'],
            'gst_percent' => ['required', 'numeric', 'min:0', 'max:28'],
            'taxability' => ['required', 'in:exempt,nil_rated,taxable'],
            'default_commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'default_commission_per_crate' => ['required', 'numeric', 'min:0'],
            'default_pack_kg' => ['required', 'numeric', 'min:0'],
            'default_tare_kg' => ['required', 'numeric', 'min:0'],
            'mandi_fee_applicable' => ['boolean'],
            'is_fruit' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        if ($this->editingId) {
            Item::query()->findOrFail($this->editingId)->update($data);
            $msg = 'Item updated successfully.';
        } else {
            Item::query()->create($data);
            $msg = 'Item created successfully.';
        }

        $this->showForm = false;
        $this->editingId = null;
        $this->dispatch('mandi-toast', type: 'success', message: $msg);
    }

    public function toggleActive(int $id): void
    {
        $item = Item::query()->findOrFail($id);
        $item->update(['is_active' => ! (bool) $item->is_active]);
        $this->dispatch('mandi-toast', type: 'success', message: 'Item status updated.');
    }

    public function render(): View
    {
        $query = Item::query()->with(['group', 'baseUnit']);

        if ($this->search !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)
                ->orWhere('name_hindi', 'like', $term)
                ->orWhere('code', 'like', $term));
        }

        if ($this->groupFilter !== '') {
            $query->where('group_id', (int) $this->groupFilter);
        }

        if ($this->statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        return view('livewire.masters.items-page', [
            'items' => $query->latest('id')->paginate(15),
            'groups' => ItemGroup::query()->orderBy('name')->get(),
            'units' => Unit::query()->orderBy('name')->get(),
        ]);
    }
}
