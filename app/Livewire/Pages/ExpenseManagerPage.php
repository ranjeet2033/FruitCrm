<?php

namespace App\Livewire\Pages;

use App\Enums\ApprovalStatus;
use App\Models\Expense;
use App\Models\ExpenseHead;
use App\Models\RecurringExpense;
use App\Models\Vehicle;
use App\Services\ExpenseService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ExpenseManagerPage extends Component
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-receipt-percent';

        protected string $view = 'livewire.pages.expense-manager';

    public string $activeTab = 'entry';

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
        return auth()->user()?->can('expenses.view')
            || auth()->user()?->can('expenses.manage')
            || auth()->user()?->hasRole('Owner')
            ?? false;
    }

    public function mount(): void
    {
        $this->date = now()->toDateString();
        $this->recNextDueDate = now()->toDateString();
    }

    public function saveExpense(): void
    {
        if (! $this->expenseHeadId || (float) $this->amount <= 0) {
            return;
        }
        app(ExpenseService::class)->recordExpense([
            'date' => $this->date,
            'expense_head_id' => $this->expenseHeadId,
            'amount' => $this->amount,
            'payment_mode' => $this->paymentMode,
            'vehicle_id' => $this->vehicleId,
            'is_petty_cash' => $this->isPettyCash,
            'remarks' => $this->remarks,
        ]);
        $this->amount = '0.00';
        $this->remarks = '';
        $this->dispatch('mandi-toast', type: 'success', message: 'Expense recorded.');
    }

    public function approve(int $id): void
    {
        app(ExpenseService::class)->approveExpense(Expense::query()->findOrFail($id));
        $this->dispatch('mandi-toast', type: 'success', message: 'Expense approved & posted.');
    }

    public function saveRecurring(): void
    {
        if (! $this->recHeadId || trim($this->recTitle) === '' || (float) $this->recAmount <= 0) {
            return;
        }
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
        $this->dispatch('mandi-toast', type: 'success', message: 'Recurring expense saved.');
    }

    public function payRecurring(int $id): void
    {
        app(ExpenseService::class)->payRecurring(RecurringExpense::query()->findOrFail($id));
        $this->dispatch('mandi-toast', type: 'success', message: 'Recurring expense paid.');
    }

    protected function getViewData(): array
    {
        $svc = app(ExpenseService::class);

        return [
            'heads' => ExpenseHead::query()->where('is_active', true)->orderBy('name')->get(),
            'vehicles' => Vehicle::query()->where('is_active', true)->orderBy('number')->get(),
            'expenses' => Expense::query()->with(['expenseHead', 'vehicle'])->orderByDesc('date')->orderByDesc('id')->limit(50)->get(),
            'dueReminders' => $svc->getDueRecurringReminders(),
            'recurrings' => RecurringExpense::query()->with('expenseHead')->orderBy('next_due_date')->get(),
            'byHead' => $svc->expenseByHead(),
            'byVehicle' => $svc->vehicleWiseExpense(),
            'pendingStatus' => ApprovalStatus::PENDING,
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.expense-manager', $this->getViewData());
    }
}
