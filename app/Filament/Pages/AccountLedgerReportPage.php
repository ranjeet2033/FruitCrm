<?php

namespace App\Filament\Pages;

use App\Exports\ArrayExport;
use App\Models\Account;
use App\Models\Party;
use App\Services\AccountingReportService;
use BackedEnum;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
use Maatwebsite\Excel\Facades\Excel;
use UnitEnum;

class AccountLedgerReportPage extends Page
{
    protected string $view = 'filament.pages.account-ledger-report';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-document-magnifying-glass';

    protected static ?int $navigationSort = 5;

    #[Url]
    public string $mode = 'account'; // account | party

    #[Url]
    public ?int $accountId = null;

    #[Url]
    public ?int $partyId = null;

    public string $fromDate = '';

    public string $toDate = '';

    public static function getNavigationGroup(): string | UnitEnum | null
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

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('accounts.view') || $user->can('reports.view'));
    }

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->format('Y-m-d');
        $this->toDate = now()->format('Y-m-d');

        if (! $this->accountId) {
            $this->accountId = Account::query()->orderBy('name')->value('id');
        }
        if (! $this->partyId) {
            $this->partyId = Party::query()->orderBy('name')->value('id');
        }
    }

    public function getReportProperty(): ?array
    {
        $service = app(AccountingReportService::class);

        if ($this->mode === 'party' && $this->partyId) {
            return $service->partyStatement($this->partyId, $this->fromDate, $this->toDate);
        }

        if ($this->mode === 'account' && $this->accountId) {
            return $service->ledgerStatement($this->accountId, $this->fromDate, $this->toDate);
        }

        return null;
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
        return Account::query()->orderBy('name')->get(['id', 'name', 'code']);
    }

    public function getPartiesProperty()
    {
        return Party::query()->orderBy('name')->get(['id', 'name', 'code']);
    }
}
