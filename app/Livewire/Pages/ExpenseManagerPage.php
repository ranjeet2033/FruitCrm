<?php

namespace App\Livewire\Pages;

use App\Enums\ApprovalStatus;
use App\Models\Expense;
use App\Models\ExpenseHead;
use App\Models\RecurringExpense;
use App\Models\Vehicle;
use App\Services\ExpenseService;
use App\Support\TenantContext;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ExpenseManagerPage extends Component
{
    use WithPagination;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-receipt-percent';

    protected string $view = 'livewire.pages.expense-manager';

    public string $activeTab = 'entry';

    public string $search = '';

    public ?int $filterHeadId = null;

    public string $fromDate = '';

    public string $toDate = '';

    public string $date = '';

    public ?int $expenseHeadId = null;

    public string $amount = '0.00';

    public string $paymentMode = 'cash';

    public ?int $vehicleId = null;

    public bool $isPettyCash = false;

    public string $remarks = '';

    // Recurring
    public string $recTitle = '';

    public ?int $recHeadId = null;

    public string $recAmount = '0.00';

    public string $recNextDueDate = '';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('m17_m18.expense_manager');
    }

    public function getTitle(): string
    {
        return __('m17_m18.expense_manager');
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
            || $user->can('expenses.view')
            || $user->can('expenses.manage')
        );
    }

    public function mount(): void
    {
        $this->date = now()->toDateString();
        $this->recNextDueDate = now()->toDateString();
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function updatedSearch(): void
    {
        $this->resetPage('expensesPage');
    }

    public function updatedFilterHeadId(): void
    {
        $this->resetPage('expensesPage');
    }

    public function updatedFromDate(): void
    {
        $this->resetPage('expensesPage');
    }

    public function updatedToDate(): void
    {
        $this->resetPage('expensesPage');
    }

    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('expenses.create') || $user->can('expenses.manage')),
            403
        );
    }

    protected function authorizeApprove(): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('expenses.approve') || $user->can('expenses.manage')),
            403
        );
    }

    public function saveExpense(): void
    {
        $this->authorizeWrite();

        $this->validate([
            'date' => ['required', 'date'],
            'expenseHeadId' => ['required', 'integer', 'exists:expense_heads,id'],
            'paymentMode' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        try {
            app(ExpenseService::class)->recordExpense([
                'date' => $this->date,
                'expense_head_id' => $this->expenseHeadId,
                'amount' => $this->amount,
                'payment_mode' => $this->paymentMode,
                'vehicle_id' => $this->vehicleId ?: null,
                'is_petty_cash' => $this->isPettyCash || $this->paymentMode === 'petty_cash',
                'remarks' => $this->remarks ?: null,
            ]);
            $this->amount = '0.00';
            $this->remarks = '';
            $this->resetErrorBag('expense');
            $this->resetPage('expensesPage');
            $this->dispatch('mandi-toast', type: 'success', message: 'Expense recorded.');
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('expense', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('expense', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function approve(int $id): void
    {
        $this->authorizeApprove();

        try {
            app(ExpenseService::class)->approveExpense(Expense::query()->findOrFail($id));
            $this->dispatch('mandi-toast', type: 'success', message: 'Expense approved & posted.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function cancelExpense(int $id): void
    {
        $this->authorizeApprove();

        try {
            app(ExpenseService::class)->cancelExpense(Expense::query()->findOrFail($id), 'Cancelled from Expense Manager');
            $this->dispatch('mandi-toast', type: 'success', message: 'Expense cancelled & voucher reversed.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function saveRecurring(): void
    {
        $this->authorizeWrite();

        $this->validate([
            'recTitle' => ['required', 'string', 'max:255'],
            'recHeadId' => ['required', 'integer', 'exists:expense_heads,id'],
            'recAmount' => ['required', 'numeric', 'min:0.01'],
            'recNextDueDate' => ['required', 'date'],
        ]);

        try {
            RecurringExpense::query()->create([
                'company_id' => TenantContext::companyId(),
                'branch_id' => TenantContext::branchId(),
                'expense_head_id' => $this->recHeadId,
                'title' => $this->recTitle,
                'amount' => $this->recAmount,
                'frequency' => 'monthly',
                'next_due_date' => $this->recNextDueDate,
                'is_active' => true,
            ]);
            $this->recTitle = '';
            $this->recAmount = '0.00';
            $this->resetErrorBag('recurring');
            $this->dispatch('mandi-toast', type: 'success', message: 'Recurring expense saved.');
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('recurring', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('recurring', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function payRecurring(int $id): void
    {
        $this->authorizeWrite();

        try {
            app(ExpenseService::class)->payRecurring(RecurringExpense::query()->findOrFail($id));
            $this->dispatch('mandi-toast', type: 'success', message: 'Recurring expense paid.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    protected function getViewData(): array
    {
        $svc = app(ExpenseService::class);
        $cid = TenantContext::companyId();

        $expensesQuery = Expense::query()
            ->where('company_id', $cid)
            ->when($this->filterHeadId, fn ($q) => $q->where('expense_head_id', $this->filterHeadId))
            ->when($this->fromDate !== '', fn ($q) => $q->whereDate('date', '>=', $this->fromDate))
            ->when($this->toDate !== '', fn ($q) => $q->whereDate('date', '<=', $this->toDate))
            ->when(trim($this->search) !== '', function ($q): void {
                $s = '%' . trim($this->search) . '%';
                $q->where(fn ($sub) => $sub->where('expense_no', 'like', $s)
                    ->orWhere('remarks', 'like', $s)
                    ->orWhereHas('expenseHead', fn ($hq) => $hq->where('name', 'like', $s)));
            });

        $totalFiltered = (string) (clone $expensesQuery)->sum('amount');

        $expenses = (clone $expensesQuery)
            ->with(['expenseHead', 'vehicle'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'expensesPage');

        return [
            'heads' => ExpenseHead::query()->where('company_id', $cid)->where('is_active', true)->orderBy('name')->get(),
            'vehicles' => Vehicle::query()->where('company_id', $cid)->where('is_active', true)->orderBy('number')->get(),
            'expenses' => $expenses,
            'totalFiltered' => $totalFiltered,
            'dueReminders' => $svc->getDueRecurringReminders(),
            'recurrings' => RecurringExpense::query()->where('company_id', $cid)->with('expenseHead')->orderBy('next_due_date')->get(),
            'byHead' => $svc->expenseByHead($this->fromDate ?: null, $this->toDate ?: null),
            'byVehicle' => $svc->vehicleWiseExpense($this->fromDate ?: null, $this->toDate ?: null),
            'pendingStatus' => ApprovalStatus::PENDING,
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.expense-manager', $this->getViewData());
    }
}
