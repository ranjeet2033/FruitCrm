<?php

use App\Enums\PartyType;
use App\Enums\VoucherStatus;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\FinancialYear;
use App\Models\IncentivePlan;
use App\Models\Labour;
use App\Models\PayrollRun;
use App\Models\Salesman;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AccountService;
use App\Services\PayrollAndLabourService;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    TenantContext::reset();
    $this->seed([
        RolePermissionSeeder::class,
        MandiFoundationSeeder::class,
        ChartOfAccountsSeeder::class,
    ]);
});

afterEach(function () {
    TenantContext::reset();
});

function setupPayrollAuditContext(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $monthlyEmp = Employee::create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'emp_code' => 'EMP-M1',
        'name' => 'Monthly Munim',
        'salary_type' => 'monthly',
        'basic_salary' => '15000.00',
        'daily_rate' => '0.00',
        'is_active' => true,
    ]);

    $dailyEmp = Employee::create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'emp_code' => 'EMP-D1',
        'name' => 'Daily Helper',
        'salary_type' => 'daily',
        'basic_salary' => '0.00',
        'daily_rate' => '400.00',
        'is_active' => true,
    ]);

    $labour = Labour::create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Raju Hamal',
        'rate_per_crate' => '5.00',
        'is_active' => true,
    ]);

    return compact('company', 'branch', 'fy', 'owner', 'monthlyEmp', 'dailyEmp', 'labour');
}

test('manual salary calculation, advance recovery, duplicate payroll/payment guards, and payslip pdf work', function () {
    $ctx = setupPayrollAuditContext();
    $this->actingAs($ctx['owner']);

    $svc = app(PayrollAndLabourService::class);

    // Attendance for June 2026 (30 days):
    // Monthly emp: 2 absent + 1 half_day = 2.5 absent => 27.5 payable => 15000/30 * 27.5 = 13750.00
    $svc->markAttendance($ctx['monthlyEmp']->id, '2026-06-01', 'absent');
    $svc->markAttendance($ctx['monthlyEmp']->id, '2026-06-02', 'absent');
    $svc->markAttendance($ctx['monthlyEmp']->id, '2026-06-03', 'half_day');

    // Daily emp: 10 present days => 400 * 10 = 4000.00
    for ($d = 1; $d <= 10; $d++) {
        $svc->markAttendance($ctx['dailyEmp']->id, sprintf('2026-06-%02d', $d), 'present');
    }

    // Advance 1000.00 to monthly emp
    $svc->giveEmployeeAdvance($ctx['monthlyEmp']->id, '1000.00', '2026-06-05', 'Medical advance');

    // Bonus 500, Deduction 250 => 13750 + 500 - 250 - 1000 = 13000.00 net
    $runs = $svc->generateMonthlyPayroll(
        2026,
        6,
        [$ctx['monthlyEmp']->id => '500.00'],
        [$ctx['monthlyEmp']->id => '250.00']
    );

    $mRun = $runs->firstWhere('employee_id', $ctx['monthlyEmp']->id);
    $dRun = $runs->firstWhere('employee_id', $ctx['dailyEmp']->id);

    expect($mRun->gross_salary)->toBe('13750.00')
        ->and($mRun->advance_recovery)->toBe('1000.00')
        ->and($mRun->net_salary)->toBe('13000.00')
        ->and($dRun->gross_salary)->toBe('4000.00')
        ->and($dRun->net_salary)->toBe('4000.00');

    // Pay monthly run -> posts voucher & recovers advance
    $paidRun = $svc->payPayroll($mRun, '2026-06-30', 'bank');
    expect($paidRun->status)->toBe('paid')
        ->and($paidRun->voucher_id)->not->toBeNull();

    $staffAdv = Account::where('code', 'STAFF_ADV')->firstOrFail();
    $salaryAcc = Account::where('code', 'SALARY')->firstOrFail();
    $acctSvc = app(AccountService::class);
    expect($acctSvc->getAccountBalance($staffAdv)['closing_amount'])->toBe('0.00')
        ->and($acctSvc->getAccountBalance($salaryAcc)['closing_amount'])->toBe('14000.00');

    // Duplicate payment is blocked
    expect(fn () => $svc->payPayroll($paidRun, '2026-06-30', 'bank'))
        ->toThrow(ValidationException::class);

    // Re-generating payroll does NOT overwrite already-paid run back to draft!
    $svc->generateMonthlyPayroll(2026, 6);
    expect($paidRun->fresh()->status)->toBe('paid');

    // Payslip PDF renders cleanly
    $this->get(route('payroll.payslip.pdf', ['payroll' => $paidRun->id]))
        ->assertOk();
});

test('labour work, negative guards, and RBAC are enforced', function () {
    $ctx = setupPayrollAuditContext();
    $this->actingAs($ctx['owner']);

    $svc = app(PayrollAndLabourService::class);

    expect(fn () => $svc->giveEmployeeAdvance($ctx['monthlyEmp']->id, 0))->toThrow(ValidationException::class);
    expect(fn () => $svc->recordLabourWork($ctx['labour']->id, -5))->toThrow(ValidationException::class);
    expect(fn () => $svc->generateMonthlyPayroll(2026, 6, [$ctx['monthlyEmp']->id => -50]))->toThrow(ValidationException::class);

    // Labour work log + weekly settlement (30 crates * Rs 5 = 150.00)
    $svc->recordLabourWork($ctx['labour']->id, 12, '2026-06-08');
    $svc->recordLabourWork($ctx['labour']->id, 18, '2026-06-09');
    $res = $svc->settleLabourWeek($ctx['labour']->id, '2026-06-07', '2026-06-13', '2026-06-13');
    expect($res['total_crates'])->toBe('30.000')
        ->and($res['total_amount'])->toBe('150.00')
        ->and($res['voucher_id'])->not->toBeNull();

    // Re-settling same week settles 0.00 (no duplicate payment)
    $res2 = $svc->settleLabourWeek($ctx['labour']->id, '2026-06-07', '2026-06-13', '2026-06-13');
    expect($res2['total_amount'])->toBe('0.00')
        ->and($res2['voucher_id'])->toBeNull();

    // Gate Operator blocked 403 on /staff
    $gateOp = User::where('email', 'gate@mandierp.local')->first();
    if ($gateOp) {
        $this->actingAs($gateOp)->get('/staff')->assertForbidden();
    }
});
