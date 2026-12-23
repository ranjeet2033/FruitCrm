<?php

declare(strict_types=1);

use App\Livewire\Admin\UsersPage;
use App\Livewire\Pages\RolePermissionMatrixPage;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\FinancialYear;
use App\Models\PayrollRun;
use App\Models\RetailSale;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function setupRbacContext(): array
{
    test()->seed(RolePermissionSeeder::class);

    $companyA = Company::query()->create(['name' => 'Alpha Mandi', 'code' => 'ALP', 'currency' => 'INR', 'is_active' => true]);
    $branchA = Branch::query()->create(['company_id' => $companyA->id, 'name' => 'Alpha Main', 'code' => 'A1', 'is_default' => true, 'is_active' => true]);
    $fyA = FinancialYear::query()->create(['company_id' => $companyA->id, 'name' => '2026-27', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31', 'is_current' => true, 'status' => 'open']);

    $companyB = Company::query()->create(['name' => 'Beta Mandi', 'code' => 'BET', 'currency' => 'INR', 'is_active' => true]);
    $branchB = Branch::query()->create(['company_id' => $companyB->id, 'name' => 'Beta Main', 'code' => 'B1', 'is_default' => true, 'is_active' => true]);

    $ownerA = User::query()->create([
        'company_id' => $companyA->id,
        'branch_id' => $branchA->id,
        'default_branch_id' => $branchA->id,
        'name' => 'Alpha Owner',
        'email' => 'alpha-owner@mandierp.local',
        'password' => Hash::make('password'),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $ownerA->syncRoles(['Owner']);

    return compact('companyA', 'branchA', 'fyA', 'companyB', 'branchB', 'ownerA');
}

test('users page supports create, edit, activate/deactivate and blocks privilege escalation', function (): void {
    $ctx = setupRbacContext();
    TenantContext::setCompanyId($ctx['companyA']->id);
    $this->actingAs($ctx['ownerA']);

    // Create user
    Livewire::test(UsersPage::class)
        ->call('openCreate')
        ->set('name', 'Raju Munim')
        ->set('email', 'raju@mandierp.local')
        ->set('password', 'secret123')
        ->set('role', 'Munim')
        ->set('branch_id', $ctx['branchA']->id)
        ->set('language', 'hi')
        ->call('save')
        ->assertHasNoErrors();

    $raju = User::query()->where('email', 'raju@mandierp.local')->firstOrFail();
    expect($raju->hasRole('Munim'))->toBeTrue()
        ->and($raju->is_active)->toBeTrue()
        ->and($raju->language)->toBe('hi');

    // Edit user + toggleActive
    Livewire::test(UsersPage::class)
        ->call('openEdit', $raju->id)
        ->set('name', 'Raju Senior Munim')
        ->set('role', 'Sale Operator')
        ->call('save')
        ->assertHasNoErrors();

    expect($raju->fresh()->name)->toBe('Raju Senior Munim')
        ->and($raju->fresh()->hasRole('Sale Operator'))->toBeTrue();

    Livewire::test(UsersPage::class)
        ->call('toggleActive', $raju->id);
    expect($raju->fresh()->is_active)->toBeFalse();

    // Owner cannot assign Super Admin role
    Livewire::test(UsersPage::class)
        ->call('openCreate')
        ->set('name', 'Fake Super')
        ->set('email', 'fakesuper@mandierp.local')
        ->set('password', 'secret123')
        ->set('role', 'Super Admin')
        ->call('save')
        ->assertForbidden();

    // Accountant cannot open /settings/users
    $accountant = User::query()->create([
        'company_id' => $ctx['companyA']->id,
        'branch_id' => $ctx['branchA']->id,
        'name' => 'Acc User',
        'email' => 'acc-users@mandierp.local',
        'password' => Hash::make('password'),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $accountant->syncRoles(['Accountant']);

    $this->actingAs($accountant)
        ->withSession(['current_company_id' => $ctx['companyA']->id, 'last_activity_at' => now()->timestamp])
        ->get('/settings/users')
        ->assertForbidden();
});

test('role permission matrix updates permissions cleanly and blocks unauthorized users', function (): void {
    $ctx = setupRbacContext();
    $this->actingAs($ctx['ownerA']);

    $munimRole = Role::query()->where('name', 'Munim')->firstOrFail();

    Livewire::test(RolePermissionMatrixPage::class)
        ->set('selectedRoleId', $munimRole->id)
        ->call('savePermissions')
        ->assertHasNoErrors();

    $manager = User::query()->create([
        'company_id' => $ctx['companyA']->id,
        'branch_id' => $ctx['branchA']->id,
        'name' => 'Manager User',
        'email' => 'mgr-roles@mandierp.local',
        'password' => Hash::make('password'),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $manager->syncRoles(['Manager']);

    $this->actingAs($manager)
        ->withSession(['current_company_id' => $ctx['companyA']->id, 'last_activity_at' => now()->timestamp])
        ->get('/settings/roles')
        ->assertForbidden();
});

test('compliance export, payslip pdf, and retail pos print enforce rbac and company idor', function (): void {
    $ctx = setupRbacContext();
    TenantContext::setCompanyId($ctx['companyA']->id);

    $gate = User::query()->create([
        'company_id' => $ctx['companyA']->id,
        'branch_id' => $ctx['branchA']->id,
        'name' => 'Gate User',
        'email' => 'gate-print@mandierp.local',
        'password' => Hash::make('password'),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $gate->syncRoles(['Gate Operator']);

    $sessionA = [
        'current_company_id' => $ctx['companyA']->id,
        'current_branch_id' => $ctx['branchA']->id,
        'current_financial_year_id' => $ctx['fyA']->id,
        'last_activity_at' => now()->timestamp,
    ];

    // Gate Operator blocked from compliance exports & POS rate board
    $this->actingAs($gate)->withSession($sessionA)->get('/tax/export/gstr1')->assertForbidden();
    $this->actingAs($gate)->withSession($sessionA)->get('/tax/export/ca-pack')->assertForbidden();
    $this->actingAs($gate)->withSession($sessionA)->get('/pos/rates/print')->assertForbidden();

    // Cross-company Payslip & RetailSale print blocked even for Owner A
    $empB = Employee::withoutGlobalScope('company')->create([
        'company_id' => $ctx['companyB']->id,
        'branch_id' => $ctx['branchB']->id,
        'emp_code' => 'EMP-B1',
        'name' => 'Beta Emp',
        'salary_type' => 'monthly',
        'basic_salary' => 10000,
        'is_active' => true,
    ]);

    $payrollB = PayrollRun::withoutGlobalScope('company')->create([
        'company_id' => $ctx['companyB']->id,
        'branch_id' => $ctx['branchB']->id,
        'employee_id' => $empB->id,
        'year' => 2026,
        'month' => 5,
        'total_days' => 31,
        'present_days' => 26,
        'absent_days' => 5,
        'gross_salary' => 10000,
        'advance_recovery' => 0,
        'net_salary' => 10000,
        'status' => 'draft',
    ]);

    $resPayroll = $this->actingAs($ctx['ownerA'])
        ->withSession($sessionA)
        ->get(route('payroll.payslip.pdf', $payrollB));
    expect(in_array($resPayroll->status(), [403, 404], true))->toBeTrue();

    $saleB = RetailSale::withoutGlobalScope('company')->create([
        'company_id' => $ctx['companyB']->id,
        'branch_id' => $ctx['branchB']->id,
        'bill_no' => 'RS-B1',
        'date' => now()->toDateString(),
        'sub_total' => 100,
        'total' => 100,
        'paid_amount' => 100,
        'balance_amount' => 0,
        'payment_mode' => 'cash',
        'status' => 'active',
    ]);

    $resPos = $this->actingAs($ctx['ownerA'])
        ->withSession($sessionA)
        ->get(route('pos.receipt', $saleB));
    expect(in_array($resPos->status(), [403, 404], true))->toBeTrue();
});
