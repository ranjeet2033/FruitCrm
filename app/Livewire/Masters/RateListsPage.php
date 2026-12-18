<?php

declare(strict_types=1);

namespace App\Livewire\Masters;

use App\Models\Item;
use App\Models\RateList;
use App\Models\RateListItem;
use Illuminate\Contracts\View\View;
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
        abort_unless(auth()->user()?->can('masters.view'), 403);
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'name', 'description']);
        $this->is_active = true;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $r = RateList::query()->findOrFail($id);
        $this->editingId = $r->id;
        $this->name = (string) $r->name;
        $this->description = (string) ($r->description ?? '');
        $this->is_active = (bool) $r->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        if ($this->editingId) {
            RateList::query()->findOrFail($this->editingId)->update($data);
            $msg = 'Rate list updated.';
        } else {
            RateList::query()->create($data);
            $msg = 'Rate list created.';
        }

        $this->showForm = false;
        $this->editingId = null;
        $this->dispatch('mandi-toast', type: 'success', message: $msg);
    }

    public function selectList(int $id): void
    {
        $this->selectedListId = $id;
        $this->reset(['item_id', 'item_rate']);
    }

    public function saveItemRate(): void
    {
        if (! $this->selectedListId) {
            return;
        }

        $data = $this->validate([
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'item_rate' => ['required', 'numeric', 'min:0'],
        ]);

        RateListItem::query()->updateOrCreate(
            ['rate_list_id' => $this->selectedListId, 'item_id' => $data['item_id']],
            ['rate' => $data['item_rate']]
        );

        $this->reset(['item_id', 'item_rate']);
        $this->dispatch('mandi-toast', type: 'success', message: 'Item rate saved.');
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
