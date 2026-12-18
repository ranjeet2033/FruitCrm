<?php

use App\Livewire\Dashboard\DashboardPage;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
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

test('dashboard shows onboarding checklist, accessibility controls, and demo mode guided tour', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $this->actingAs($owner)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('First 10 Minutes')
        ->assertSee('Text Size')
        ->assertSee('High Contrast');

    Livewire::actingAs($owner)
        ->test(DashboardPage::class)
        ->call('toggleDemoMode')
        ->assertSet('demoMode', true)
        ->assertSee('Guided Tour');
});

test('help page renders 10 how-to guides and keyboard shortcuts cheat sheet', function () {
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    $this->actingAs($owner)
        ->get(route('help'))
        ->assertOk()
        ->assertSee('Keyboard Shortcuts')
        ->assertSee('1. Company & Financial Year Setup')
        ->assertSee('10. Daily Backup, Offline PWA & Portals');
});

test('custom 403 and 404 error views render friendly bilingual messages without raw exceptions', function () {
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    $this->actingAs($owner)
        ->get('/this-route-does-not-exist-anywhere')
        ->assertNotFound()
        ->assertSee('Page Not Found')
        ->assertSee('Go to Dashboard');

    $gateUser = User::factory()->create([
        'company_id' => $owner->company_id,
        'branch_id' => $owner->branch_id,
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $gateUser->assignRole('Gate Operator');

    $this->actingAs($gateUser)
        ->get('/sales/pos')
        ->assertForbidden()
        ->assertSee('Access Restricted');
});
