<?php

namespace App\Livewire\Pages;

use App\Enums\PartyType;
use App\Enums\PattiBasis;
use App\Enums\PattiStatus;
use App\Enums\PaymentMode;
use App\Exceptions\PeriodLockedException;
use App\Models\Challan;
use App\Models\Lot;
use App\Models\Party;
use App\Models\Patti;
use App\Services\PattiService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

#[Layout('layouts.app')]
class PattiManagerPage extends Component
{
    use WithPagination;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected string $view = 'livewire.pages.patti-manager';

    public ?int $supplierId = null;

    public string $basis = 'lot';

    public ?int $lotId = null;

    public ?int $challanId = null;

    public string $fromDate = '';

    public string $toDate = '';

    public string $pattiDate = '';

    public string $advanceAdjusted = '0.00';

    public string $otherDeductions = '0.00';

    public string $pattiSearch = '';

    public string $statusFilter = '';

    public ?int $viewPattiId = null;

    public ?int $payPattiId = null;

    public string $payDate = '';

    public string $payMode = 'cash';

    public string $payAmount = '0.00';

    public string $payRef = '';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.trading');
    }

    public static function getNavigationLabel(): string
    {
        return __('m07_m08.patti_manager');
    }

    public function getTitle(): string
    {
        return __('m07_m08.patti_manager');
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
            || $user->can('pattis.view')
            || $user->can('patti.view')
            || $user->can('patti.manage')
        );
    }

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
        $this->pattiDate = now()->toDateString();
        $this->payDate = now()->toDateString();
    }

    public function updatedSupplierId(): void
    {
        $this->lotId = null;
    }

    public function updatedPattiSearch(): void
    {
        $this->resetPage('pattisPage');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage('pattisPage');
    }

    public function generateDraft(): void
    {
        Gate::authorize('create', Patti::class);

        $this->validate([
            'supplierId' => ['required', 'integer', 'exists:parties,id'],
            'pattiDate' => ['required', 'date'],
            'basis' => ['required', 'string'],
            'advanceAdjusted' => ['nullable', 'numeric', 'min:0'],
            'otherDeductions' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $patti = app(PattiService::class)->generateDraft([
                'supplier_id' => $this->supplierId,
                'basis' => $this->basis,
                'lot_ids' => $this->lotId ? [$this->lotId] : null,
                'challan_id' => $this->challanId,
                'from_date' => $this->fromDate,
                'to_date' => $this->toDate,
                'patti_date' => $this->pattiDate,
                'advance_adjusted' => $this->advanceAdjusted ?: '0.00',
                'other_deductions' => $this->otherDeductions ?: '0.00',
            ]);
            $this->advanceAdjusted = '0.00';
            $this->otherDeductions = '0.00';
            $this->resetErrorBag('patti');
            $this->dispatch('mandi-toast', type: 'success', message: "Draft Patti {$patti->patti_no} generated.");
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('patti', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (PeriodLockedException|\Throwable $e) {
            $this->addError('patti', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function approve(int $pattiId): void
    {
        try {
            $patti = Patti::query()->findOrFail($pattiId);
            Gate::authorize('approve', $patti);
            app(PattiService::class)->approve($patti);
            $this->dispatch('mandi-toast', type: 'success', message: "Patti {$patti->patti_no} approved.");
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function finalise(int $pattiId): void
    {
        try {
            $patti = Patti::query()->findOrFail($pattiId);
            Gate::authorize('approve', $patti);
            app(PattiService::class)->finalise($patti);
            $this->dispatch('mandi-toast', type: 'success', message: "Patti {$patti->patti_no} finalised and posted.");
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (PeriodLockedException|\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function revise(int $pattiId): void
    {
        try {
            $patti = Patti::query()->findOrFail($pattiId);
            Gate::authorize('update', $patti);
            $new = app(PattiService::class)->revise($patti);
            $this->dispatch('mandi-toast', type: 'success', message: "Created {$new->patti_no} v{$new->version}.");
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function cancelPatti(int $pattiId): void
    {
        try {
            $patti = Patti::query()->findOrFail($pattiId);
            Gate::authorize('update', $patti);
            app(PattiService::class)->cancel($patti, 'Cancelled by operator');
            $this->dispatch('mandi-toast', type: 'success', message: "Patti {$patti->patti_no} cancelled.");
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function openPay(int $pattiId): void
    {
        $patti = Patti::query()->findOrFail($pattiId);
        $this->payPattiId = $patti->id;
        $this->payAmount = bcsub((string) $patti->net_payable, (string) $patti->paid_amount, 2);
        $this->payDate = now()->toDateString();
        $this->payRef = '';
        $this->resetErrorBag('pay');
    }

    public function submitPay(): void
    {
        if (! $this->payPattiId) {
            return;
        }

        $this->validate([
            'payDate' => ['required', 'date'],
            'payMode' => ['required', 'string'],
            'payAmount' => ['required', 'numeric', 'min:0.01'],
        ]);

        try {
            $patti = Patti::query()->findOrFail($this->payPattiId);
            Gate::authorize('update', $patti);
            app(PattiService::class)->recordPayment($patti, [
                'date' => $this->payDate,
                'mode' => $this->payMode,
                'amount' => $this->payAmount,
                'ref_no' => $this->payRef ?: null,
            ]);
            $this->payPattiId = null;
            $this->payRef = '';
            $this->resetErrorBag('pay');
            $this->dispatch('mandi-toast', type: 'success', message: 'Payment recorded.');
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('pay', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (PeriodLockedException|\Throwable $e) {
            $this->addError('pay', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    protected function getViewData(): array
    {
        $cid = TenantContext::companyId();
        $isOwner = auth()->user()?->hasAnyRole(['Super Admin', 'Owner']) ?? false;

        $pattis = Patti::query()
            ->where('company_id', $cid)
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when(trim($this->pattiSearch) !== '', function ($q) {
                $s = '%' . trim($this->pattiSearch) . '%';
                $q->where(fn ($sub) => $sub->where('patti_no', 'like', $s)
                    ->orWhereHas('supplier', fn ($pq) => $pq->where('name', 'like', $s)->orWhere('code', 'like', $s)));
            })
            ->with(['supplier', 'charges', 'payments'])
            ->orderByDesc('patti_date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'pattisPage');

        $selectedPatti = $this->viewPattiId
            ? Patti::query()->with(['supplier', 'lines.item', 'lines.lot', 'charges.chargeMaster', 'payments'])->find($this->viewPattiId)
            : null;

        return [
            'suppliers' => Party::query()->where('company_id', $cid)->whereIn('type', [PartyType::SUPPLIER->value, PartyType::BOTH->value])->orderBy('name')->get(),
            'lots' => Lot::query()
                ->where('company_id', $cid)
                ->when($this->supplierId, fn ($q) => $q->where('supplier_id', $this->supplierId))
                ->with(['item', 'supplier'])
                ->orderByDesc('id')
                ->limit(150)
                ->get(),
            'challans' => Challan::query()->where('company_id', $cid)->with('vehicle')->orderByDesc('id')->limit(100)->get(),
            'pattis' => $pattis,
            'selectedPatti' => $selectedPatti,
            'bases' => PattiBasis::cases(),
            'statuses' => PattiStatus::cases(),
            'paymentModes' => PaymentMode::cases(),
            'isOwner' => $isOwner,
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.patti-manager', $this->getViewData());
    }
}
