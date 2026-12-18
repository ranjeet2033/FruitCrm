<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

#[Layout('layouts.app')]
class AuditLogsPage extends Component
{
    use WithPagination;

    public string $search = '';

    public string $userId = '';

    public string $event = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('audit_logs.view'), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $query = Activity::query()->with('causer')->latest('id');

        if ($this->search !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(fn ($q) => $q->where('description', 'like', $term)
                ->orWhere('subject_type', 'like', $term)
                ->orWhere('log_name', 'like', $term));
        }

        if ($this->userId !== '') {
            $query->where('causer_id', (int) $this->userId);
        }

        if ($this->event !== '') {
            $query->where('event', $this->event);
        }

        return view('livewire.admin.audit-logs-page', [
            'logs' => $query->paginate(20),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
