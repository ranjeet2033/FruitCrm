<?php

namespace App\Livewire\Pages;

use App\Enums\VoucherStatus;
use App\Enums\VoucherType;
use App\Models\Account;
use App\Models\Party;
use App\Models\Voucher;
use App\Services\PostingService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Validation\ValidationException;

#[Layout('layouts.app')]
class VoucherEntryPage extends Component
{
    use WithPagination;

    protected string $view = 'livewire.pages.voucher-entry';

    public string $type = 'receipt';

    public string $date = '';

    public string $narration = '';

    public string $voucherSearch = '';

    public string $voucherTypeFilter = '';

    /**
     * @var list<array<string, mixed>>
     */
    public array $lines = [];

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('m12.voucher_entry');
    }

    public function getTitle(): string
    {
        return __('m12.voucher_entry');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('accounts.create') || $user->can('accounts.manage'));
    }

    public function mount(): void
    {
        $this->date = now()->format('Y-m-d');
        $this->resetLines();
    }

    public function resetLines(): void
    {
        $this->lines = [
            ['account_id' => '', 'party_id' => '', 'bill_no' => '', 'debit' => '', 'credit' => '', 'narration' => ''],
            ['account_id' => '', 'party_id' => '', 'bill_no' => '', 'debit' => '', 'credit' => '', 'narration' => ''],
        ];
    }

    public function addLine(): void
    {
        $this->lines[] = ['account_id' => '', 'party_id' => '', 'bill_no' => '', 'debit' => '', 'credit' => '', 'narration' => ''];
    }

    public function removeLine(int $index): void
    {
        if (count($this->lines) <= 2) {
            return;
        }
        array_splice($this->lines, $index, 1);
    }

    public function getTotalDebitProperty(): string
    {
        $sum = '0.00';
        foreach ($this->lines as $line) {
            $sum = bcadd($sum, number_format((float) ($line['debit'] ?: 0), 2, '.', ''), 2);
        }

        return $sum;
    }

    public function getTotalCreditProperty(): string
    {
        $sum = '0.00';
        foreach ($this->lines as $line) {
            $sum = bcadd($sum, number_format((float) ($line['credit'] ?: 0), 2, '.', ''), 2);
        }

        return $sum;
    }

    public function updatedVoucherSearch(): void
    {
        $this->resetPage('vouchersPage');
    }

    public function updatedVoucherTypeFilter(): void
    {
        $this->resetPage('vouchersPage');
    }

    public function saveVoucher(PostingService $postingService): void
    {
        $manualValues = array_map(fn (VoucherType $t): string => $t->value, VoucherType::manualTypes());
        $this->validate([
            'type' => ['required', 'string', \Illuminate\Validation\Rule::in($manualValues)],
            'date' => ['required', 'date'],
        ]);

        try {
            $payloadLines = [];
            foreach ($this->lines as $line) {
                if (empty($line['account_id'])) {
                    continue;
                }
                $payloadLines[] = [
                    'account_id' => (int) $line['account_id'],
                    'party_id' => ! empty($line['party_id']) ? (int) $line['party_id'] : null,
                    'bill_no' => ! empty($line['bill_no']) ? trim((string) $line['bill_no']) : null,
                    'debit' => (float) ($line['debit'] ?: 0),
                    'credit' => (float) ($line['credit'] ?: 0),
                    'narration' => $line['narration'] ?: null,
                ];
            }

            $voucher = $postingService->post(
                $payloadLines,
                VoucherType::from($this->type),
                $this->date,
                $this->narration ?: null
            );

            $this->dispatch('mandi-toast', type: 'success', message: __('m12.voucher_posted_msg', ['no' => $voucher->voucher_no]));

            $this->narration = '';
            $this->resetLines();
            $this->resetErrorBag('voucher');
            $this->resetPage('vouchersPage');
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('voucher', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('voucher', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function cancelVoucher(int $voucherId, PostingService $postingService): void
    {
        try {
            $voucher = Voucher::query()->where('company_id', TenantContext::companyId())->findOrFail($voucherId);
            Gate::authorize('update', $voucher);
            $reversal = $postingService->cancel($voucher, 'Cancelled from Voucher Entry');
            $this->dispatch('mandi-toast', type: 'success', message: "Voucher {$voucher->voucher_no} cancelled (Reversal: {$reversal->voucher_no}).");
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function getAccountsProperty()
    {
        return Account::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']);
    }

    public function getPartiesProperty()
    {
        return Party::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']);
    }

    public function getManualTypesProperty(): array
    {
        return VoucherType::manualTypes();
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        $recentVouchers = Voucher::query()
            ->where('company_id', TenantContext::companyId())
            ->when($this->voucherTypeFilter !== '', fn ($q) => $q->where('type', $this->voucherTypeFilter))
            ->when(trim($this->voucherSearch) !== '', function ($q): void {
                $s = '%' . trim($this->voucherSearch) . '%';
                $q->where(fn ($sub) => $sub->where('voucher_no', 'like', $s)->orWhere('narration', 'like', $s));
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'vouchersPage');

        return view('livewire.pages.voucher-entry', [
            'recentVouchers' => $recentVouchers,
        ]);
    }
}
