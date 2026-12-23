<?php

namespace App\Livewire\Collection;

use App\Enums\ReceiptMode;
use App\Exceptions\PeriodLockedException;
use App\Models\Party;
use App\Models\Receipt;
use App\Services\CollectionService;
use App\Support\TenantContext;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class CollectionAgentMobilePage extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public string $search = '';

    public string $areaFilter = '';

    public ?int $collectPartyId = null;

    public string $collectPartyName = '';

    public string $collectAmount = '0.00';

    public string $collectMode = 'cash';

    public string $collectRef = '';

    public string $collectRemarks = '';

    public ?string $gpsLat = null;

    public ?string $gpsLng = null;

    public ?int $lastVoucherId = null;

    public ?string $lastWhatsappUrl = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Receipt::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedAreaFilter(): void
    {
        $this->resetPage();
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
                'gps_lat' => $this->gpsLat,
                'gps_lng' => $this->gpsLng,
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
        $allCustomers = app(CollectionService::class)->agentCustomers($userId);

        $areas = $allCustomers
            ->map(fn ($c) => $c->area)
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();

        $filtered = $allCustomers;
        if ($this->areaFilter !== '') {
            $filtered = $filtered->where('area_id', (int) $this->areaFilter)->values();
        }

        $needle = mb_strtolower(trim($this->search));
        if ($needle !== '') {
            $filtered = $filtered->filter(function ($c) use ($needle): bool {
                return str_contains(mb_strtolower((string) $c->name), $needle)
                    || str_contains(mb_strtolower((string) $c->code), $needle)
                    || str_contains(mb_strtolower((string) $c->mobile), $needle)
                    || str_contains(mb_strtolower((string) ($c->area?->name ?? '')), $needle);
            })->values();
        }

        $perPage = 15;
        $page = $this->getPage();
        $customers = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'page']
        );

        $todayReceipts = Receipt::query()
            ->where('company_id', TenantContext::companyId())
            ->where('collected_by', $userId)
            ->whereDate('date', now()->toDateString())
            ->get();

        return view('livewire.collection.collection-agent-mobile-page', [
            'title' => __('m11.agent_view'),
            'customers' => $customers,
            'totalAssigned' => $filtered->count(),
            'areas' => $areas,
            'modes' => ReceiptMode::cases(),
            'todayCount' => $todayReceipts->count(),
            'todayAmount' => (string) $todayReceipts->sum('amount'),
        ]);
    }
}
