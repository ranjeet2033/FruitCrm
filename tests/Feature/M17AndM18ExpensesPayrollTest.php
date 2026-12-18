<?php

use App\Enums\ApprovalStatus;
use App\Enums\ChargeBasis;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\ExpenseHead;
use App\Models\FinancialYear;
use App\Models\Labour;
use App\Models\RecurringExpense;
use App\Models\User;
use App\Services\AccountService;
use App\Services\ChargeService;
use App\Services\ExpenseService;
use App\Services\PayrollAndLabourService;
use App\Support\Setting;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;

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

function setupM17M18Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $rentHead = ExpenseHead::query()->create(['company_id' => $company->id, 'branch_id' => $branch->id, 'name' => 'Shop Rent', 'is_active' => true]);
    $labour = Labour::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Raju Gang',
        'rate_per_crate' => '3.50',
        'is_active' => true,
    ]);

    return compact('company', 'branch', 'fy', 'owner', 'rentHead', 'labour');
}

test('payroll for 10 employees with absent days and advance recovery computes exact net', function () {
    $ctx = setupM17M18Context();
    $this->actingAs($ctx['owner']);

    $svc = app(PayrollAndLabourService::class);
    $employees = [];
    for ($i = 1; $i <= 10; $i++) {
        $employees[] = Employee::query()->create([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'emp_code' => 'EMP-' . $i,
            'name' => "Staff {$i}",
            'salary_type' => 'monthly',
            'basic_salary' => '15000.00', // May has 31 days
            'is_active' => true,
        ]);
    }

    // Employee 1: 2 absent days in May 2026 + Rs 2000 advance
    $svc->markAttendance($employees[0]->id, '2026-05-02', 'absent');
    $svc->markAttendance($employees[0]->id, '2026-05-03', 'absent');
    $svc->giveEmployeeAdvance($employees[0]->id, '2000.00', '2026-05-05');

    $runs = $svc->generateMonthlyPayroll(2026, 5);
    expect($runs)->toHaveCount(10);

    $run1 = $runs->firstWhere('employee_id', $employees[0]->id);
    // Gross = 15000 / 31 * 29 = 14032.25; Net = 14032.25 - 2000 = 12032.25
    $expectedGross = bcmul(bcdiv('15000.00', '31', 6), '29.00', 2);
    $expectedNet = bcsub($expectedGross, '2000.00', 2);

    expect($run1->absent_days)->toBe('2.00')
        ->and($run1->gross_salary)->toBe($expectedGross)
        ->and($run1->advance_recovery)->toBe('2000.00')
        ->and($run1->net_salary)->toBe($expectedNet);

    $svc->payPayroll($run1, '2026-05-31', 'bank');
    expect($run1->fresh()->status)->toBe('paid');

    $staffAdvAcc = Account::query()->where('code', 'STAFF_ADV')->firstOrFail();
    expect(app(AccountService::class)->getAccountBalance($staffAdvAcc)['closing_amount'])->toBe('0.00');

    // Payslip PDF opens cleanly
    $pdf = $this->get(route('payroll.payslip.pdf', $run1));
    $pdf->assertOk();
    expect($pdf->headers->get('content-type'))->toContain('application/pdf');
});

test('hamal weekly settlement equals crates x rate for the week', function () {
    $ctx = setupM17M18Context();
    $this->actingAs($ctx['owner']);

    $svc = app(PayrollAndLabourService::class);
    $svc->recordLabourWork($ctx['labour']->id, 100, '2026-05-11');
    $svc->recordLabourWork($ctx['labour']->id, 150, '2026-05-13');
    $svc->recordLabourWork($ctx['labour']->id, 50, '2026-05-15');

    // 300 crates * 3.50 = 1050.00
    $result = $svc->settleLabourWeek($ctx['labour']->id, '2026-05-11', '2026-05-17');
    expect($result['total_crates'])->toBe('300.000')
        ->and($result['total_amount'])->toBe('1050.00');

    $labourExpAcc = Account::query()->where('code', 'LABOUR_EXP')->firstOrFail();
    expect(app(AccountService::class)->getAccountBalance($labourExpAcc)['closing_amount'])->toBe('1050.00');
});

test('recurring rent reminder appears on due date, charge service calculates all bases, and pages load', function () {
    $ctx = setupM17M18Context();
    $this->actingAs($ctx['owner']);

    $rec = RecurringExpense::query()->create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'expense_head_id' => $ctx['rentHead']->id,
        'title' => 'Mandi Shop Rent',
        'amount' => '12000.00',
        'frequency' => 'monthly',
        'next_due_date' => '2026-05-05',
        'is_active' => true,
    ]);

    $expSvc = app(ExpenseService::class);
    expect($expSvc->getDueRecurringReminders('2026-05-04', $ctx['company']->id))->toHaveCount(0)
        ->and($expSvc->getDueRecurringReminders('2026-05-05', $ctx['company']->id))->toHaveCount(1);

    Setting::set('expenses.approval_limit', '20000.00', 'expenses', $ctx['company']->id, $ctx['branch']->id);
    $paid = $expSvc->payRecurring($rec, '2026-05-05');
    expect($paid->approval_status)->toBe(ApprovalStatus::APPROVED)
        ->and($rec->fresh()->next_due_date->toDateString())->toBe('2026-06-05');

    // ChargeService calculations
    $cs = app(ChargeService::class);
    expect($cs->calculate(ChargeBasis::PER_CRATE, 5, qty: 20))->toBe('100.00')
        ->and($cs->calculate(ChargeBasis::PER_KG, 0.5, weight: 200))->toBe('100.00')
        ->and($cs->calculate(ChargeBasis::PERCENT_OF_AMOUNT, 6, amount: 10000))->toBe('600.00')
        ->and($cs->calculate(ChargeBasis::FIXED, 250))->toBe('250.00');

    $this->get('/admin/expense-manager-page')->assertOk();
    $this->get('/admin/staff-and-labour-page')->assertOk();
});
