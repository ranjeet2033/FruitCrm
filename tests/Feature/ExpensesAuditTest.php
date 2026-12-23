<?php

use App\Enums\ApprovalStatus;
use App\Enums\VoucherStatus;
use App\Exceptions\PeriodLockedException;
use App\Livewire\Pages\ExpenseManagerPage;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Company;
use App\Models\DateLock;
use App\Models\ExpenseHead;
use App\Models\FinancialYear;
use App\Models\RecurringExpense;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Voucher;
use App\Services\AccountService;
use App\Services\ExpenseService;
use App\Support\Setting;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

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

function setupExpenseAuditContext(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $rentHead = ExpenseHead::create(['company_id' => $company->id, 'branch_id' => $branch->id, 'name' => 'Shop Rent', 'is_active' => true]);
    $dieselHead = ExpenseHead::create(['company_id' => $company->id, 'branch_id' => $branch->id, 'name' => 'Vehicle Diesel', 'is_active' => true]);
    $vehicle = Vehicle::create(['company_id' => $company->id, 'branch_id' => $branch->id, 'number' => 'MP09EXP11', 'type' => 'Truck', 'is_active' => true]);

    Setting::set('expenses.approval_limit', '10000.00', 'expenses', $company->id, $branch->id);

    return compact('company', 'branch', 'fy', 'owner', 'rentHead', 'dieselHead', 'vehicle');
}

test('cash, bank, vehicle expenses, editing, cancellation, and reports reconcile with cash/bank ledgers', function () {
    $ctx = setupExpenseAuditContext();
    $this->actingAs($ctx['owner']);

    $svc = app(ExpenseService::class);

    // 1. Cash Vehicle Expense (500.00)
    $e1 = $svc->recordExpense([
        'date' => '2026-06-05',
        'expense_head_id' => $ctx['dieselHead']->id,
        'amount' => '500.00',
        'payment_mode' => 'cash',
        'vehicle_id' => $ctx['vehicle']->id,
        'remarks' => 'Diesel',
    ]);

    // 2. Bank Rent Expense (2000.00)
    $e2 = $svc->recordExpense([
        'date' => '2026-06-05',
        'expense_head_id' => $ctx['rentHead']->id,
        'amount' => '2000.00',
        'payment_mode' => 'bank',
        'remarks' => 'Godown rent',
    ]);

    $cashAcc = Account::where('code', 'CASH')->firstOrFail();
    $bankAcc = Account::where('code', 'BANK')->firstOrFail();
    $acctSvc = app(AccountService::class);

    expect($acctSvc->getAccountBalance($cashAcc)['closing_amount'])->toBe('500.00')
        ->and($acctSvc->getAccountBalance($bankAcc)['closing_amount'])->toBe('2000.00');

    // Edit e1 from 500 to 750 -> old voucher cancelled, new voucher posted
    $e1 = $svc->updateExpense($e1, ['amount' => '750.00']);
    expect($acctSvc->getAccountBalance($cashAcc)['closing_amount'])->toBe('750.00');

    // Cancel e2 -> bank balance returns to 0.00
    Livewire::test(ExpenseManagerPage::class)
        ->call('cancelExpense', $e2->id)
        ->assertHasNoErrors();

    expect($e2->fresh()->approval_status)->toBe(ApprovalStatus::REJECTED)
        ->and(Voucher::find($e2->voucher_id)->status)->toBe(VoucherStatus::CANCELLED)
        ->and($acctSvc->getAccountBalance($bankAcc)['closing_amount'])->toBe('0.00');

    // Reports show only approved active expense (750.00)
    $byHead = $svc->expenseByHead('2026-06-01', '2026-06-30');
    $byVeh = $svc->vehicleWiseExpense('2026-06-01', '2026-06-30');
    expect($byHead)->toHaveCount(1)
        ->and((float) $byHead->first()->total_amount)->toBe(750.0)
        ->and($byVeh)->toHaveCount(1)
        ->and((float) $byVeh->first()->total_amount)->toBe(750.0);
});

test('duplicate recurring expense payment, invalid amounts, locked periods, and RBAC are blocked', function () {
    $ctx = setupExpenseAuditContext();
    $this->actingAs($ctx['owner']);

    $svc = app(ExpenseService::class);

    // Zero/negative expense rejected
    expect(fn () => $svc->recordExpense([
        'date' => '2026-06-05',
        'expense_head_id' => $ctx['rentHead']->id,
        'amount' => '0',
    ]))->toThrow(ValidationException::class);

    // Recurring expense: first pay succeeds, immediate duplicate pay for same cycle is blocked!
    $rec = RecurringExpense::create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'expense_head_id' => $ctx['rentHead']->id,
        'title' => 'Monthly Rent',
        'amount' => '3000.00',
        'frequency' => 'monthly',
        'next_due_date' => '2026-06-05',
        'is_active' => true,
    ]);

    $svc->payRecurring($rec, '2026-06-05');
    expect(fn () => $svc->payRecurring($rec->fresh(), '2026-06-05'))->toThrow(ValidationException::class);

    // Locked period blocks expense creation
    DateLock::withoutGlobalScope('company')->create([
        'company_id' => $ctx['company']->id,
        'locked_till_date' => '2026-06-10',
    ]);
    expect(fn () => $svc->recordExpense([
        'date' => '2026-06-09',
        'expense_head_id' => $ctx['rentHead']->id,
        'amount' => '100.00',
    ]))->toThrow(PeriodLockedException::class);

    // Gate Operator blocked 403 on /expenses
    $gateOp = User::where('email', 'gate@mandierp.local')->first();
    if ($gateOp) {
        $this->actingAs($gateOp)->get('/expenses')->assertForbidden();
    }
});
