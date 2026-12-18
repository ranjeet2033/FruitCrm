<?php

namespace App\Filament\Pages;

use App\Models\Employee;
use App\Models\Labour;
use App\Models\LabourWorkLog;
use App\Models\PayrollRun;
use App\Services\PayrollAndLabourService;
use App\Support\TenantContext;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class StaffAndLabourPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 18;

    protected string $view = 'filament.pages.staff-and-labour';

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
        Notification::make()->title('Employee created.')->success()->send();
    }

    public function markAllPresent(): void
    {
        $cnt = app(PayrollAndLabourService::class)->markAllPresent($this->attendanceDate);
        Notification::make()->title("Marked {$cnt} employees present.")->success()->send();
    }

    public function giveAdvance(): void
    {
        if (! $this->advEmpId || (float) $this->advAmount <= 0) {
            return;
        }
        app(PayrollAndLabourService::class)->giveEmployeeAdvance($this->advEmpId, $this->advAmount);
        $this->advAmount = '0.00';
        Notification::make()->title('Staff advance recorded.')->success()->send();
    }

    public function generatePayroll(): void
    {
        app(PayrollAndLabourService::class)->generateMonthlyPayroll($this->year, $this->month);
        Notification::make()->title("Generated payroll for {$this->month}/{$this->year}.")->success()->send();
    }

    public function payPayroll(int $runId): void
    {
        app(PayrollAndLabourService::class)->payPayroll(PayrollRun::query()->findOrFail($runId));
        Notification::make()->title('Salary paid & posted.')->success()->send();
    }

    public function addLabourWork(): void
    {
        if (! $this->labourId || (float) $this->labourCrates <= 0) {
            return;
        }
        app(PayrollAndLabourService::class)->recordLabourWork($this->labourId, $this->labourCrates, $this->attendanceDate);
        $this->labourCrates = '0';
        Notification::make()->title('Labour work logged.')->success()->send();
    }

    public function settleLabour(): void
    {
        if (! $this->labourId) {
            return;
        }
        $res = app(PayrollAndLabourService::class)->settleLabourWeek($this->labourId, $this->labourFrom, $this->labourTo);
        Notification::make()->title("Settled Rs. {$res['total_amount']} for {$res['total_crates']} crates.")->success()->send();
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
}
