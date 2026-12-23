<?php

namespace App\Livewire\Pages;

use App\Exports\ArrayExport;
use App\Models\Account;
use App\Models\Party;
use App\Services\AccountingReportService;
use App\Support\TenantContext;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('layouts.app')]
class AccountLedgerReportPage extends Component
{
    use WithPagination;

    protected string $view = 'livewire.pages.account-ledger-report';

    #[Url]
    public string $mode = 'account'; // account | party

    #[Url]
    public ?int $accountId = null;

    #[Url]
    public ?int $partyId = null;

    public string $fromDate = '';

    public string $toDate = '';

    public string $search = '';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('m12.ledger_and_party_statement');
    }

    public function getTitle(): string
    {
        return __('m12.ledger_and_party_statement');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('accounts.view') || $user->can('reports.view'));
    }

    public function mount(): void
    {
        $cid = TenantContext::companyId();
        $this->fromDate = now()->startOfMonth()->format('Y-m-d');
        $this->toDate = now()->format('Y-m-d');

        if (! $this->accountId) {
            $this->accountId = Account::query()->where('company_id', $cid)->orderBy('name')->value('id');
        }
        if (! $this->partyId) {
            $this->partyId = Party::query()->where('company_id', $cid)->orderBy('name')->value('id');
        }
    }

    public function updatedMode(): void
    {
        $this->resetPage();
    }

    public function updatedAccountId(): void
    {
        $this->resetPage();
    }

    public function updatedPartyId(): void
    {
        $this->resetPage();
    }

    public function updatedFromDate(): void
    {
        $this->resetPage();
    }

    public function updatedToDate(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function getReportProperty(): ?array
    {
        $service = app(AccountingReportService::class);
        $report = null;

        if ($this->mode === 'party' && $this->partyId) {
            $report = $service->partyStatement($this->partyId, $this->fromDate, $this->toDate);
        } elseif ($this->mode === 'account' && $this->accountId) {
            $report = $service->ledgerStatement($this->accountId, $this->fromDate, $this->toDate);
        }

        if (! $report) {
            return null;
        }

        $entries = collect($report['entries'] ?? []);
        $needle = mb_strtolower(trim($this->search));
        if ($needle !== '') {
            $entries = $entries->filter(fn (array $e): bool => str_contains(mb_strtolower((string) ($e['voucher_no'] ?? '')), $needle)
                || str_contains(mb_strtolower((string) ($e['narration'] ?? '')), $needle)
                || str_contains(mb_strtolower((string) ($e['type'] ?? '')), $needle))->values();
        }

        $debitTotal = '0.00';
        $creditTotal = '0.00';
        foreach ($entries as $e) {
            $debitTotal = bcadd($debitTotal, number_format((float) ($e['debit'] ?? 0), 2, '.', ''), 2);
            $creditTotal = bcadd($creditTotal, number_format((float) ($e['credit'] ?? 0), 2, '.', ''), 2);
        }

        $report['all_entries'] = $entries;
        $report['paginated_entries'] = $this->paginateCollection($entries, 25);
        $report['total_debit'] = $debitTotal;
        $report['total_credit'] = $creditTotal;

        return $report;
    }

    protected function paginateCollection(Collection $items, int $perPage = 25): LengthAwarePaginator
    {
        $page = $this->getPage();

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'page']
        );
    }

    public function exportExcel()
    {
        $report = $this->report;
        if (! $report) {
            return null;
        }

        $rows = [];
        foreach ($report['entries'] as $entry) {
            $rows[] = [
                $entry['date'],
                $entry['voucher_no'],
                $entry['type'],
                $entry['narration'],
                $entry['debit'],
                $entry['credit'],
                $entry['running_balance'] . ' ' . strtoupper($entry['running_dr_cr']),
            ];
        }

        return Excel::download(
            new ArrayExport(['Date', 'Voucher No', 'Type', 'Narration', 'Debit', 'Credit', 'Balance'], $rows),
            'ledger_statement_' . now()->format('Ymd_His') . '.xlsx'
        );
    }

    public function getAccountsProperty()
    {
        return Account::query()->where('company_id', TenantContext::companyId())->orderBy('name')->get(['id', 'name', 'code']);
    }

    public function getPartiesProperty()
    {
        return Party::query()->where('company_id', TenantContext::companyId())->orderBy('name')->get(['id', 'name', 'code']);
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.account-ledger-report');
    }
}
