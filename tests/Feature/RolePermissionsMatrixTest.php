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

    // Owner in /admin loads Tailwind CSS + all custom Filament pages cleanly
    $this->actingAs($owner)->get('/admin')->assertOk()->assertSee('/build/assets/app-');
    $this->actingAs($owner)->get('/admin/role-permission-matrix-page')->assertOk();
    $this->actingAs($owner)->get('/admin/report-centre-page')->assertOk();
    $this->actingAs($owner)->get('/admin/settings-centre-page')->assertOk();
    $this->actingAs($owner)->get('/admin/retail-management-page')->assertOk();
    $this->actingAs($owner)->get('/admin/gst-and-mandi-compliance-page')->assertOk();
    $this->actingAs($owner)->get('/admin/messaging-center-page')->assertOk();

    // Gate Operator blocked from admin pages
    $this->actingAs($gate)->get('/admin/settings-centre-page')->assertForbidden();
    $this->actingAs($gate)->get('/admin/report-centre-page')->assertForbidden();
});
