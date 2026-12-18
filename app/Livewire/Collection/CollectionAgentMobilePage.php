<?php

namespace App\Livewire\Collection;

use App\Enums\ReceiptMode;
use App\Models\Receipt;
use App\Services\CollectionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class CollectionAgentMobilePage extends Component
{
    use AuthorizesRequests;

    public ?int $collectPartyId = null;

    public string $collectAmount = '0.00';

    public string $collectMode = 'cash';

    public ?int $lastVoucherId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Receipt::class);
    }

    public function openCollect(int $partyId): void
    {
        $this->collectPartyId = $partyId;
        $this->collectAmount = '0.00';
    }

    public function submitCollect(): void
    {
        if (! $this->collectPartyId) {
            return;
        }
        $receipt = app(CollectionService::class)->createReceipt([
            'date' => now()->toDateString(),
            'party_id' => $this->collectPartyId,
            'mode' => $this->collectMode,
            'amount' => $this->collectAmount,
            'collected_by' => auth()->id(),
        ]);

        $this->lastVoucherId = $receipt->voucher_id;
        $this->collectPartyId = null;
        $this->dispatch('notify', type: 'success', message: __('m11.receipt_saved', ['no' => $receipt->receipt_no]));
    }

    public function render()
    {
        $customers = app(CollectionService::class)->agentCustomers((int) auth()->id());

        return view('livewire.collection.collection-agent-mobile-page', [
            'title' => __('m11.agent_view'),
            'customers' => $customers,
            'modes' => ReceiptMode::cases(),
        ]);
    }
}
