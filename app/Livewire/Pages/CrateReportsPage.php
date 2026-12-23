<?php

namespace App\Livewire\Pages;

use App\Enums\CrateTransactionType;
use App\Models\CrateTransaction;
use App\Models\Party;
use App\Services\CrateService;
use App\Support\TenantContext;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class CrateReportsPage extends Component
{
    use WithPagination;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected string $view = 'livewire.pages.crate-reports';

    public string $activeTab = 'balances';

    public ?int $selectedPartyId = null;

    public string $fromDate = '';

    public string $toDate = '';

    public string $search = '';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.inventory');
    }

    public static function getNavigationLabel(): string
    {
        return __('m10.crate_reports');
    }

    public function getTitle(): string
    {
        return __('m10.crate_reports');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && (
            $user->hasAnyRole(['Super Admin', 'Owner'])
            || $user->can('crate_transactions.view')
            || $user->can('crates.view')
            || $user->can('crates.manage')
        );
    }

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function updatedActiveTab(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedPartyId(): void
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

    public function viewPartyLedger(int $partyId): void
    {
        $this->selectedPartyId = $partyId;
        $this->activeTab = 'ledger';
        $this->resetPage();
    }

    protected function paginateCollection(Collection $items, int $perPage = 20): LengthAwarePaginator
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

    public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $svc = app(CrateService::class);
        $cid = TenantContext::companyId();
        $tab = $this->activeTab;

        return response()->streamDownload(function () use ($svc, $cid, $tab): void {
            $out = fopen('php://output', 'w');
            if ($tab === 'balances') {
                fputcsv($out, ['Party Code', 'Party Name', 'Issued', 'Received', 'Balance', 'Age (Days)']);
                foreach ($svc->getPartyBalancesWithAgeing() as $b) {
                    fputcsv($out, [$b['party_code'], $b['party_name'], $b['issued'], $b['received'], $b['balance'], $b['age_days']]);
                }
            } elseif ($tab === 'ledger' && $this->selectedPartyId) {
                fputcsv($out, ['Date', 'Type', 'Crate Type', 'Issued', 'Received', 'Running Balance']);
                foreach ($svc->getPartyCrateLedger($this->selectedPartyId, $this->fromDate, $this->toDate) as $row) {
                    fputcsv($out, [dmy($row['date']), $row['type'], $row['crate_type'], $row['issued'], $row['received'], $row['balance']]);
                }
            } elseif ($tab === 'movement') {
                fputcsv($out, ['Date', 'Party', 'Crate Type', 'Transaction Type', 'Received', 'Issued']);
                $rows = CrateTransaction::query()->where('company_id', $cid)->with(['party', 'crateType'])->whereDate('date', '>=', $this->fromDate)->whereDate('date', '<=', $this->toDate)->orderByDesc('date')->get();
                foreach ($rows as $row) {
                    fputcsv($out, [dmy($row->date), $row->party?->name ?? 'Own', $row->crateType?->name, $row->transaction_type?->label(), $row->received, $row->issued]);
                }
            } elseif ($tab === 'lost') {
                fputcsv($out, ['Date', 'Party', 'Crate Type', 'Qty', 'Charge Amount']);
                $rows = CrateTransaction::query()->where('company_id', $cid)->with(['party', 'crateType'])->whereIn('transaction_type', [CrateTransactionType::LOST_CHARGE->value, CrateTransactionType::OWN_LOSS->value])->orderByDesc('date')->get();
                foreach ($rows as $row) {
                    fputcsv($out, [dmy($row->date), $row->party?->name ?? 'Own', $row->crateType?->name, max((float) $row->received, (float) $row->issued), $row->charge_amount]);
                }
            }
            fclose($out);
        }, 'crate-report-' . $tab . '-' . now()->format('Ymd') . '.csv');
    }

    protected function getViewData(): array
    {
        $svc = app(CrateService::class);
        $cid = TenantContext::companyId();
        $needle = mb_strtolower(trim($this->search));

        $balancesRaw = collect();
        if ($this->activeTab === 'balances') {
            $balancesRaw = $svc->getPartyBalancesWithAgeing();
            if ($needle !== '') {
                $balancesRaw = $balancesRaw->filter(fn ($b) => str_contains(mb_strtolower((string) ($b['party_name'] ?? '')), $needle)
                    || str_contains(mb_strtolower((string) ($b['party_code'] ?? '')), $needle))->values();
            }
        }

        $ledgerRaw = $this->activeTab === 'ledger' && $this->selectedPartyId
            ? $svc->getPartyCrateLedger($this->selectedPartyId, $this->fromDate, $this->toDate)
            : collect();

        $movement = $this->activeTab === 'movement'
            ? CrateTransaction::query()
                ->where('company_id', $cid)
                ->with(['party', 'crateType'])
                ->whereDate('date', '>=', $this->fromDate)
                ->whereDate('date', '<=', $this->toDate)
                ->when($needle !== '', function ($q) use ($needle): void {
                    $s = '%' . $needle . '%';
                    $q->where(fn ($sub) => $sub->whereHas('party', fn ($pq) => $pq->where('name', 'like', $s)->orWhere('code', 'like', $s))
                        ->orWhereHas('crateType', fn ($cq) => $cq->where('name', 'like', $s)));
                })
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->paginate(20, ['*'], 'movementPage')
            : collect();

        $lost = $this->activeTab === 'lost'
            ? CrateTransaction::query()
                ->where('company_id', $cid)
                ->with(['party', 'crateType'])
                ->whereIn('transaction_type', [CrateTransactionType::LOST_CHARGE->value, CrateTransactionType::OWN_LOSS->value])
                ->when($needle !== '', function ($q) use ($needle): void {
                    $s = '%' . $needle . '%';
                    $q->where(fn ($sub) => $sub->whereHas('party', fn ($pq) => $pq->where('name', 'like', $s)->orWhere('code', 'like', $s))
                        ->orWhereHas('crateType', fn ($cq) => $cq->where('name', 'like', $s)));
                })
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->paginate(20, ['*'], 'lostPage')
            : collect();

        return [
            'parties' => Party::query()->where('company_id', $cid)->where('is_active', true)->orderBy('name')->get(),
            'balances' => $this->activeTab === 'balances' ? $this->paginateCollection($balancesRaw) : collect(),
            'balancesTotals' => [
                'issued' => $balancesRaw->sum('issued'),
                'received' => $balancesRaw->sum('received'),
                'balance' => $balancesRaw->sum('balance'),
            ],
            'ledger' => $this->activeTab === 'ledger' ? $this->paginateCollection($ledgerRaw) : collect(),
            'whatsappUrl' => $this->activeTab === 'ledger' && $this->selectedPartyId ? $svc->getWhatsAppShareLink($this->selectedPartyId) : null,
            'movement' => $movement,
            'lost' => $lost,
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.crate-reports', $this->getViewData());
    }
}
