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
use Livewire\WithPagination;
use Illuminate\Validation\ValidationException;

#[Layout('layouts.app')]
class CustomerBillingPage extends Component
{
    use WithPagination;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-printer';

    protected string $view = 'livewire.pages.customer-billing';

    public ?int $customerId = null;

    public string $date = '';

    public string $fromDate = '';

    public string $toDate = '';

    public string $voucherSearch = '';

    public string $voucherTypeFilter = '';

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
        $user = auth()->user();

        return $user !== null && (
            $user->hasAnyRole(['Super Admin', 'Owner'])
            || $user->can('sales.view')
            || $user->can('sales.manage')
            || $user->can('accounts.view')
        );
    }

    public function mount(): void
    {
        $this->date = now()->toDateString();
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function updatedCustomerId(): void
    {
        $this->resetPage('vouchersPage');
    }

    public function updatedVoucherSearch(): void
    {
        $this->resetPage('vouchersPage');
    }

    public function updatedVoucherTypeFilter(): void
    {
        $this->resetPage('vouchersPage');
    }

    public function postNote(): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && (
                $user->hasAnyRole(['Super Admin', 'Owner'])
                || $user->can('sales.add')
                || $user->can('sales.manage')
                || $user->can('accounts.manage')
                || $user->can('vouchers.add')
            ),
            403
        );

        $this->validate([
            'customerId' => ['required', 'integer', 'exists:parties,id'],
            'date' => ['required', 'date'],
            'noteType' => ['required', 'in:credit_note,debit_note'],
            'noteAmount' => ['required', 'numeric', 'min:0.01'],
        ]);

        try {
            $customer = Party::query()->findOrFail((int) $this->customerId);
            if (! in_array($customer->type, [PartyType::CUSTOMER, PartyType::BOTH], true)) {
                throw ValidationException::withMessages(['customerId' => 'Selected party is not a customer.']);
            }
            $companyId = TenantContext::companyId();
            $debtor = Account::query()
                ->where('company_id', $companyId)
                ->where('party_id', $customer->id)
                ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Debtors'))
                ->first();

            if (! $debtor) {
                throw new \RuntimeException('Customer ledger account (Sundry Debtors) not found for this party.');
            }

            $salesAcc = Account::query()->where('company_id', $companyId)->where('code', 'SALES')->first();
            if (! $salesAcc) {
                throw new \RuntimeException('Default SALES ledger account not found.');
            }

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
            $this->resetErrorBag('note');
            $this->dispatch('mandi-toast', type: 'success', message: "Posted {$voucher->voucher_no}");
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('note', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (PeriodLockedException|\Throwable $e) {
            $this->addError('note', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function exportStatementCsv(): ?\Symfony\Component\HttpFoundation\StreamedResponse
    {
        if (! $this->customerId) {
            return null;
        }

        $stmtData = app(PrintService::class)->getCustomerStatementData($this->customerId, $this->fromDate, $this->toDate);
        $rep = $stmtData['report'];
        $customer = $stmtData['customer'];

        return response()->streamDownload(function () use ($rep): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Voucher No', 'Narration', 'Debit (Rs.)', 'Credit (Rs.)', 'Balance', 'Dr/Cr']);

            $openDrCr = is_object($rep['opening_dr_cr']) ? $rep['opening_dr_cr']->value : ($rep['opening_dr_cr'] ?? 'dr');
            fputcsv($out, [dmy($this->fromDate), '-', 'Opening Balance', '', '', $rep['opening_balance'], strtoupper((string) $openDrCr)]);

            foreach ($rep['entries'] ?? [] as $row) {
                $rowDrCr = is_object($row['dr_cr'] ?? null) ? $row['dr_cr']->value : ($row['dr_cr'] ?? 'dr');
                fputcsv($out, [
                    dmy($row['date']),
                    $row['voucher_no'] ?? '-',
                    $row['narration'] ?? '-',
                    $row['debit'] ?? '0.00',
                    $row['credit'] ?? '0.00',
                    $row['balance'] ?? '0.00',
                    strtoupper((string) $rowDrCr),
                ]);
            }

            $closeDrCr = is_object($rep['closing_dr_cr']) ? $rep['closing_dr_cr']->value : ($rep['closing_dr_cr'] ?? 'dr');
            fputcsv($out, [dmy($this->toDate), '-', 'Closing Balance', '', '', $rep['closing_balance'], strtoupper((string) $closeDrCr)]);
            fclose($out);
        }, 'customer-statement-' . ($customer->code ?? $this->customerId) . '.csv');
    }

    protected function getViewData(): array
    {
        $stmtData = $this->customerId
            ? app(PrintService::class)->getCustomerStatementData($this->customerId, $this->fromDate, $this->toDate)
            : null;

        $vouchers = Voucher::query()
            ->where('company_id', TenantContext::companyId())
            ->when($this->customerId, fn ($q) => $q->whereHas('lines', fn ($lq) => $lq->where('party_id', $this->customerId)))
            ->when($this->voucherTypeFilter !== '', fn ($q) => $q->where('type', $this->voucherTypeFilter))
            ->when(trim($this->voucherSearch) !== '', function ($q) {
                $s = '%' . trim($this->voucherSearch) . '%';
                $q->where(fn ($sub) => $sub->where('voucher_no', 'like', $s)->orWhere('narration', 'like', $s));
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'vouchersPage');

        return [
            'customers' => Party::query()->whereIn('type', [PartyType::CUSTOMER->value, PartyType::BOTH->value])->orderBy('name')->get(),
            'stmtData' => $stmtData,
            'recentVouchers' => $vouchers,
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.customer-billing', $this->getViewData());
    }
}
