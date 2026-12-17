<?php

namespace App\Filament\Pages;

use App\Exports\ArrayExport;
use App\Models\AccountGroup;
use App\Services\AccountingReportService;
use BackedEnum;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
use Maatwebsite\Excel\Facades\Excel;
use UnitEnum;

class FinancialStatementsPage extends Page
{
    protected string $view = 'filament.pages.financial-statements';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?int $navigationSort = 7;

    #[Url]
    public string $tab = 'trial_balance'; // trial_balance | pnl | balance_sheet | group_summary | outstanding

    public string $asOfDate = '';

    public ?int $groupId = null;

    public static function getNavigationGroup(): string | UnitEnum | null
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

    public function getPayloadProperty(): array
    {
        $service = app(AccountingReportService::class);

        return match ($this->tab) {
            'pnl' => $service->profitAndLoss($this->asOfDate),
            'balance_sheet' => $service->balanceSheet($this->asOfDate),
            'group_summary' => $this->groupId ? $service->groupSummary($this->groupId, $this->asOfDate) : ['accounts' => []],
            'outstanding' => ['rows' => $service->partyOutstanding($this->asOfDate)],
            default => $service->trialBalance($this->asOfDate),
        };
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
        } elseif ($this->tab === 'outstanding') {
            $headers = ['Code', 'Party', 'Type', 'Mobile', 'Balance', 'Dr/Cr'];
            foreach ($payload['rows'] as $r) {
                $rows[] = [$r['code'], $r['name'], $r['type'], $r['mobile'], $r['balance'], strtoupper($r['dr_cr'])];
            }
        }

        return Excel::download(new ArrayExport($headers, $rows), $this->tab . '_' . now()->format('Ymd_His') . '.xlsx');
    }

    public function getGroupsProperty()
    {
        return AccountGroup::query()->orderBy('sort_order')->get(['id', 'name']);
    }
}
