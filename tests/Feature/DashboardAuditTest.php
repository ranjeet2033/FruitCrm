<?php

declare(strict_types=1);

use App\Enums\PartyType;
use App\Livewire\Dashboard\DashboardPage;
use App\Livewire\Layout\TopBar;
use App\Models\Branch;
use App\Models\Challan;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Lot;
use App\Models\Party;
use App\Models\Receipt;
use App\Models\Sale;
use App\Models\Unit;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function setupDashboardContext(): array
{
    test()->seed(RolePermissionSeeder::class);

    $company = Company::query()->create(['name' => 'Dash Mandi', 'code' => 'DMN', 'currency' => 'INR', 'is_active' => true]);
    $branch1 = Branch::query()->create(['company_id' => $company->id, 'name' => 'Main Yard', 'code' => 'MAIN', 'is_default' => true, 'is_main' => true, 'is_active' => true]);
    $branch2 = Branch::query()->create(['company_id' => $company->id, 'name' => 'Sub Yard', 'code' => 'SUB', 'is_default' => false, 'is_main' => false, 'is_active' => true]);
    $fy1 = FinancialYear::query()->create(['company_id' => $company->id, 'name' => '2026-27', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31', 'is_current' => true, 'status' => 'open']);
    $fy2 = FinancialYear::query()->create(['company_id' => $company->id, 'name' => '2025-26', 'start_date' => '2025-04-01', 'end_date' => '2026-03-31', 'is_current' => false, 'status' => 'closed', 'is_closed' => true]);

    $owner = User::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch1->id,
        'default_branch_id' => $branch1->id,
        'name' => 'Dash Owner',
        'email' => 'dash-owner@mandierp.local',
        'password' => Hash::make('password'),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $owner->syncRoles(['Owner']);

    $gate = User::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch1->id,
        'default_branch_id' => $branch1->id,
        'name' => 'Dash Gate',
        'email' => 'dash-gate@mandierp.local',
        'password' => Hash::make('password'),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $gate->syncRoles(['Gate Operator']);

    return compact('company', 'branch1', 'branch2', 'fy1', 'fy2', 'owner', 'gate');
}

test('dashboard KPIs, date filter, and onboarding match database records', function (): void {
    $ctx = setupDashboardContext();
    TenantContext::setCompanyId($ctx['company']->id);
    TenantContext::setBranchId($ctx['branch1']->id);
    TenantContext::setFinancialYearId($ctx['fy1']->id);

    $group = ItemGroup::query()->create(['company_id' => $ctx['company']->id, 'name' => 'Fruit', 'is_active' => true]);
    $unit = Unit::query()->create(['company_id' => $ctx['company']->id, 'name' => 'Kg', 'short_name' => 'kg', 'type' => 'weight', 'conversion_to_kg' => 1]);
    $item = Item::query()->create(['company_id' => $ctx['company']->id, 'name' => 'Mango', 'code' => 'MNG', 'group_id' => $group->id, 'base_unit_id' => $unit->id, 'is_active' => true]);
    $buyer = Party::query()->create(['company_id' => $ctx['company']->id, 'type' => PartyType::CUSTOMER, 'code' => 'CUS-1', 'name' => 'Buyer One', 'is_active' => true]);

    $today = now()->toDateString();
    $yesterday = now()->subDay()->toDateString();

    Challan::query()->create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch1']->id,
        'financial_year_id' => $ctx['fy1']->id,
        'challan_no' => 'CH-001',
        'date' => $today,
        'total_net_weight' => 250.500,
        'status' => 'confirmed',
    ]);

    Sale::query()->create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch1']->id,
        'financial_year_id' => $ctx['fy1']->id,
        'bill_no' => 'SL-001',
        'date' => $today,
        'customer_id' => $buyer->id,
        'sub_total' => 5000,
        'total' => 5000,
        'paid_amount' => 1500,
        'balance_amount' => 3500,
        'payment_mode' => 'credit',
        'status' => 'active',
    ]);

    Sale::query()->create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch1']->id,
        'financial_year_id' => $ctx['fy1']->id,
        'bill_no' => 'SL-002',
        'date' => $yesterday,
        'customer_id' => $buyer->id,
        'sub_total' => 2000,
        'total' => 2000,
        'paid_amount' => 2000,
        'balance_amount' => 0,
        'payment_mode' => 'cash',
        'status' => 'active',
    ]);

    Receipt::query()->create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch1']->id,
        'financial_year_id' => $ctx['fy1']->id,
        'receipt_no' => 'RC-001',
        'date' => $today,
        'party_id' => $buyer->id,
        'amount' => 1500,
        'mode' => 'cash',
    ]);

    $this->actingAs($ctx['owner']);

    Livewire::test(DashboardPage::class)
        ->assertViewHas('todayInwardKg', 250.5)
        ->assertViewHas('todaySalesRs', 5000.0)
        ->assertViewHas('todayReceiptsRs', 1500.0)
        ->assertViewHas('pendingUgrahiRs', 3500.0)
        ->assertViewHas('onboardingPercent', 100)
        ->set('selectedDate', $yesterday)
        ->assertViewHas('todaySalesRs', 2000.0)
        ->assertViewHas('todayInwardKg', 0.0);
});

test('dashboard hides unauthorized KPI cards from restricted roles and topbar switches context cleanly', function (): void {
    $ctx = setupDashboardContext();
    TenantContext::setCompanyId($ctx['company']->id);
    TenantContext::setBranchId($ctx['branch1']->id);
    TenantContext::setFinancialYearId($ctx['fy1']->id);

    // Gate Operator should NOT see Sales or Collection KPI links/cards
    $this->actingAs($ctx['gate']);
    Livewire::test(DashboardPage::class)
        ->assertSee(route('inward.challans.index'))
        ->assertDontSee(route('sales.index'))
        ->assertDontSee(route('collection.dashboard'))
        ->assertDontSee('Pending Pattis');

    // Owner TopBar switches branch, FY, and language cleanly
    $this->actingAs($ctx['owner']);
    Livewire::test(TopBar::class)
        ->set('selectedBranchId', $ctx['branch2']->id)
        ->assertDispatched('context-switched')
        ->set('selectedFinancialYearId', $ctx['fy2']->id)
        ->assertDispatched('context-switched')
        ->call('switchLanguage', 'hi');

    expect($ctx['owner']->fresh()->locale?->value)->toBe('hi');
});
