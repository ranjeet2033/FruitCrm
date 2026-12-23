<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.app')]
class AuditLogsPage extends Component
{
    use WithPagination;

    public string $search = '';

    public string $userId = '';

    public string $event = '';

    public string $fromDate = '';

    public string $toDate = '';

    public ?int $inspectedLogId = null;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('audit_logs.view') || $user->can('settings.view')), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingUserId(): void
    {
        $this->resetPage();
    }

    public function updatingEvent(): void
    {
        $this->resetPage();
    }

    public function updatingFromDate(): void
    {
        $this->resetPage();
    }

    public function updatingToDate(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'userId', 'event', 'fromDate', 'toDate']);
        $this->resetPage();
    }

    public function inspectLog(int $id): void
    {
        $this->inspectedLogId = $id;
    }

    public function closeInspect(): void
    {
        $this->inspectedLogId = null;
    }

    public function exportCsv(): StreamedResponse
    {
        $rows = $this->buildQuery()->limit(2000)->get();

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date Time', 'User', 'Module', 'Subject ID', 'Event', 'Description', 'Properties']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->created_at?->format('d-m-Y H:i:s'),
                    $row->causer?->name ?? 'System',
                    class_basename((string) $row->subject_type),
                    $row->subject_id,
                    $row->event,
                    $row->description,
                    json_encode($row->properties?->toArray() ?? [], JSON_UNESCAPED_UNICODE),
                ]);
            }
            fclose($out);
        }, 'audit-logs-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function buildQuery()
    {
        $cid = TenantContext::companyId();
        $query = Activity::query()
            ->with('causer')
            ->when($cid, fn ($q) => $q->where('company_id', $cid))
            ->latest('id');

        if (trim($this->search) !== '') {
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

        if ($this->fromDate !== '') {
            $query->whereDate('created_at', '>=', $this->fromDate);
        }

        if ($this->toDate !== '') {
            $query->whereDate('created_at', '<=', $this->toDate);
        }

        return $query;
    }

    public function render(): View
    {
        $cid = TenantContext::companyId();
        $inspectedLog = $this->inspectedLogId
            ? Activity::query()->with('causer')->find($this->inspectedLogId)
            : null;

        return view('livewire.admin.audit-logs-page', [
            'logs' => $this->buildQuery()->paginate(20),
            'users' => User::query()
                ->when($cid, fn ($q) => $q->where('company_id', $cid))
                ->orderBy('name')
                ->get(['id', 'name']),
            'inspectedLog' => $inspectedLog,
        ]);
    }
}
