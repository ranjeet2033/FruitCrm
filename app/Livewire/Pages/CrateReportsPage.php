<?php

namespace App\Livewire\Pages;

use App\Enums\CrateTransactionType;
use App\Models\CrateTransaction;
use App\Models\Party;
use App\Services\CrateService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class CrateReportsPage extends Component
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

        protected string $view = 'livewire.pages.crate-reports';

    public string $activeTab = 'balances';

    public ?int $selectedPartyId = null;

    public string $fromDate = '';

    public string $toDate = '';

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
        return auth()->user()?->can('crate_transactions.view')
            || auth()->user()?->can('crates.view')
            || auth()->user()?->can('crates.manage')
            ?? false;
    }

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    protected function getViewData(): array
    {
        $svc = app(CrateService::class);

        return [
            'parties' => Party::query()->where('is_active', true)->orderBy('name')->get(),
            'balances' => $this->activeTab === 'balances' ? $svc->getPartyBalancesWithAgeing() : collect(),
            'ledger' => $this->activeTab === 'ledger' && $this->selectedPartyId ? $svc->getPartyCrateLedger($this->selectedPartyId, $this->fromDate, $this->toDate) : collect(),
            'whatsappUrl' => $this->activeTab === 'ledger' && $this->selectedPartyId ? $svc->getWhatsAppShareLink($this->selectedPartyId) : null,
            'movement' => $this->activeTab === 'movement'
                ? CrateTransaction::query()->with(['party', 'crateType'])->whereDate('date', '>=', $this->fromDate)->whereDate('date', '<=', $this->toDate)->orderByDesc('date')->orderByDesc('id')->get()
                : collect(),
            'lost' => $this->activeTab === 'lost'
                ? CrateTransaction::query()->with(['party', 'crateType'])->whereIn('transaction_type', [CrateTransactionType::LOST_CHARGE->value, CrateTransactionType::OWN_LOSS->value])->orderByDesc('date')->get()
                : collect(),
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.crate-reports', $this->getViewData());
    }
}
