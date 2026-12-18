<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\DateLock;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class DateLocksPage extends Component
{
    use WithPagination;

    public string $locked_till_date = '';

    public string $reason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('date_locks.view') || auth()->user()?->can('settings.view'), 403);
        $this->locked_till_date = now()->toDateString();
    }

    public function save(): void
    {
        $data = $this->validate([
            'locked_till_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        DateLock::query()->create([
            'financial_year_id' => current_financial_year_id(),
            'lock_date' => $data['locked_till_date'],
            'locked_till_date' => $data['locked_till_date'],
            'is_locked' => true,
            'reason' => $data['reason'] ?: 'Manual date lock',
        ]);

        $this->reason = '';
        $this->dispatch('mandi-toast', type: 'success', message: 'Date lock applied.');
    }

    public function toggleLock(int $id): void
    {
        $dl = DateLock::query()->findOrFail($id);
        $dl->update(['is_locked' => ! (bool) $dl->is_locked]);
        $this->dispatch('mandi-toast', type: 'success', message: 'Date lock status updated.');
    }

    public function render(): View
    {
        return view('livewire.admin.date-locks-page', [
            'locks' => DateLock::query()->latest('id')->paginate(15),
        ]);
    }
}
