<?php

namespace App\Livewire\Collection;

use App\Enums\PartyType;
use App\Enums\ReceiptMode;
use App\Exceptions\PeriodLockedException;
use App\Models\Party;
use App\Models\Receipt;
use App\Services\CollectionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class FastReceiptPage extends Component
{
    use AuthorizesRequests;

    public string $date = '';

    public ?int $partyId = null;

    public string $partySearch = '';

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
        if (! $value) {
            return;
        }
        $this->recomputeAllocations();
    }

    public function updatedAmount(): void
    {
        if ($this->partyId) {
            $this->recomputeAllocations();
        }
    }

    protected function recomputeAllocations(): void
    {
        $this->allocations = app(CollectionService::class)->autoAllocate((int) $this->partyId, $this->amount);
    }

    public function save(bool $printAfter = false): void
    {
        try {
            $this->authorize('create', Receipt::class);
            $receipt = app(CollectionService::class)->createReceipt(
                header: [
                    'date' => $this->date,
                    'party_id' => $this->partyId,
                    'mode' => $this->mode,
                    'amount' => $this->amount,
                    'ref_no' => $this->refNo,
                    'remarks' => $this->remarks,
                ],
                allocations: array_map(fn (array $a): array => [
                    'sale_id' => $a['sale_id'],
                    'amount' => $a['allocated'],
                ], $this->allocations)
            );

            $this->lastVoucherId = $receipt->voucher_id;
            $this->dispatch('notify', type: 'success', message: __('m11.receipt_saved', ['no' => $receipt->receipt_no]));
            if ($printAfter && $receipt->voucher_id) {
                $this->dispatch('open-print-receipt', url: route('billing.voucher', ['voucher' => $receipt->voucher_id, 'format' => 'a5']));
            }

            $this->amount = '0.00';
            $this->refNo = '';
            $this->remarks = '';
            $this->recomputeAllocations();
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            $this->dispatch('notify', type: 'error', message: $msg);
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
        return view('livewire.collection.fast-receipt-page', [
            'title' => __('m11.fast_receipt'),
            'modes' => ReceiptMode::cases(),
        ]);
    }
}
