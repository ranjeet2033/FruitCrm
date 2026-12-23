<?php

namespace App\Livewire\Collection;

use App\Enums\PartyType;
use App\Enums\ReceiptMode;
use App\Exceptions\PeriodLockedException;
use App\Models\Party;
use App\Models\Receipt;
use App\Services\CollectionService;
use App\Support\TenantContext;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class FastReceiptPage extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public string $date = '';

    public ?int $partyId = null;

    public string $partySearch = '';

    public string $receiptSearch = '';

    public string $mode = 'cash';

    public string $amount = '0.00';

    public string $refNo = '';

    public string $remarks = '';

    /** @var list<array{sale_id: int, bill_no: string, bill_date: string, pending: string, allocated: string}> */
    public array $allocations = [];

    public ?int $lastVoucherId = null;

    public function mount(): void
    {
        $this->authorize('create', Receipt::class);
        $this->date = now()->toDateString();
    }

    public function updatedPartyId($value): void
    {
        $this->allocations = [];
        $this->resetPage('receiptsPage');
        if (! $value) {
            return;
        }
        $this->recomputeAllocations();
    }

    public function updatedReceiptSearch(): void
    {
        $this->resetPage('receiptsPage');
    }

    public function updatedAmount(): void
    {
        if ($this->partyId) {
            $this->recomputeAllocations();
        }
    }

    public function fillFullPending(): void
    {
        $total = '0.00';
        foreach ($this->allocations as $al) {
            $total = bcadd($total, (string) $al['pending'], 2);
        }
        $this->amount = $total;
        $this->recomputeAllocations();
    }

    protected function recomputeAllocations(): void
    {
        $this->allocations = app(CollectionService::class)->autoAllocate((int) $this->partyId, $this->amount);
    }

    public function save(bool $printAfter = false): void
    {
        $this->validate([
            'date' => ['required', 'date'],
            'partyId' => ['required', 'integer', 'exists:parties,id'],
            'mode' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        try {
            $this->authorize('create', Receipt::class);
            $receipt = app(CollectionService::class)->createReceipt(
                header: [
                    'date' => $this->date,
                    'party_id' => $this->partyId,
                    'mode' => $this->mode,
                    'amount' => $this->amount,
                    'ref_no' => $this->refNo ?: null,
                    'remarks' => $this->remarks ?: null,
                ],
                allocations: array_map(fn (array $a): array => [
                    'sale_id' => $a['sale_id'],
                    'amount' => $a['allocated'],
                ], $this->allocations)
            );

            $this->lastVoucherId = $receipt->voucher_id;
            $this->resetErrorBag('receipt');
            $this->dispatch('mandi-toast', type: 'success', message: __('m11.receipt_saved', ['no' => $receipt->receipt_no]));
            if ($printAfter && $receipt->voucher_id) {
                $this->dispatch('open-print-receipt', url: route('billing.voucher', ['voucher' => $receipt->voucher_id, 'format' => 'a5']));
            }

            $this->amount = '0.00';
            $this->refNo = '';
            $this->remarks = '';
            $this->recomputeAllocations();
            $this->resetPage('receiptsPage');
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('receipt', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (PeriodLockedException|\Throwable $e) {
            $this->addError('receipt', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    #[Computed]
    public function customers(): Collection
    {
        return Party::query()
            ->whereIn('type', [PartyType::CUSTOMER->value, PartyType::BOTH->value])
            ->where('is_active', true)
            ->when(trim($this->partySearch) !== '', function ($q): void {
                $term = '%' . trim($this->partySearch) . '%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $term)->orWhere('code', 'like', $term)->orWhere('mobile', 'like', $term));
            })
            ->orderBy('name')
            ->limit(30)
            ->get();
    }

    public function render()
    {
        $cid = TenantContext::companyId();
        $totalPending = '0.00';
        $totalAllocated = '0.00';
        foreach ($this->allocations as $al) {
            $totalPending = bcadd($totalPending, (string) $al['pending'], 2);
            $totalAllocated = bcadd($totalAllocated, (string) $al['allocated'], 2);
        }

        $recentReceipts = Receipt::query()
            ->where('company_id', $cid)
            ->when($this->partyId, fn ($q) => $q->where('party_id', $this->partyId))
            ->when(trim($this->receiptSearch) !== '', function ($q): void {
                $s = '%' . trim($this->receiptSearch) . '%';
                $q->where(fn ($sub) => $sub->where('receipt_no', 'like', $s)
                    ->orWhereHas('party', fn ($pq) => $pq->where('name', 'like', $s)->orWhere('code', 'like', $s)));
            })
            ->with('party')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'receiptsPage');

        return view('livewire.collection.fast-receipt-page', [
            'title' => __('m11.fast_receipt'),
            'modes' => ReceiptMode::cases(),
            'totalPending' => $totalPending,
            'totalAllocated' => $totalAllocated,
            'recentReceipts' => $recentReceipts,
        ]);
    }
}
