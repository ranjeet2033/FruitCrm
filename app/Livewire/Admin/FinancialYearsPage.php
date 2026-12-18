<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\FinancialYear;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class FinancialYearsPage extends Component
{
    use WithPagination;

    public bool $showForm = false;

    public string $name = '';

    public string $start_date = '';

    public string $end_date = '';

    public bool $is_current = false;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('financial_years.view') || auth()->user()?->can('settings.view'), 403);
        $this->start_date = now()->format('Y-04-01');
        $this->end_date = now()->addYear()->format('Y-03-31');
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:30'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_current' => ['boolean'],
        ]);

        if ($data['is_current']) {
            FinancialYear::query()->update(['is_current' => false]);
        }

        FinancialYear::query()->create([
            'name' => $data['name'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'is_current' => $data['is_current'],
            'status' => 'open',
            'is_closed' => false,
            'is_locked' => false,
        ]);

        $this->showForm = false;
        $this->name = '';
        $this->dispatch('mandi-toast', type: 'success', message: 'Financial year created.');
    }

    public function makeCurrent(int $id): void
    {
        FinancialYear::query()->update(['is_current' => false]);
        $fy = FinancialYear::query()->findOrFail($id);
        $fy->update(['is_current' => true]);
        session(['current_financial_year_id' => $fy->id]);
        $this->dispatch('mandi-toast', type: 'success', message: "Switched current FY to {$fy->name}.");
    }

    public function toggleLock(int $id): void
    {
        $fy = FinancialYear::query()->findOrFail($id);
        $fy->update(['is_locked' => ! (bool) $fy->is_locked]);
        $this->dispatch('mandi-toast', type: 'success', message: 'Financial year lock updated.');
    }

    public function render(): View
    {
        return view('livewire.admin.financial-years-page', [
            'years' => FinancialYear::query()->orderByDesc('start_date')->paginate(15),
        ]);
    }
}
