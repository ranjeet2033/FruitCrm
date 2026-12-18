<?php

namespace App\Filament\Pages;

use App\Enums\PartyType;
use App\Models\Bank;
use App\Models\BankStatementLine;
use App\Models\Cheque;
use App\Models\Party;
use App\Services\ChequeAndBankService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ChequeAndBankPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-library';

    protected static ?int $navigationSort = 16;

    protected string $view = 'filament.pages.cheque-and-bank';

    public string $activeTab = 'cheques';

    public string $direction = 'received';

    public ?int $partyId = null;

    public ?int $bankId = null;

    public string $chequeNo = '';

    public string $chequeDate = '';

    public string $amount = '0.00';

    public string $bankCsv = '';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('m13_m14.cheque_and_bank');
    }

    public function getTitle(): string
    {
        return __('m13_m14.cheque_and_bank');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('accounts.view')
            || auth()->user()?->hasRole('Owner')
            ?? false;
    }

    public function mount(): void
    {
        $this->chequeDate = now()->toDateString();
        $this->bankId = Bank::query()->value('id');
    }

    public function addCheque(): void
    {
        if (trim($this->chequeNo) === '' || (float) $this->amount <= 0) {
            return;
        }
        app(ChequeAndBankService::class)->recordCheque([
            'direction' => $this->direction,
            'party_id' => $this->partyId,
            'bank_id' => $this->bankId,
            'cheque_no' => $this->chequeNo,
            'cheque_date' => $this->chequeDate,
            'amount' => $this->amount,
        ]);
        $this->chequeNo = '';
        $this->amount = '0.00';
        Notification::make()->title('Cheque recorded.')->success()->send();
    }

    public function clearCheque(int $id): void
    {
        app(ChequeAndBankService::class)->clearCheque(Cheque::query()->findOrFail($id));
        Notification::make()->title('Cheque cleared.')->success()->send();
    }

    public function bounceCheque(int $id): void
    {
        app(ChequeAndBankService::class)->bounceCheque(Cheque::query()->findOrFail($id), 250);
        Notification::make()->title('Cheque bounced & customer flagged.')->warning()->send();
    }

    public function importCsv(): void
    {
        if (! $this->bankId || trim($this->bankCsv) === '') {
            return;
        }
        $count = app(ChequeAndBankService::class)->importBankStatementCsv($this->bankId, $this->bankCsv);
        $this->bankCsv = '';
        Notification::make()->title("Imported {$count} statement lines.")->success()->send();
    }

    public function reconcile(int $lineId): void
    {
        app(ChequeAndBankService::class)->reconcileLine(BankStatementLine::query()->findOrFail($lineId));
        Notification::make()->title('Reconciled.')->success()->send();
    }

    protected function getViewData(): array
    {
        $brs = $this->bankId ? app(ChequeAndBankService::class)->getBrsSummary($this->bankId) : null;

        return [
            'parties' => Party::query()->whereIn('type', [PartyType::CUSTOMER->value, PartyType::SUPPLIER->value, PartyType::BOTH->value])->orderBy('name')->get(),
            'banks' => Bank::query()->orderBy('name')->get(),
            'cheques' => Cheque::query()->with(['party', 'bank'])->orderByDesc('cheque_date')->limit(50)->get(),
            'brs' => $brs,
        ];
    }
}
