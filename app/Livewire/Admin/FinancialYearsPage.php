<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\FinancialYear;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class FinancialYearsPage extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $start_date = '';

    public string $end_date = '';

    public bool $is_current = false;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('financial_years.view') || $user->can('settings.view')), 403);
        $this->start_date = now()->format('Y-04-01');
        $this->end_date = now()->addYear()->format('Y-03-31');
    }

    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && (
                $user->hasAnyRole(['Super Admin', 'Owner'])
                || $user->can('financial_years.create')
                || $user->can('financial_years.edit')
                || $user->can('financial_years.manage')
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
        $this->editingId = null;
        $this->name = '';
        $this->start_date = now()->format('Y-04-01');
        $this->end_date = now()->addYear()->format('Y-03-31');
        $this->is_current = false;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetErrorBag();
        $fy = FinancialYear::query()->findOrFail($id);
        $this->editingId = $fy->id;
        $this->name = (string) $fy->name;
        $this->start_date = $fy->start_date?->format('Y-m-d') ?? '';
        $this->end_date = $fy->end_date?->format('Y-m-d') ?? '';
        $this->is_current = (bool) $fy->is_current;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();
        $companyId = TenantContext::companyId();

        $data = $this->validate([
            'name' => [
                'required',
                'string',
                'max:30',
                Rule::unique('financial_years', 'name')
                    ->where(fn ($q) => $q->where('company_id', $companyId))
                    ->ignore($this->editingId),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_current' => ['boolean'],
        ]);

        $overlap = FinancialYear::query()
            ->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))
            ->whereDate('start_date', '<=', $data['end_date'])
            ->whereDate('end_date', '>=', $data['start_date'])
            ->exists();

        if ($overlap) {
            $this->addError('start_date', __('m01.fy_overlap_error'));

            return;
        }

        try {
            DB::transaction(function () use ($data): void {
                if ($data['is_current']) {
                    FinancialYear::query()->update(['is_current' => false]);
                }

                if ($this->editingId) {
                    $fy = FinancialYear::query()->findOrFail($this->editingId);
                    $fy->update([
                        'name' => $data['name'],
                        'start_date' => $data['start_date'],
                        'end_date' => $data['end_date'],
                        'is_current' => $data['is_current'],
                    ]);
                    if ($data['is_current']) {
                        session(['current_financial_year_id' => $fy->id]);
                    }
                } else {
                    $fy = FinancialYear::query()->create([
                        'name' => $data['name'],
                        'start_date' => $data['start_date'],
                        'end_date' => $data['end_date'],
                        'is_current' => $data['is_current'],
                        'status' => 'open',
                        'is_closed' => false,
                        'is_locked' => false,
                    ]);
                    if ($data['is_current']) {
                        session(['current_financial_year_id' => $fy->id]);
                    }
                }
            });

            $msg = $this->editingId ? 'Financial year updated.' : 'Financial year created.';
            $this->showForm = false;
            $this->editingId = null;
            $this->name = '';
            $this->dispatch('mandi-toast', type: 'success', message: $msg);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->addError('save', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function makeCurrent(int $id): void
    {
        $this->authorizeWrite();

        try {
            $fy = DB::transaction(function () use ($id): FinancialYear {
                FinancialYear::query()->update(['is_current' => false]);
                $fy = FinancialYear::query()->findOrFail($id);
                $fy->update(['is_current' => true]);

                return $fy;
            });

            session(['current_financial_year_id' => $fy->id]);
            $this->dispatch('mandi-toast', type: 'success', message: "Switched current FY to {$fy->name}.");
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function toggleLock(int $id): void
    {
        $this->authorizeWrite();

        try {
            $fy = FinancialYear::query()->findOrFail($id);
            $fy->update(['is_locked' => ! (bool) $fy->is_locked]);
            $this->dispatch('mandi-toast', type: 'success', message: 'Financial year lock updated.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function render(): View
    {
        $query = FinancialYear::query();

        if (trim($this->search) !== '') {
            $query->where('name', 'like', '%' . trim($this->search) . '%');
        }

        if ($this->statusFilter === 'open') {
            $query->where('is_locked', false)->where('is_closed', false);
        } elseif ($this->statusFilter === 'locked') {
            $query->where('is_locked', true);
        } elseif ($this->statusFilter === 'closed') {
            $query->where('is_closed', true);
        }

        return view('livewire.admin.financial-years-page', [
            'years' => $query->orderByDesc('start_date')->paginate(15),
        ]);
    }
}
