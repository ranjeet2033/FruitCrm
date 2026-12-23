<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\LoginHistory;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.app')]
class LoginHistoriesPage extends Component
{
    use WithPagination;

    public string $search = '';

    public string $userId = '';

    public string $status = '';

    public string $fromDate = '';

    public string $toDate = '';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('login_histories.view') || $user->can('audit_logs.view') || $user->can('settings.view')), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingUserId(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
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
        $this->reset(['search', 'userId', 'status', 'fromDate', 'toDate']);
        $this->resetPage();
    }

    public function exportCsv(): StreamedResponse
    {
        $rows = $this->buildQuery()->limit(2000)->get();

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Logged In At', 'User', 'Email', 'IP Address', 'Status', 'Device / User Agent']);
            foreach ($rows as $h) {
                fputcsv($out, [
                    ($h->logged_in_at ?? $h->created_at)?->format('d-m-Y H:i:s'),
                    $h->user?->name ?? '-',
                    $h->user?->email ?? '-',
                    $h->ip_address ?? '-',
                    $h->status ?? 'success',
                    $h->user_agent ?? '-',
                ]);
            }
            fclose($out);
        }, 'login-histories-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function buildQuery()
    {
        $cid = TenantContext::companyId();
        $query = LoginHistory::query()->with('user')->latest('id');

        if ($cid) {
            $query->whereHas('user', fn ($u) => $u->where('company_id', $cid));
        }

        if (trim($this->search) !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(fn ($q) => $q->where('ip_address', 'like', $term)
                ->orWhere('user_agent', 'like', $term)
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term)));
        }

        if ($this->userId !== '') {
            $query->where('user_id', (int) $this->userId);
        }

        if ($this->status !== '') {
            $query->where('status', $this->status);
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

        return view('livewire.admin.login-histories-page', [
            'histories' => $this->buildQuery()->paginate(20),
            'users' => User::query()
                ->when($cid, fn ($q) => $q->where('company_id', $cid))
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }
}
