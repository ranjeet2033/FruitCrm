<?php

namespace App\Livewire\Pages;

use App\Models\Employee;
use App\Models\Labour;
use App\Models\LabourWorkLog;
use App\Models\PayrollRun;
use App\Services\PayrollAndLabourService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class StaffAndLabourPage extends Component
{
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
            || auth()->user()?->hasRole('Owner')
            ?? false;
    }

    public function mount(): void
    {
        $this->year = (int) now()->format('Y');
        $this->month = (int) now()->format('m');
        $this->attendanceDate = now()->toDateString();
        $this->labourFrom = now()->startOfWeek()->toDateString();
        $this->labourTo = now()->endOfWeek()->toDateString();
    }

    public function createEmployee(): void
    {
        if (trim($this->empName) === '') {
            return;
        }
        Employee::query()->create([
            'company_id' => TenantContext::companyId(),
            'branch_id' => TenantContext::branchId(),
            'emp_code' => $this->empCode ?: ('EMP-' . random_int(100, 999)),
            'name' => $this->empName,
            'salary_type' => $this->empSalaryType,
            'basic_salary' => $this->empBasicSalary,
            'daily_rate' => $this->empSalaryType === 'daily' ? $this->empBasicSalary : 0,
            'is_active' => true,
        ]);
        $this->empCode = '';
        $this->empName = '';
        $this->dispatch('mandi-toast', type: 'success', message: 'Employee created.');
    }

    public function markAllPresent(): void
    {
        $cnt = app(PayrollAndLabourService::class)->markAllPresent($this->attendanceDate);
        $this->dispatch('mandi-toast', type: 'success', message: "Marked {$cnt} employees present.");
    }

    public function giveAdvance(): void
    {
        if (! $this->advEmpId || (float) $this->advAmount <= 0) {
            return;
        }
        app(PayrollAndLabourService::class)->giveEmployeeAdvance($this->advEmpId, $this->advAmount);
        $this->advAmount = '0.00';
        $this->dispatch('mandi-toast', type: 'success', message: 'Staff advance recorded.');
    }

    public function generatePayroll(): void
    {
        app(PayrollAndLabourService::class)->generateMonthlyPayroll($this->year, $this->month);
        $this->dispatch('mandi-toast', type: 'success', message: "Generated payroll for {$this->month}/{$this->year}.");
    }

    public function payPayroll(int $runId): void
    {
        app(PayrollAndLabourService::class)->payPayroll(PayrollRun::query()->findOrFail($runId));
        $this->dispatch('mandi-toast', type: 'success', message: 'Salary paid & posted.');
    }

    public function addLabourWork(): void
    {
        if (! $this->labourId || (float) $this->labourCrates <= 0) {
            return;
        }
        app(PayrollAndLabourService::class)->recordLabourWork($this->labourId, $this->labourCrates, $this->attendanceDate);
        $this->labourCrates = '0';
        $this->dispatch('mandi-toast', type: 'success', message: 'Labour work logged.');
    }

    public function settleLabour(): void
    {
        if (! $this->labourId) {
            return;
        }
        $res = app(PayrollAndLabourService::class)->settleLabourWeek($this->labourId, $this->labourFrom, $this->labourTo);
        $this->dispatch('mandi-toast', type: 'success', message: "Settled Rs. {$res['total_amount']} for {$res['total_crates']} crates.");
    }

    protected function getViewData(): array
    {
        return [
            'employees' => Employee::query()->where('is_active', true)->orderBy('emp_code')->get(),
            'runs' => PayrollRun::query()->with('employee')->where('year', $this->year)->where('month', $this->month)->get(),
            'labours' => Labour::query()->where('is_active', true)->orderBy('name')->get(),
            'labourLogs' => LabourWorkLog::query()->with('labour')->orderByDesc('date')->limit(50)->get(),
            'incentives' => $this->activeTab === 'incentives' ? app(PayrollAndLabourService::class)->monthlyIncentiveStatement($this->year, $this->month) : collect(),
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.staff-and-labour', $this->getViewData());
    }
}
