<?php

namespace App\Livewire\Pages;

use App\Enums\PartyType;
use App\Enums\PattiStatus;
use App\Enums\PaymentMode;
use App\Models\Party;
use App\Models\Patti;
use App\Models\SupplierAdvance;
use App\Models\SupplierLoan;
use App\Services\SupplierFinanceService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.app')]
class SupplierFinancePage extends Component
{
    use WithPagination;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-currency-rupee';

    protected string $view = 'livewire.pages.supplier-finance';

    public string $activeTab = 'payments';

    public string $search = '';

    public ?int $supplierId = null;

    public string $payMode = 'bank';

    public string $payAmount = '0.00';

    public string $payRef = '';

    // Advance
    public string $advAmount = '0.00';

    public string $advMode = 'cash';

    public string $advRemarks = '';

    // Loan
    public string $loanPrincipal = '0.00';

    public string $loanRate = '12.00';

    public string $loanType = 'simple';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('m13_m14.supplier_finance');
    }

    public function getTitle(): string
    {
        return __('m13_m14.supplier_finance');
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
            || $user->can('accounts.view')
            || $user->can('patti.manage')
        );
    }

    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('accounts.manage') || $user->can('patti.manage')),
            403
        );
    }

    public function payBulk(): void
    {
        $this->authorizeWrite();

        if (! $this->supplierId || (float) $this->payAmount <= 0) {
            $this->dispatch('mandi-toast', type: 'error', message: 'Select a supplier and enter amount greater than 0.');

            return;
        }

        try {
            app(SupplierFinanceService::class)->paySupplierBulk($this->supplierId, [], $this->payMode, $this->payAmount, null, $this->payRef);
            $this->payAmount = '0.00';
            $this->payRef = '';
            $this->dispatch('mandi-toast', type: 'success', message: 'Supplier bulk payment recorded.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function downloadNeft(): StreamedResponse
    {
        $csv = app(SupplierFinanceService::class)->exportNeftCsv();

        return response()->streamDownload(function () use ($csv): void {
            echo $csv;
        }, 'supplier-neft-' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function giveAdvance(): void
    {
        $this->authorizeWrite();

        if (! $this->supplierId || (float) $this->advAmount <= 0) {
            $this->dispatch('mandi-toast', type: 'error', message: 'Select a supplier and enter advance amount greater than 0.');

            return;
        }

        try {
            app(SupplierFinanceService::class)->giveAdvance([
                'supplier_id' => $this->supplierId,
                'amount' => $this->advAmount,
                'mode' => $this->advMode,
                'remarks' => $this->advRemarks,
            ]);
            $this->advAmount = '0.00';
            $this->advRemarks = '';
            $this->dispatch('mandi-toast', type: 'success', message: 'Supplier advance recorded.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function createLoan(): void
    {
        $this->authorizeWrite();

        if (! $this->supplierId || (float) $this->loanPrincipal <= 0) {
            $this->dispatch('mandi-toast', type: 'error', message: 'Select a supplier and enter principal amount greater than 0.');

            return;
        }

        try {
            app(SupplierFinanceService::class)->createLoan([
                'supplier_id' => $this->supplierId,
                'principal_amount' => $this->loanPrincipal,
                'interest_rate_percent' => $this->loanRate,
                'interest_type' => $this->loanType,
            ]);
            $this->loanPrincipal = '0.00';
            $this->dispatch('mandi-toast', type: 'success', message: 'Supplier loan created.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function updatedActiveTab(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSupplierId(): void
    {
        $this->resetPage();
    }

    protected function getViewData(): array
    {
        $cid = TenantContext::companyId();
        $search = trim($this->search);

        $unpaidPattis = $this->activeTab === 'payments'
            ? Patti::query()
                ->where('company_id', $cid)
                ->with('supplier')
                ->where('status', PattiStatus::FINAL)
                ->whereColumn('net_payable', '>', 'paid_amount')
                ->when($this->supplierId, fn ($q) => $q->where('supplier_id', $this->supplierId))
                ->when($search !== '', function ($q) use ($search): void {
                    $s = '%' . $search . '%';
                    $q->where(fn ($sub) => $sub->where('patti_no', 'like', $s)
                        ->orWhereHas('supplier', fn ($pq) => $pq->where('name', 'like', $s)->orWhere('code', 'like', $s)));
                })
                ->orderByDesc('patti_date')
                ->paginate(15, ['*'], 'paymentsPage')
            : collect();

        $advances = $this->activeTab === 'advances'
            ? SupplierAdvance::query()
                ->where('company_id', $cid)
                ->with('supplier')
                ->when($this->supplierId, fn ($q) => $q->where('supplier_id', $this->supplierId))
                ->when($search !== '', function ($q) use ($search): void {
                    $s = '%' . $search . '%';
                    $q->where(fn ($sub) => $sub->where('advance_no', 'like', $s)
                        ->orWhereHas('supplier', fn ($pq) => $pq->where('name', 'like', $s)->orWhere('code', 'like', $s)));
                })
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'advancesPage')
            : collect();

        $loans = $this->activeTab === 'loans'
            ? SupplierLoan::query()
                ->where('company_id', $cid)
                ->with('supplier')
                ->when($this->supplierId, fn ($q) => $q->where('supplier_id', $this->supplierId))
                ->when($search !== '', function ($q) use ($search): void {
                    $s = '%' . $search . '%';
                    $q->where(fn ($sub) => $sub->where('loan_no', 'like', $s)
                        ->orWhereHas('supplier', fn ($pq) => $pq->where('name', 'like', $s)->orWhere('code', 'like', $s)));
                })
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'loansPage')
            : collect();

        return [
            'suppliers' => Party::query()->where('company_id', $cid)->whereIn('type', [PartyType::SUPPLIER->value, PartyType::BOTH->value])->orderBy('name')->get(),
            'unpaidPattis' => $unpaidPattis,
            'advances' => $advances,
            'loans' => $loans,
            'paymentModes' => PaymentMode::cases(),
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.supplier-finance', $this->getViewData());
    }
}
