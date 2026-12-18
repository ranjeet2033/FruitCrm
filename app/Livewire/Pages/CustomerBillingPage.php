<?php

namespace App\Livewire\Pages;

use App\Enums\PartyType;
use App\Enums\VoucherType;
use App\Exceptions\PeriodLockedException;
use App\Models\Account;
use App\Models\Party;
use App\Models\Voucher;
use App\Services\PostingService;
use App\Services\PrintService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Illuminate\Validation\ValidationException;

#[Layout('layouts.app')]
class CustomerBillingPage extends Component
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-printer';

        protected string $view = 'livewire.pages.customer-billing';

    public ?int $customerId = null;

    public string $date = '';

    public string $fromDate = '';

    public string $toDate = '';

    // Quick Credit / Debit Note
    public string $noteType = 'credit_note';

    public string $noteAmount = '0.00';

    public string $noteNarration = '';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.trading');
    }

    public static function getNavigationLabel(): string
    {
        return __('m09_m25.customer_billing');
    }

    public function getTitle(): string
    {
        return __('m09_m25.customer_billing');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('sales.view')
            || auth()->user()?->can('sales.manage')
            || auth()->user()?->can('accounts.view')
            ?? false;
    }

    public function mount(): void
    {
        $this->date = now()->toDateString();
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function postNote(): void
    {
        try {
            $customer = Party::query()->findOrFail((int) $this->customerId);
            $companyId = TenantContext::companyId();
            $debtor = Account::query()
                ->where('party_id', $customer->id)
                ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Debtors'))
                ->firstOrFail();
            $salesAcc = Account::query()->where('company_id', $companyId)->where('code', 'SALES')->firstOrFail();

            $amt = number_format((float) $this->noteAmount, 2, '.', '');
            $isCreditNote = $this->noteType === 'credit_note';

            $lines = $isCreditNote
                ? [
                    ['account_id' => $salesAcc->id, 'debit' => $amt, 'narration' => $this->noteNarration ?: 'Credit Note'],
                    ['account_id' => $debtor->id, 'party_id' => $customer->id, 'credit' => $amt, 'narration' => $this->noteNarration ?: 'Credit Note'],
                ]
                : [
                    ['account_id' => $debtor->id, 'party_id' => $customer->id, 'debit' => $amt, 'narration' => $this->noteNarration ?: 'Debit Note'],
                    ['account_id' => $salesAcc->id, 'credit' => $amt, 'narration' => $this->noteNarration ?: 'Debit Note'],
                ];

            $voucher = app(PostingService::class)->post(
                $lines,
                $isCreditNote ? VoucherType::CREDIT_NOTE : VoucherType::DEBIT_NOTE,
                $this->date,
                $this->noteNarration ?: 'Customer Note'
            );

            $this->noteAmount = '0.00';
            $this->noteNarration = '';
            $this->dispatch('mandi-toast', type: 'success', message: "Posted {$voucher->voucher_no}");
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        }
    }

    protected function getViewData(): array
    {
        $stmtData = $this->customerId
            ? app(PrintService::class)->getCustomerStatementData($this->customerId, $this->fromDate, $this->toDate)
            : null;

        return [
            'customers' => Party::query()->whereIn('type', [PartyType::CUSTOMER->value, PartyType::BOTH->value])->orderBy('name')->get(),
            'stmtData' => $stmtData,
            'recentVouchers' => Voucher::query()->orderByDesc('id')->limit(15)->get(),
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.customer-billing', $this->getViewData());
    }
}
