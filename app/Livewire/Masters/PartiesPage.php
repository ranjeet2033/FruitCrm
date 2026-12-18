<?php

namespace App\Livewire\Masters;

use App\Enums\DrCr;
use App\Enums\PartyType;
use App\Models\Area;
use App\Models\Party;
use App\Services\PartyService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class PartiesPage extends Component
{
    use WithPagination;

    public string $search = '';

    public string $typeFilter = '';

    public bool $showCreate = false;

    public string $type = 'customer';

    public string $name = '';

    public string $nameHindi = '';

    public string $mobile = '';

    public string $villageCity = '';

    public ?int $areaId = null;

    public string $openingBalance = '0.00';

    public string $drCr = 'dr';

    public string $creditLimit = '0.00';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('masters.view') || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function saveParty(PartyService $partyService): void
    {
        abort_unless(auth()->user()?->can('masters.manage') || auth()->user()?->can('masters.create') || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);

        $this->validate([
            'type' => ['required', 'in:supplier,customer,both'],
            'name' => ['required', 'string', 'max:160'],
            'mobile' => ['required', 'string', 'max:20'],
            'openingBalance' => ['nullable', 'numeric', 'min:0'],
            'creditLimit' => ['nullable', 'numeric', 'min:0'],
        ]);

        $partyService->createParty([
            'company_id' => TenantContext::companyId(),
            'branch_id' => TenantContext::branchId(),
            'type' => PartyType::from($this->type),
            'name' => trim($this->name),
            'name_hindi' => trim($this->nameHindi) ?: null,
            'mobile' => trim($this->mobile),
            'village_city' => trim($this->villageCity) ?: null,
            'area_id' => $this->areaId,
            'opening_balance' => $this->openingBalance ?: 0,
            'dr_cr' => DrCr::from($this->drCr),
            'credit_limit' => $this->creditLimit ?: 0,
        ]);

        $this->reset(['name', 'nameHindi', 'mobile', 'villageCity', 'areaId', 'showCreate']);
        $this->openingBalance = '0.00';
        $this->creditLimit = '0.00';
        $this->dispatch('mandi-toast', type: 'success', message: __('m03.party_created'));
    }

    public function toggleActive(int $partyId): void
    {
        abort_unless(auth()->user()?->can('masters.manage') || auth()->user()?->can('masters.update') || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);

        $party = Party::findOrFail($partyId);
        $party->update(['is_active' => ! $party->is_active]);
    }

    public function render()
    {
        $parties = Party::query()
            ->with('area:id,name')
            ->when($this->typeFilter !== '', fn ($q) => $q->where('type', $this->typeFilter))
            ->when(trim($this->search) !== '', function ($q) {
                $s = '%' . trim($this->search) . '%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $s)
                    ->orWhere('name_hindi', 'like', $s)
                    ->orWhere('code', 'like', $s)
                    ->orWhere('mobile', 'like', $s));
            })
            ->orderByDesc('id')
            ->paginate(20);

        return view('livewire.masters.parties-page', [
            'parties' => $parties,
            'areas' => Area::orderBy('name')->get(),
        ]);
    }
}
