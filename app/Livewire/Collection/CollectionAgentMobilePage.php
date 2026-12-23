<?php

namespace App\Livewire\Collection;

use App\Enums\ReceiptMode;
use App\Exceptions\PeriodLockedException;
use App\Models\Party;
use App\Models\Receipt;
use App\Services\CollectionService;
use App\Support\TenantContext;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class CollectionAgentMobilePage extends Component
{
    use AuthorizesRequests;

    public string $search = '';

    public ?int $collectPartyId = null;

    public string $collectPartyName = '';

    public string $collectAmount = '0.00';

    public string $collectMode = 'cash';

    public string $collectRef = '';

    public string $collectRemarks = '';

    public ?int $lastVoucherId = null;

    public ?string $lastWhatsappUrl = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Receipt::class);
    }

    public function openCollect(int $partyId): void
    {
        $party = Party::query()->find($partyId);
        $this->collectPartyId = $partyId;
        $this->collectPartyName = $party ? ($party->code . ' - ' . $party->localizedName()) : '';
        $this->collectAmount = '0.00';
        $this->collectRef = '';
        $this->collectRemarks = '';
        $this->resetErrorBag('collect');
    }

    public function submitCollect(): void
    {
        if (! $this->collectPartyId) {
            return;
        }

        $this->validate([
            'collectPartyId' => ['required', 'integer', 'exists:parties,id'],
            'collectMode' => ['required', 'string'],
            'collectAmount' => ['required', 'numeric', 'min:0.01'],
        ]);

        try {
            $this->authorize('create', Receipt::class);
            $receipt = app(CollectionService::class)->createReceipt([
                'date' => now()->toDateString(),
                'party_id' => $this->collectPartyId,
                'mode' => $this->collectMode,
                'amount' => $this->collectAmount,
                'ref_no' => $this->collectRef ?: null,
                'remarks' => $this->collectRemarks ?: null,
                'collected_by' => auth()->id(),
            ]);

            $party = Party::query()->find($this->collectPartyId);
            $mobile = preg_replace('/\D+/', '', (string) ($party?->whatsapp_no ?: $party?->mobile));
            $this->lastWhatsappUrl = $mobile !== ''
                ? 'https://wa.me/' . $mobile . '?text=' . rawurlencode("Namaste {$party->name}, received Rs. " . money($receipt->amount) . " ({$receipt->receipt_no}). Thank you!")
                : null;

            $this->lastVoucherId = $receipt->voucher_id;
            $this->collectPartyId = null;
            $this->collectRef = '';
            $this->collectRemarks = '';
            $this->resetErrorBag('collect');
            $this->dispatch('mandi-toast', type: 'success', message: __('m11.receipt_saved', ['no' => $receipt->receipt_no]));
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('collect', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (PeriodLockedException|\Throwable $e) {
            $this->addError('collect', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function render()
    {
        $userId = (int) auth()->id();
        $customers = app(CollectionService::class)->agentCustomers($userId);

        $needle = mb_strtolower(trim($this->search));
        if ($needle !== '') {
            $customers = $customers->filter(function ($c) use ($needle): bool {
                return str_contains(mb_strtolower((string) $c->name), $needle)
                    || str_contains(mb_strtolower((string) $c->code), $needle)
                    || str_contains(mb_strtolower((string) $c->mobile), $needle)
                    || str_contains(mb_strtolower((string) ($c->area?->name ?? '')), $needle);
            })->values();
        }

        $todayReceipts = Receipt::query()
            ->where('company_id', TenantContext::companyId())
            ->where('collected_by', $userId)
            ->whereDate('date', now()->toDateString())
            ->get();

        return view('livewire.collection.collection-agent-mobile-page', [
            'title' => __('m11.agent_view'),
            'customers' => $customers,
            'modes' => ReceiptMode::cases(),
            'todayCount' => $todayReceipts->count(),
            'todayAmount' => (string) $todayReceipts->sum('amount'),
        ]);
    }
}
