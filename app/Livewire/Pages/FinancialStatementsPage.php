<?php

namespace App\Livewire\Pages;

use App\Exports\ArrayExport;
use App\Models\AccountGroup;
use App\Services\AccountingReportService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('layouts.app')]
class FinancialStatementsPage extends Component
{
    use WithPagination;

    protected string $view = 'livewire.pages.financial-statements';

    #[Url]
    public string $tab = 'trial_balance'; // trial_balance | pnl | balance_sheet | group_summary | outstanding

    public string $asOfDate = '';

    public ?int $groupId = null;

    public string $search = '';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('m12.financial_reports');
    }

    public function getTitle(): string
    {
        return __('m12.financial_reports');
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
        $this->asOfDate = now()->format('Y-m-d');
        $this->groupId = AccountGroup::query()->orderBy('sort_order')->value('id');
    }

    public function updatedTab(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function getPayloadProperty(): array
    {
        $service = app(AccountingReportService::class);

        if ($this->tab === 'outstanding') {
            $rows = collect($service->partyOutstanding($this->asOfDate));
            $needle = mb_strtolower(trim($this->search));
            if ($needle !== '') {
                $rows = $rows->filter(fn (array $r): bool => str_contains(mb_strtolower((string) ($r['name'] ?? '')), $needle)
                    || str_contains(mb_strtolower((string) ($r['code'] ?? '')), $needle)
                    || str_contains(mb_strtolower((string) ($r['mobile'] ?? '')), $needle))->values();
            }

            return [
                'all_rows' => $rows,
                'rows' => $this->paginateCollection($rows, 25),
            ];
        }

        return match ($this->tab) {
            'pnl' => $service->profitAndLoss($this->asOfDate),
            'balance_sheet' => $service->balanceSheet($this->asOfDate),
            'group_summary' => $this->groupId ? $service->groupSummary($this->groupId, $this->asOfDate) : ['accounts' => []],
            default => $service->trialBalance($this->asOfDate),
        };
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
        $payload = $this->payload;
        $rows = [];
        $headers = ['Group / Account', 'Debit', 'Credit'];

        if ($this->tab === 'trial_balance') {
            foreach ($payload['groups'] as $g) {
                $rows[] = [$g['group_name'], $g['group_debit'], $g['group_credit']];
                foreach ($g['accounts'] as $a) {
                    $rows[] = ['  ' . $a['name'], $a['debit'], $a['credit']];
                }
            }
            $rows[] = ['TOTAL', $payload['total_debit'], $payload['total_credit']];
        } elseif ($this->tab === 'pnl') {
            $headers = ['Side', 'Group', 'Amount'];
            foreach ($payload['expenses'] as $r) {
                $rows[] = ['Expense', $r['group_name'], $r['amount']];
            }
            foreach ($payload['incomes'] as $r) {
                $rows[] = ['Income', $r['group_name'], $r['amount']];
            }
            $rows[] = [$payload['is_profit'] ? 'Net Profit' : 'Net Loss', '', $payload['net_profit']];
        } elseif ($this->tab === 'balance_sheet') {
            $headers = ['Side', 'Group', 'Amount'];
            foreach ($payload['liabilities'] as $r) {
                $rows[] = ['Liability / Capital', $r['group_name'], $r['amount']];
            }
            $rows[] = ['Net Profit', '', $payload['net_profit']];
            foreach ($payload['assets'] as $r) {
                $rows[] = ['Asset', $r['group_name'], $r['amount']];
            }
        } elseif ($this->tab === 'group_summary') {
            $headers = ['Account', 'Opening', 'Debit', 'Credit', 'Closing', 'Dr/Cr'];
            foreach ($payload['accounts'] as $r) {
                $rows[] = [$r['name'], $r['opening'], $r['debit'], $r['credit'], $r['closing'], strtoupper($r['closing_dr_cr'])];
            }
        } elseif ($this->tab === 'outstanding') {
            $headers = ['Code', 'Party', 'Type', 'Mobile', 'Balance', 'Dr/Cr'];
            foreach ($payload['all_rows'] as $r) {
                $rows[] = [$r['code'], $r['name'], $r['type'], $r['mobile'], $r['balance'], strtoupper($r['dr_cr'])];
            }
        }

        return Excel::download(new ArrayExport($headers, $rows), $this->tab . '_' . now()->format('Ymd_His') . '.xlsx');
    }

    public function getGroupsProperty()
    {
        return AccountGroup::query()->orderBy('sort_order')->get(['id', 'name']);
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.financial-statements');
    }
}
