<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\NumberSeries;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class NumberSeriesPage extends Component
{
    use WithPagination;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $doc_type = '';

    public string $prefix = '';

    public int $next_no = 1;

    public int $padding = 4;

    public bool $reset_yearly = true;

    public bool $is_active = true;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('number_series.view') || auth()->user()?->can('settings.view'), 403);
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'doc_type', 'prefix']);
        $this->next_no = 1;
        $this->padding = 4;
        $this->reset_yearly = true;
        $this->is_active = true;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $ns = NumberSeries::query()->findOrFail($id);
        $this->editingId = $ns->id;
        $this->doc_type = (string) $ns->doc_type;
        $this->prefix = (string) ($ns->prefix ?? '');
        $this->next_no = (int) $ns->next_no;
        $this->padding = (int) $ns->padding;
        $this->reset_yearly = (bool) $ns->reset_yearly;
        $this->is_active = (bool) $ns->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'doc_type' => ['required', 'string', 'max:50'],
            'prefix' => ['nullable', 'string', 'max:20'],
            'next_no' => ['required', 'integer', 'min:1'],
            'padding' => ['required', 'integer', 'min:1', 'max:10'],
            'reset_yearly' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        if ($this->editingId) {
            NumberSeries::query()->findOrFail($this->editingId)->update($data);
            $msg = 'Number series updated.';
        } else {
            NumberSeries::query()->create($data);
            $msg = 'Number series created.';
        }

        $this->showForm = false;
        $this->editingId = null;
        $this->dispatch('mandi-toast', type: 'success', message: $msg);
    }

    public function render(): View
    {
        return view('livewire.admin.number-series-page', [
            'series' => NumberSeries::query()->orderBy('doc_type')->paginate(20),
        ]);
    }
}
