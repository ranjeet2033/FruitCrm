<?php

declare(strict_types=1);

namespace App\Livewire\Masters;

use App\Models\Item;
use App\Models\RateList;
use App\Models\RateListItem;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class RateListsPage extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    public bool $is_active = true;

    public ?int $selectedListId = null;

    public ?int $item_id = null;

    public string $item_rate = '';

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
        $this->reset(['editingId', 'name', 'description']);
        $this->is_active = true;
        $this->showForm = true;
        $this->dispatch('scroll-to-ratelist-form');
    }

    public function openEdit(int $id): void
    {
        $r = RateList::query()->findOrFail($id);
        $this->editingId = $r->id;
        $this->name = (string) $r->name;
        $this->description = (string) ($r->description ?? '');
        $this->is_active = (bool) $r->is_active;
        $this->showForm = true;
        $this->dispatch('scroll-to-ratelist-form');
    }

    public function save(): void
    {
        $perm = $this->editingId ? 'masters.update' : 'masters.create';
        abort_unless(auth()->user()?->can('masters.manage') || auth()->user()?->can($perm) || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);

        $this->name = trim($this->name);
        $this->description = trim($this->description);

        $companyId = TenantContext::companyId();
        $uniqueName = Rule::unique('rate_lists', 'name')
            ->where(fn ($q) => $companyId ? $q->where('company_id', $companyId) : $q);
        if ($this->editingId) {
            $uniqueName->ignore($this->editingId);
        }

        $data = $this->validate([
            'name' => ['required', 'string', 'max:120', $uniqueName],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ], [
            'name.unique' => 'A rate list with this name already exists.',
        ]);

        $data['description'] = $data['description'] ?: null;

        if ($this->editingId) {
            RateList::query()->findOrFail($this->editingId)->update($data);
            $msg = 'Rate list updated.';
        } else {
            $created = RateList::query()->create($data);
            $this->selectedListId = $created->id;
            $msg = 'Rate list created.';
        }

        $this->showForm = false;
        $this->editingId = null;
        $this->dispatch('mandi-toast', type: 'success', message: $msg);
    }

    public function toggleActive(int $id): void
    {
        abort_unless(auth()->user()?->can('masters.manage') || auth()->user()?->can('masters.update') || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);

        $r = RateList::query()->findOrFail($id);
        $r->update(['is_active' => ! (bool) $r->is_active]);
        $this->dispatch('mandi-toast', type: 'success', message: 'Status updated.');
    }

    public function selectList(int $id): void
    {
        $this->selectedListId = $id;
        $this->reset(['item_id', 'item_rate']);
    }

    public function saveItemRate(): void
    {
        abort_unless(auth()->user()?->can('masters.manage') || auth()->user()?->can('masters.update') || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);

        if (! $this->selectedListId) {
            return;
        }

        $data = $this->validate([
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'item_rate' => ['required', 'numeric', 'min:0'],
        ], [
            'item_id.required' => 'Please select an item.',
            'item_rate.required' => 'Please enter a rate.',
        ]);

        $existing = RateListItem::withTrashed()
            ->where('rate_list_id', $this->selectedListId)
            ->where('item_id', $data['item_id'])
            ->first();

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            $existing->update(['rate' => $data['item_rate']]);
        } else {
            RateListItem::query()->create([
                'rate_list_id' => $this->selectedListId,
                'item_id' => $data['item_id'],
                'rate' => $data['item_rate'],
            ]);
        }

        $this->reset(['item_id', 'item_rate']);
        $this->dispatch('mandi-toast', type: 'success', message: 'Item rate saved.');
    }

    public function editItemRate(int $itemId, string $rate): void
    {
        $this->item_id = $itemId;
        $this->item_rate = $rate;
    }

    public function removeItemRate(int $rateListItemId): void
    {
        abort_unless(auth()->user()?->can('masters.manage') || auth()->user()?->can('masters.update') || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);

        RateListItem::query()->where('rate_list_id', $this->selectedListId)->whereKey($rateListItemId)->delete();
        $this->dispatch('mandi-toast', type: 'success', message: 'Item rate removed.');
    }

    public function render(): View
    {
        $query = RateList::query()->withCount('items');
        if ($this->search !== '') {
            $query->where('name', 'like', '%' . trim($this->search) . '%');
        }

        $selectedList = $this->selectedListId
            ? RateList::query()->with('items.item')->find($this->selectedListId)
            : null;

        return view('livewire.masters.rate-lists-page', [
            'rateLists' => $query->latest('id')->paginate(15),
            'selectedList' => $selectedList,
            'allItems' => Item::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
