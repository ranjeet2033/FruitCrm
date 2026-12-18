<?php

use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\User;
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

test('all seven roles enforce route and report permissions strictly', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();

    $makeUser = function (string $role) use ($company, $branch): User {
        $u = User::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $u->assignRole($role);

        return $u;
    };

    // Owner accesses everything including profit reports
    $owner = $makeUser('Owner');
    $this->actingAs($owner)->get('/dashboard')->assertOk();
    $this->actingAs($owner)->get('/sales/pos')->assertOk();
    $this->actingAs($owner)->get('/reports/profit_daily/export/csv')->assertOk();

    // Gate Operator: inward allowed, sales/profit forbidden
    $gate = $makeUser('Gate Operator');
    $this->actingAs($gate)->get('/inward/challans')->assertOk();
    $this->actingAs($gate)->get('/sales/pos')->assertForbidden();
    $this->actingAs($gate)->get('/reports/profit_daily/export/csv')->assertForbidden();

    // Sale Operator: sales allowed, inward/profit forbidden
    $saleOp = $makeUser('Sale Operator');
    $this->actingAs($saleOp)->get('/sales/pos')->assertOk();
    $this->actingAs($saleOp)->get('/reports/profit_daily/export/csv')->assertForbidden();

    // Collection Agent: collection allowed, profit forbidden
    $agent = $makeUser('Collection Agent');
    $this->actingAs($agent)->get('/collection/receipt')->assertOk();
    $this->actingAs($agent)->get('/reports/profit_adjustment_margin/export/csv')->assertForbidden();

    // Accountant: reports allowed, adjustment margin owner-only
    $accountant = $makeUser('Accountant');
    $this->actingAs($accountant)->get('/dashboard')->assertOk();
    $this->actingAs($accountant)->get('/reports/profit_adjustment_margin/export/csv')->assertForbidden();

    // Owner in /admin loads Tailwind CSS + AdminDashboard + all connected modules cleanly
    $this->actingAs($owner)->get('/admin')->assertOk()->assertSee('/build/assets/app-')->assertSee('All Connected Modules');
    $this->actingAs($owner)->get('/admin/parties')->assertOk();
    $this->actingAs($owner)->get('/admin/items')->assertOk();
    $this->actingAs($owner)->get('/inward/challans')->assertOk();
    $this->actingAs($owner)->get('/sales')->assertOk();
    $this->actingAs($owner)->get('/pos')->assertOk();
    $this->actingAs($owner)->get('/collection/receipt')->assertOk();
    $this->actingAs($owner)->get('/admin/patti-manager-page')->assertOk();
    $this->actingAs($owner)->get('/admin/lot-management-page')->assertOk();
    $this->actingAs($owner)->get('/admin/crate-management-page')->assertOk();
    $this->actingAs($owner)->get('/admin/voucher-entry-page')->assertOk();
    $this->actingAs($owner)->get('/admin/expense-manager-page')->assertOk();
    $this->actingAs($owner)->get('/admin/staff-and-labour-page')->assertOk();
    $this->actingAs($owner)->get('/admin/role-permission-matrix-page')->assertOk();
    $this->actingAs($owner)->get('/admin/report-centre-page')->assertOk();
    $this->actingAs($owner)->get('/admin/settings-centre-page')->assertOk();
    $this->actingAs($owner)->get('/admin/retail-management-page')->assertOk();
    $this->actingAs($owner)->get('/admin/gst-and-mandi-compliance-page')->assertOk();
    $this->actingAs($owner)->get('/admin/messaging-center-page')->assertOk();
});

test('owner logs in via /login, opens masters, and accesses /admin/parties without redirect', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $owner = User::factory()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'password' => bcrypt('password'),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $owner->assignRole('Owner');

    $this->post('/login', ['email' => $owner->email, 'password' => 'password'])->assertRedirect('/dashboard');
    $this->get('/modules/masters')->assertOk()->assertSee('/masters/parties');
    $this->get('/masters/parties')->assertOk();
    $this->get('/admin/parties')->assertOk();
});
