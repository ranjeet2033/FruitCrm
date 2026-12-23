<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\NumberSeries;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class NumberSeriesPage extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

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
        $user = auth()->user();
        abort_unless($user && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('number_series.view') || $user->can('settings.view')), 403);
    }

    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && (
                $user->hasAnyRole(['Super Admin', 'Owner'])
                || $user->can('number_series.create')
                || $user->can('number_series.edit')
                || $user->can('number_series.manage')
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
        $this->reset(['editingId', 'doc_type', 'prefix']);
        $this->next_no = 1;
        $this->padding = 4;
        $this->reset_yearly = true;
        $this->is_active = true;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetErrorBag();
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
        $this->authorizeWrite();
        $this->resetErrorBag();
        $companyId = TenantContext::companyId();
        $data = $this->validate([
            'doc_type' => [
                'required',
                'string',
                'max:50',
                Rule::unique('number_series', 'doc_type')
                    ->where(fn ($q) => $q->where('company_id', $companyId))
                    ->ignore($this->editingId),
            ],
            'prefix' => ['nullable', 'string', 'max:20'],
            'next_no' => ['required', 'integer', 'min:1'],
            'padding' => ['required', 'integer', 'min:1', 'max:10'],
            'reset_yearly' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        try {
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
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->addError('doc_type', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeWrite();

        try {
            $ns = NumberSeries::query()->findOrFail($id);
            $ns->update(['is_active' => ! (bool) $ns->is_active]);
            $this->dispatch('mandi-toast', type: 'success', message: $ns->is_active ? 'Series activated.' : 'Series deactivated.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function render(): View
    {
        $query = NumberSeries::query();

        if (trim($this->search) !== '') {
            $q = '%' . trim($this->search) . '%';
            $query->where(function ($sub) use ($q): void {
                $sub->where('doc_type', 'like', $q)
                    ->orWhere('prefix', 'like', $q);
            });
        }

        if ($this->statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        return view('livewire.admin.number-series-page', [
            'series' => $query->orderBy('doc_type')->paginate(20),
        ]);
    }
}
