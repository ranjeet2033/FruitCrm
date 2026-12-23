<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\DateLock;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class DateLocksPage extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public string $locked_till_date = '';

    public string $reason = '';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('date_locks.view') || $user->can('settings.view')), 403);
        $this->locked_till_date = now()->toDateString();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        abort_unless(
            $user && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('period.lock') || $user->can('date_locks.manage') || $user->can('settings.manage')),
            403
        );
    }

    public function save(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();
        $data = $this->validate([
            'locked_till_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            DateLock::query()->create([
                'financial_year_id' => current_financial_year_id(),
                'lock_date' => $data['locked_till_date'],
                'locked_till_date' => $data['locked_till_date'],
                'is_locked' => true,
                'reason' => trim((string) ($data['reason'] ?? '')) !== '' ? trim((string) $data['reason']) : 'Manual date lock',
            ]);

            $this->reason = '';
            $this->resetPage();
            $this->dispatch('mandi-toast', type: 'success', message: 'Date lock applied.');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->addError('locked_till_date', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function toggleLock(int $id): void
    {
        $this->authorizeWrite();

        try {
            $dl = DateLock::query()->findOrFail($id);
            $dl->update(['is_locked' => ! (bool) $dl->is_locked]);
            $this->dispatch('mandi-toast', type: 'success', message: 'Date lock status updated.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function render(): View
    {
        $query = DateLock::query()->with('financialYear');

        if (trim($this->search) !== '') {
            $query->where('reason', 'like', '%' . trim($this->search) . '%');
        }

        if ($this->statusFilter === 'locked') {
            $query->where('is_locked', true);
        } elseif ($this->statusFilter === 'unlocked') {
            $query->where('is_locked', false);
        }

        return view('livewire.admin.date-locks-page', [
            'locks' => $query->latest('id')->paginate(15),
        ]);
    }
}
