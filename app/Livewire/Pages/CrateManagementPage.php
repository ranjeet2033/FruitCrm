<?php

namespace App\Livewire\Pages;

use App\Enums\CrateTransactionType;
use App\Enums\PartyType;
use App\Exceptions\PeriodLockedException;
use App\Models\CrateChargeRule;
use App\Models\CrateStock;
use App\Models\CrateType;
use App\Models\Party;
use App\Services\CrateService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Illuminate\Validation\ValidationException;

#[Layout('layouts.app')]
class CrateManagementPage extends Component
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-archive-box';

        protected string $view = 'livewire.pages.crate-management';

    public string $date = '';

    // Quick In/Out
    public ?int $partyId = null;

    public ?int $crateTypeId = null;

    public string $direction = 'receive';

    public string $qty = '0';

    public string $remarks = '';

    // Return to Supplier
    public ?int $returnSupplierId = null;

    public ?int $returnCrateTypeId = null;

    public string $returnQty = '0';

    public string $returnVehicleNo = '';

    // Own Crate Stock / Loss
    public ?int $ownCrateTypeId = null;

    public string $ownMode = 'purchase';

    public string $ownQty = '0';

    // Lost Crate Charge
    public ?int $lostPartyId = null;

    public ?int $lostCrateTypeId = null;

    public string $lostQty = '0';

    // Charge Rule
    public ?int $ruleCrateTypeId = null;

    public int $ruleFreeDays = 7;

    public string $ruleChargePerCrate = '250.00';

    public bool $ruleAutoAdd = false;

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.inventory');
    }

    public static function getNavigationLabel(): string
    {
        return __('m10.crate_management');
    }

    public function getTitle(): string
    {
        return __('m10.crate_management');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('crate_transactions.view')
            || auth()->user()?->can('crates.view')
            || auth()->user()?->can('crates.manage')
            ?? false;
    }

    public function mount(): void
    {
        $this->date = now()->toDateString();
    }

    public function submitQuickEntry(): void
    {
        try {
            $party = Party::query()->findOrFail((int) $this->partyId);
            $isIssue = $this->direction === 'issue';
            app(CrateService::class)->recordTransaction([
                'date' => $this->date,
                'party_id' => $party->id,
                'party_type' => $party->type === PartyType::SUPPLIER ? 'supplier' : 'customer',
                'crate_type_id' => (int) $this->crateTypeId,
                'transaction_type' => $isIssue ? CrateTransactionType::ISSUE : CrateTransactionType::RECEIVE,
                'issued' => $isIssue ? $this->qty : 0,
                'received' => $isIssue ? 0 : $this->qty,
                'remarks' => $this->remarks,
            ]);
            $this->qty = '0';
            $this->remarks = '';
            $this->dispatch('mandi-toast', type: 'success', message: __('m10.tx_saved'));
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        }
    }

    public function submitReturnToSupplier(): void
    {
        try {
            app(CrateService::class)->returnToSupplier(
                (int) $this->returnSupplierId,
                (int) $this->returnCrateTypeId,
                $this->returnQty,
                $this->returnVehicleNo,
                $this->date
            );
            $this->returnQty = '0';
            $this->returnVehicleNo = '';
            $this->dispatch('mandi-toast', type: 'success', message: __('m10.tx_saved'));
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        }
    }

    public function submitOwnStock(): void
    {
        try {
            app(CrateService::class)->recordOwnCrateStock(
                (int) $this->ownCrateTypeId,
                $this->ownQty,
                $this->ownMode,
                $this->date
            );
            $this->ownQty = '0';
            $this->dispatch('mandi-toast', type: 'success', message: __('m10.tx_saved'));
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        }
    }

    public function submitLostCharge(): void
    {
        try {
            app(CrateService::class)->chargeLostCrates(
                (int) $this->lostPartyId,
                (int) $this->lostCrateTypeId,
                $this->lostQty,
                $this->date
            );
            $this->lostQty = '0';
            $this->dispatch('mandi-toast', type: 'success', message: __('m10.lost_charged_success'));
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        }
    }

    public function saveRule(): void
    {
        CrateChargeRule::query()->updateOrCreate(
            [
                'company_id' => TenantContext::companyId(),
                'crate_type_id' => $this->ruleCrateTypeId,
                'party_type' => 'customer',
            ],
            [
                'branch_id' => TenantContext::branchId(),
                'free_days' => $this->ruleFreeDays,
                'lost_charge_per_crate' => $this->ruleChargePerCrate,
                'auto_add_to_next_bill' => $this->ruleAutoAdd,
                'is_active' => true,
            ]
        );
        $this->dispatch('mandi-toast', type: 'success', message: __('m10.rule_saved'));
    }

    protected function getViewData(): array
    {
        return [
            'parties' => Party::query()->where('is_active', true)->orderBy('name')->get(),
            'suppliers' => Party::query()->whereIn('type', [PartyType::SUPPLIER->value, PartyType::BOTH->value])->where('is_active', true)->orderBy('name')->get(),
            'crateTypes' => CrateType::query()->where('is_active', true)->orderBy('name')->get(),
            'ownStocks' => CrateStock::query()->with('crateType')->get(),
            'rules' => CrateChargeRule::query()->with('crateType')->get(),
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.crate-management', $this->getViewData());
    }
}
