<?php

namespace App\Livewire\Masters;

use App\Enums\DrCr;
use App\Enums\PartyType;
use App\Models\Area;
use App\Models\Party;
use App\Services\PartyService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class PartiesPage extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    public string $typeFilter = '';

    public bool $showCreate = false;

    public ?int $editingId = null;

    public string $type = 'customer';

    public string $name = '';

    public string $nameHindi = '';

    public string $shopName = '';

    public string $mobile = '';

    public string $whatsappNo = '';

    public string $villageCity = '';

    public ?int $areaId = null;

    public string $gstin = '';

    public string $openingBalance = '0.00';

    public string $drCr = 'dr';

    public string $creditLimit = '0.00';

    public int $creditDays = 0;

    public string $defaultCommissionPercent = '0.00';

    public ?string $duplicateWarning = null;

    public bool $showQuickArea = false;

    public string $newAreaName = '';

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

    public function updatedMobile(): void
    {
        $this->checkDuplicateMobile();
    }

    public function checkDuplicateMobile(): void
    {
        $m = trim($this->mobile);
        if (mb_strlen($m) < 6) {
            $this->duplicateWarning = null;

            return;
        }

        $dup = Party::query()
            ->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))
            ->where(fn ($q) => $q->where('mobile', $m)->orWhere('alt_mobile', $m)->orWhere('whatsapp_no', $m))
            ->first(['id', 'code', 'name', 'mobile']);

        $this->duplicateWarning = $dup
            ? "Warning: Mobile {$m} already exists on {$dup->name} ({$dup->code})."
            : null;
    }

    public function createQuickArea(): void
    {
        abort_unless(auth()->user()?->can('masters.manage') || auth()->user()?->can('masters.create') || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);

        $data = $this->validate([
            'newAreaName' => ['required', 'string', 'max:120'],
        ]);

        $area = Area::query()->create([
            'company_id' => TenantContext::companyId(),
            'branch_id' => TenantContext::branchId(),
            'name' => trim($data['newAreaName']),
            'is_active' => true,
        ]);

        $this->areaId = $area->id;
        $this->newAreaName = '';
        $this->showQuickArea = false;
        $this->dispatch('mandi-toast', type: 'success', message: "Area '{$area->name}' added.");
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showCreate = true;
        $this->dispatch('scroll-to-party-form');
    }

    public function openEdit(int $partyId): void
    {
        $party = Party::query()->findOrFail($partyId);
        $this->editingId = $party->id;
        $this->type = $party->type instanceof PartyType ? $party->type->value : (string) $party->type;
        $this->name = (string) $party->name;
        $this->nameHindi = (string) ($party->name_hindi ?? '');
        $this->shopName = (string) ($party->shop_name ?? '');
        $this->mobile = (string) ($party->mobile ?? '');
        $this->whatsappNo = (string) ($party->whatsapp_no ?? '');
        $this->villageCity = (string) ($party->village_city ?? '');
        $this->areaId = $party->area_id;
        $this->gstin = (string) ($party->gstin ?? '');
        $this->openingBalance = number_format((float) ($party->opening_balance ?? 0), 2, '.', '');
        $this->drCr = $party->dr_cr instanceof DrCr ? $party->dr_cr->value : (string) ($party->dr_cr ?? 'dr');
        $this->creditLimit = number_format((float) ($party->credit_limit ?? 0), 2, '.', '');
        $this->creditDays = (int) ($party->credit_days ?? 0);
        $this->defaultCommissionPercent = number_format((float) ($party->default_commission_percent ?? 0), 2, '.', '');
        $this->duplicateWarning = null;
        $this->showCreate = true;
        $this->dispatch('scroll-to-party-form');
    }

    public function saveParty(PartyService $partyService, bool $saveAndNew = false): void
    {
        $perm = $this->editingId ? 'masters.update' : 'masters.create';
        abort_unless(auth()->user()?->can('masters.manage') || auth()->user()?->can($perm) || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);

        $this->gstin = strtoupper(trim($this->gstin));

        $this->validate([
            'type' => ['required', 'in:supplier,customer,both'],
            'name' => ['required', 'string', 'max:160'],
            'nameHindi' => ['nullable', 'string', 'max:160'],
            'shopName' => ['nullable', 'string', 'max:160'],
            'mobile' => ['required', 'regex:/^[0-9+\-\s().]{10,20}$/'],
            'whatsappNo' => ['nullable', 'regex:/^[0-9+\-\s().]{10,20}$/'],
            'villageCity' => ['nullable', 'string', 'max:120'],
            'areaId' => ['nullable', 'integer', 'exists:areas,id'],
            'gstin' => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/'],
            'openingBalance' => ['nullable', 'numeric', 'min:0'],
            'drCr' => ['required', 'in:dr,cr'],
            'creditLimit' => ['nullable', 'numeric', 'min:0'],
            'creditDays' => ['nullable', 'integer', 'min:0', 'max:365'],
            'defaultCommissionPercent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'mobile.regex' => 'Enter a valid 10 to 15 digit mobile number.',
            'whatsappNo.regex' => 'Enter a valid 10 to 15 digit WhatsApp number.',
            'gstin.regex' => 'Enter a valid 15-character GSTIN (e.g. 23AAAAA0000A1Z5).',
        ]);

        $payload = [
            'type' => PartyType::from($this->type),
            'name' => trim($this->name),
            'name_hindi' => trim($this->nameHindi) ?: null,
            'shop_name' => trim($this->shopName) ?: null,
            'mobile' => trim($this->mobile),
            'whatsapp_no' => trim($this->whatsappNo) ?: null,
            'village_city' => trim($this->villageCity) ?: null,
            'area_id' => $this->areaId,
            'gstin' => trim($this->gstin) ?: null,
            'opening_balance' => $this->openingBalance ?: 0,
            'dr_cr' => DrCr::from($this->drCr),
            'credit_limit' => $this->creditLimit ?: 0,
            'credit_days' => $this->creditDays ?: 0,
            'default_commission_percent' => $this->defaultCommissionPercent ?: 0,
        ];

        if ($this->editingId) {
            $party = Party::query()->findOrFail($this->editingId);
            $partyService->updateParty($party, $payload);
            $msg = 'Party updated successfully.';
        } else {
            $payload['company_id'] = TenantContext::companyId();
            $payload['branch_id'] = TenantContext::branchId();
            $partyService->createParty($payload);
            $msg = __('m03.party_created');
        }

        $this->resetForm();
        $this->showCreate = $saveAndNew;
        $this->dispatch('mandi-toast', type: 'success', message: $msg);
    }

    public function toggleActive(int $partyId): void
    {
        abort_unless(auth()->user()?->can('masters.manage') || auth()->user()?->can('masters.update') || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);

        $party = Party::findOrFail($partyId);
        $party->update(['is_active' => ! $party->is_active]);
        $this->dispatch('mandi-toast', type: 'success', message: 'Party status updated.');
    }

    protected function resetForm(): void
    {
        $this->reset([
            'editingId', 'name', 'nameHindi', 'shopName', 'mobile', 'whatsappNo',
            'villageCity', 'areaId', 'gstin', 'duplicateWarning',
        ]);
        $this->type = 'customer';
        $this->openingBalance = '0.00';
        $this->drCr = 'dr';
        $this->creditLimit = '0.00';
        $this->creditDays = 0;
        $this->defaultCommissionPercent = '0.00';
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
