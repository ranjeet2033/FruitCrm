<?php

namespace App\Livewire\Pages;

use App\Enums\PartyType;
use App\Models\Bank;
use App\Models\BankStatementLine;
use App\Models\Cheque;
use App\Models\Party;
use App\Services\ChequeAndBankService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ChequeAndBankPage extends Component
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-library';

        protected string $view = 'livewire.pages.cheque-and-bank';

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

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && (
            $user->hasAnyRole(['Super Admin', 'Owner'])
            || $user->can('accounts.view')
        );
    }

    public function mount(): void
    {
        $this->chequeDate = now()->toDateString();
        $this->bankId = Bank::query()->value('id');
    }

    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('accounts.create') || $user->can('accounts.manage')),
            403
        );
    }

    public function addCheque(): void
    {
        $this->authorizeWrite();

        if (trim($this->chequeNo) === '' || (float) $this->amount <= 0) {
            $this->dispatch('mandi-toast', type: 'error', message: 'Enter cheque number and amount greater than 0.');

            return;
        }

        try {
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
            $this->dispatch('mandi-toast', type: 'success', message: 'Cheque recorded.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function clearCheque(int $id): void
    {
        $this->authorizeWrite();

        try {
            app(ChequeAndBankService::class)->clearCheque(Cheque::query()->findOrFail($id));
            $this->dispatch('mandi-toast', type: 'success', message: 'Cheque cleared.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function bounceCheque(int $id): void
    {
        $this->authorizeWrite();

        try {
            app(ChequeAndBankService::class)->bounceCheque(Cheque::query()->findOrFail($id), 250);
            $this->dispatch('mandi-toast', type: 'warning', message: 'Cheque bounced & customer flagged.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function importCsv(): void
    {
        $this->authorizeWrite();

        if (! $this->bankId || trim($this->bankCsv) === '') {
            $this->dispatch('mandi-toast', type: 'error', message: 'Select a bank and paste CSV lines.');

            return;
        }

        try {
            $count = app(ChequeAndBankService::class)->importBankStatementCsv($this->bankId, $this->bankCsv);
            $this->bankCsv = '';
            $this->dispatch('mandi-toast', type: 'success', message: "Imported {$count} statement lines.");
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function reconcile(int $lineId): void
    {
        $this->authorizeWrite();

        try {
            app(ChequeAndBankService::class)->reconcileLine(BankStatementLine::query()->findOrFail($lineId));
            $this->dispatch('mandi-toast', type: 'success', message: 'Reconciled.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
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

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.cheque-and-bank', $this->getViewData());
    }
}
