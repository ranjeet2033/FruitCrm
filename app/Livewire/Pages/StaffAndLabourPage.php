<?php

namespace App\Livewire\Pages;

use App\Models\Employee;
use App\Models\Labour;
use App\Models\LabourWorkLog;
use App\Models\PayrollRun;
use App\Services\PayrollAndLabourService;
use App\Support\TenantContext;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class StaffAndLabourPage extends Component
{
    use WithPagination;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected string $view = 'livewire.pages.staff-and-labour';

    public string $activeTab = 'payroll';

    public int $year = 2026;

    public int $month = 5;

    public string $attendanceDate = '';

    // New Employee
    public string $empCode = '';

    public string $empName = '';

    public string $empSalaryType = 'monthly';

    public string $empBasicSalary = '15000.00';

    // Staff Advance
    public ?int $advEmpId = null;

    public string $advAmount = '0.00';

    // Labour Work
    public ?int $labourId = null;

    public string $labourCrates = '0';

    public string $labourFrom = '';

    public string $labourTo = '';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('m17_m18.staff_and_labour');
    }

    public function getTitle(): string
    {
        return __('m17_m18.staff_and_labour');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('staff.view')
            || auth()->user()?->can('staff.manage')
            || auth()->user()?->hasAnyRole(['Owner', 'Super Admin'])
            ?? false;
    }

    public function updatedYear(): void
    {
        $this->resetPage('payrollPage');
    }

    public function updatedMonth(): void
    {
        $this->resetPage('payrollPage');
    }

    public function mount(): void
    {
        $this->year = (int) now()->format('Y');
        $this->month = (int) now()->format('m');
        $this->attendanceDate = now()->toDateString();
        $this->labourFrom = now()->startOfWeek()->toDateString();
        $this->labourTo = now()->endOfWeek()->toDateString();
    }

    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('staff.manage') || $user->can('staff.create')),
            403
        );
    }

    public function createEmployee(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();
        $this->validate([
            'empCode' => ['nullable', 'string', 'max:30'],
            'empName' => ['required', 'string', 'max:120'],
            'empSalaryType' => ['required', 'in:monthly,daily'],
            'empBasicSalary' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            Employee::query()->create([
                'company_id' => TenantContext::companyId(),
                'branch_id' => TenantContext::branchId(),
                'emp_code' => trim($this->empCode) !== '' ? trim($this->empCode) : ('EMP-' . random_int(100, 999)),
                'name' => trim($this->empName),
                'salary_type' => $this->empSalaryType,
                'basic_salary' => $this->empBasicSalary,
                'daily_rate' => $this->empSalaryType === 'daily' ? $this->empBasicSalary : 0,
                'is_active' => true,
            ]);
            $this->empCode = '';
            $this->empName = '';
            $this->dispatch('mandi-toast', type: 'success', message: 'Employee created.');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->addError('empName', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function markAllPresent(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();
        $this->validate([
            'attendanceDate' => ['required', 'date'],
        ]);

        try {
            $cnt = app(PayrollAndLabourService::class)->markAllPresent($this->attendanceDate);
            $this->dispatch('mandi-toast', type: 'success', message: "Marked {$cnt} employees present.");
        } catch (\Throwable $e) {
            $this->addError('attendanceDate', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function giveAdvance(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();
        $this->validate([
            'advEmpId' => ['required', 'integer', 'exists:employees,id'],
            'advAmount' => ['required', 'numeric', 'gt:0'],
        ]);

        try {
            app(PayrollAndLabourService::class)->giveEmployeeAdvance($this->advEmpId, $this->advAmount);
            $this->advAmount = '0.00';
            $this->dispatch('mandi-toast', type: 'success', message: 'Staff advance recorded.');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->addError('advAmount', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function generatePayroll(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();
        $this->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        try {
            app(PayrollAndLabourService::class)->generateMonthlyPayroll($this->year, $this->month);
            $this->resetPage('payrollPage');
            $this->dispatch('mandi-toast', type: 'success', message: "Generated payroll for {$this->month}/{$this->year}.");
        } catch (\Throwable $e) {
            $this->addError('year', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function payPayroll(int $runId): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();

        try {
            $run = PayrollRun::query()
                ->where('company_id', TenantContext::companyId())
                ->findOrFail($runId);
            app(PayrollAndLabourService::class)->payPayroll($run);
            $this->dispatch('mandi-toast', type: 'success', message: 'Salary paid & posted.');
        } catch (\Throwable $e) {
            $this->addError('payroll', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function addLabourWork(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();
        $this->validate([
            'labourId' => ['required', 'integer', 'exists:labours,id'],
            'labourCrates' => ['required', 'numeric', 'gt:0'],
            'attendanceDate' => ['required', 'date'],
        ]);

        try {
            app(PayrollAndLabourService::class)->recordLabourWork($this->labourId, $this->labourCrates, $this->attendanceDate);
            $this->labourCrates = '0';
            $this->resetPage('labourPage');
            $this->dispatch('mandi-toast', type: 'success', message: 'Labour work logged.');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->addError('labourCrates', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function settleLabour(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();
        $this->validate([
            'labourId' => ['required', 'integer', 'exists:labours,id'],
            'labourFrom' => ['required', 'date'],
            'labourTo' => ['required', 'date', 'after_or_equal:labourFrom'],
        ]);

        try {
            $res = app(PayrollAndLabourService::class)->settleLabourWeek($this->labourId, $this->labourFrom, $this->labourTo);
            $this->resetPage('labourPage');
            $this->dispatch('mandi-toast', type: 'success', message: "Settled Rs. {$res['total_amount']} for {$res['total_crates']} crates.");
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->addError('labourFrom', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    protected function getViewData(): array
    {
        $companyId = TenantContext::companyId();

        return [
            'employees' => Employee::query()
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->orderBy('emp_code')
                ->get(),
            'runs' => PayrollRun::query()
                ->with('employee')
                ->where('company_id', $companyId)
                ->where('year', $this->year)
                ->where('month', $this->month)
                ->orderBy('id')
                ->paginate(20, ['*'], 'payrollPage'),
            'labours' => Labour::query()
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'labourLogs' => LabourWorkLog::query()
                ->with('labour')
                ->where('company_id', $companyId)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'labourPage'),
            'incentives' => $this->activeTab === 'incentives'
                ? app(PayrollAndLabourService::class)->monthlyIncentiveStatement($this->year, $this->month)
                : collect(),
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.staff-and-labour', $this->getViewData());
    }
}
