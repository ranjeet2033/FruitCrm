<?php

namespace App\Livewire\Pages;

use App\Enums\CrateTransactionType;
use App\Enums\PartyType;
use App\Exceptions\PeriodLockedException;
use App\Models\CrateChargeRule;
use App\Models\CrateStock;
use App\Models\CrateTransaction;
use App\Models\CrateType;
use App\Models\Party;
use App\Services\CrateService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Validation\ValidationException;

#[Layout('layouts.app')]
class CrateManagementPage extends Component
{
    use WithPagination;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-archive-box';

    protected string $view = 'livewire.pages.crate-management';

    public string $txSearch = '';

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
        $user = auth()->user();

        return $user !== null && (
            $user->hasAnyRole(['Super Admin', 'Owner'])
            || $user->can('crate_transactions.view')
            || $user->can('crates.view')
            || $user->can('crates.manage')
        );
    }

    public function mount(): void
    {
        $this->date = now()->toDateString();
    }

    public function updatedTxSearch(): void
    {
        $this->resetPage('txPage');
    }

    public function submitQuickEntry(): void
    {
        Gate::authorize('create', CrateTransaction::class);

        $this->validate([
            'date' => ['required', 'date'],
            'partyId' => ['required', 'integer', 'exists:parties,id'],
            'crateTypeId' => ['required', 'integer', 'exists:crate_types,id'],
            'direction' => ['required', 'in:receive,issue'],
            'qty' => ['required', 'numeric', 'min:1'],
        ]);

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
                'remarks' => $this->remarks ?: null,
            ]);
            $this->qty = '0';
            $this->remarks = '';
            $this->resetErrorBag('quick');
            $this->resetPage('txPage');
            $this->dispatch('mandi-toast', type: 'success', message: __('m10.tx_saved'));
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('quick', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (PeriodLockedException|\Throwable $e) {
            $this->addError('quick', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function submitReturnToSupplier(): void
    {
        Gate::authorize('create', CrateTransaction::class);

        $this->validate([
            'date' => ['required', 'date'],
            'returnSupplierId' => ['required', 'integer', 'exists:parties,id'],
            'returnCrateTypeId' => ['required', 'integer', 'exists:crate_types,id'],
            'returnQty' => ['required', 'numeric', 'min:1'],
        ]);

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
            $this->resetErrorBag('return');
            $this->resetPage('txPage');
            $this->dispatch('mandi-toast', type: 'success', message: __('m10.tx_saved'));
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('return', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (PeriodLockedException|\Throwable $e) {
            $this->addError('return', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function submitOwnStock(): void
    {
        Gate::authorize('create', CrateTransaction::class);

        $this->validate([
            'date' => ['required', 'date'],
            'ownCrateTypeId' => ['required', 'integer', 'exists:crate_types,id'],
            'ownMode' => ['required', 'in:purchase,loss'],
            'ownQty' => ['required', 'numeric', 'min:1'],
        ]);

        try {
            app(CrateService::class)->recordOwnCrateStock(
                (int) $this->ownCrateTypeId,
                $this->ownQty,
                $this->ownMode,
                $this->date
            );
            $this->ownQty = '0';
            $this->resetErrorBag('own');
            $this->resetPage('txPage');
            $this->dispatch('mandi-toast', type: 'success', message: __('m10.tx_saved'));
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('own', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (PeriodLockedException|\Throwable $e) {
            $this->addError('own', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function submitLostCharge(): void
    {
        Gate::authorize('create', CrateTransaction::class);

        $this->validate([
            'date' => ['required', 'date'],
            'lostPartyId' => ['required', 'integer', 'exists:parties,id'],
            'lostCrateTypeId' => ['required', 'integer', 'exists:crate_types,id'],
            'lostQty' => ['required', 'numeric', 'min:1'],
        ]);

        try {
            app(CrateService::class)->chargeLostCrates(
                (int) $this->lostPartyId,
                (int) $this->lostCrateTypeId,
                $this->lostQty,
                $this->date
            );
            $this->lostQty = '0';
            $this->resetErrorBag('lost');
            $this->resetPage('txPage');
            $this->dispatch('mandi-toast', type: 'success', message: __('m10.lost_charged_success'));
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('lost', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (PeriodLockedException|\Throwable $e) {
            $this->addError('lost', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function saveRule(): void
    {
        Gate::authorize('create', CrateTransaction::class);

        $this->validate([
            'ruleFreeDays' => ['required', 'integer', 'min:0'],
            'ruleChargePerCrate' => ['required', 'numeric', 'min:0'],
        ]);

        try {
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
            $this->resetErrorBag('rule');
            $this->dispatch('mandi-toast', type: 'success', message: __('m10.rule_saved'));
        } catch (\Throwable $e) {
            $this->addError('rule', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    protected function getViewData(): array
    {
        $cid = TenantContext::companyId();

        $transactions = CrateTransaction::query()
            ->where('company_id', $cid)
            ->when(trim($this->txSearch) !== '', function ($q): void {
                $s = '%' . trim($this->txSearch) . '%';
                $q->where(fn ($sub) => $sub->where('remarks', 'like', $s)
                    ->orWhereHas('party', fn ($pq) => $pq->where('name', 'like', $s)->orWhere('code', 'like', $s))
                    ->orWhereHas('crateType', fn ($cq) => $cq->where('name', 'like', $s)));
            })
            ->with(['party', 'crateType'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'txPage');

        return [
            'parties' => Party::query()->where('company_id', $cid)->where('is_active', true)->orderBy('name')->get(),
            'suppliers' => Party::query()->where('company_id', $cid)->whereIn('type', [PartyType::SUPPLIER->value, PartyType::BOTH->value])->where('is_active', true)->orderBy('name')->get(),
            'crateTypes' => CrateType::query()->where('company_id', $cid)->where('is_active', true)->orderBy('name')->get(),
            'ownStocks' => CrateStock::query()->where('company_id', $cid)->with('crateType')->get(),
            'rules' => CrateChargeRule::query()->where('company_id', $cid)->with('crateType')->get(),
            'transactions' => $transactions,
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.crate-management', $this->getViewData());
    }
}
