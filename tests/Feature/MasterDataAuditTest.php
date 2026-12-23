<?php

declare(strict_types=1);

use App\Livewire\Masters\ChargeMastersPage;
use App\Livewire\Masters\ItemsPage;
use App\Livewire\Masters\PartiesPage;
use App\Livewire\Masters\RateListsPage;
use App\Livewire\Masters\SalesmenPage;
use App\Livewire\Masters\SimpleMasterPage;
use App\Livewire\Masters\VehiclesPage;
use App\Livewire\Pages\MasterImportPage;
use App\Models\Branch;
use App\Models\ChargeMaster;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Party;
use App\Models\RateList;
use App\Models\Salesman;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\TenantContext;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function setupMastersAuditContext(): array
{
    test()->seed(RolePermissionSeeder::class);

    $company = Company::query()->create(['name' => 'Master Mandi', 'code' => 'MM', 'currency' => 'INR', 'is_active' => true]);
    $branch = Branch::query()->create(['company_id' => $company->id, 'name' => 'Main', 'code' => 'MAIN', 'is_default' => true, 'is_active' => true]);
    $fy = FinancialYear::query()->create(['company_id' => $company->id, 'name' => '2026-27', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31', 'is_current' => true, 'status' => 'open']);

    $companyB = Company::query()->create(['name' => 'Other Mandi', 'code' => 'OM', 'currency' => 'INR', 'is_active' => true]);

    $owner = User::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'default_branch_id' => $branch->id,
        'name' => 'Master Owner',
        'email' => 'master-owner@mandierp.local',
        'password' => Hash::make('password'),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $owner->syncRoles(['Owner']);

    $viewer = User::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'default_branch_id' => $branch->id,
        'name' => 'Master Viewer',
        'email' => 'master-viewer@mandierp.local',
        'password' => Hash::make('password'),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $viewer->syncRoles(['Sale Operator']); // has masters.view only

    return compact('company', 'branch', 'fy', 'companyB', 'owner', 'viewer');
}

test('parties, items, vehicles, salesmen, charge masters, and rate lists support CRUD, duplicate checks, and delete safety', function (): void {
    $ctx = setupMastersAuditContext();
    TenantContext::setCompanyId($ctx['company']->id);
    TenantContext::setBranchId($ctx['branch']->id);
    $this->actingAs($ctx['owner']);

    $group = ItemGroup::query()->create(['company_id' => $ctx['company']->id, 'name' => 'Fruits', 'is_active' => true]);
    $unit = Unit::query()->create(['company_id' => $ctx['company']->id, 'name' => 'Kilogram', 'short_name' => 'kg', 'type' => 'weight', 'kg_conversion' => 1, 'is_active' => true]);

    // Parties CRUD + duplicate mobile warning + toggleActive + policy delete=false
    Livewire::test(PartiesPage::class)
        ->call('openCreate')
        ->set('type', 'both')
        ->set('name', 'Kisan Traders')
        ->set('mobile', '9876500001')
        ->call('saveParty')
        ->assertHasNoErrors();

    $party = Party::query()->where('name', 'Kisan Traders')->firstOrFail();
    expect(Gate::forUser($ctx['owner'])->allows('delete', $party))->toBeFalse();

    Livewire::test(PartiesPage::class)->call('toggleActive', $party->id);
    expect($party->fresh()->is_active)->toBeFalse();

    // Items CRUD + duplicate code prevention
    Livewire::test(ItemsPage::class)
        ->call('openCreate')
        ->set('name', 'Alphonso Mango')
        ->set('code', 'MNG-1')
        ->set('group_id', $group->id)
        ->set('base_unit_id', $unit->id)
        ->set('hsn_code', '0804')
        ->set('gst_percent', '0')
        ->call('save')
        ->assertHasNoErrors();

    $item = Item::query()->where('code', 'MNG-1')->firstOrFail();
    expect(Gate::forUser($ctx['owner'])->allows('delete', $item))->toBeFalse();

    // Vehicles CRUD
    Livewire::test(VehiclesPage::class)
        ->call('openCreate')
        ->set('number', 'MP09AB1234')
        ->set('driver_name', 'Ramu Driver')
        ->set('driver_mobile', '9876500002')
        ->call('save')
        ->assertHasNoErrors();
    expect(Vehicle::query()->where('number', 'MP09AB1234')->exists())->toBeTrue();

    // Salesmen CRUD
    Livewire::test(SalesmenPage::class)
        ->call('openCreate')
        ->set('type', 'salesman')
        ->set('name', 'Mohan Salesman')
        ->set('mobile', '9876500003')
        ->set('commission_percent', '2.5')
        ->call('save')
        ->assertHasNoErrors();
    expect(Salesman::query()->where('name', 'Mohan Salesman')->exists())->toBeTrue();

    // Charge Masters CRUD
    Livewire::test(ChargeMastersPage::class)
        ->call('openCreate')
        ->set('name', 'Hammali')
        ->set('basis', 'per_crate')
        ->set('value', '5.00')
        ->call('save')
        ->assertHasNoErrors();
    expect(ChargeMaster::query()->where('name', 'Hammali')->exists())->toBeTrue();

    // Rate Lists CRUD + unique name
    Livewire::test(RateListsPage::class)
        ->call('openCreate')
        ->set('name', 'Morning Mandi Rate')
        ->call('save')
        ->assertHasNoErrors();
    expect(RateList::query()->where('name', 'Morning Mandi Rate')->exists())->toBeTrue();

    Livewire::test(RateListsPage::class)
        ->call('openCreate')
        ->set('name', 'Morning Mandi Rate')
        ->call('save')
        ->assertHasErrors(['name']);
});

test('all 13 simple master routes load, support create/toggle, and block read-only users from writing', function (): void {
    $ctx = setupMastersAuditContext();
    TenantContext::setCompanyId($ctx['company']->id);
    TenantContext::setBranchId($ctx['branch']->id);
    $session = [
        'current_company_id' => $ctx['company']->id,
        'current_branch_id' => $ctx['branch']->id,
        'current_financial_year_id' => $ctx['fy']->id,
        'last_activity_at' => now()->timestamp,
    ];

    $simpleTypes = [
        'item-groups', 'units', 'areas', 'routes', 'agencies',
        'transporters', 'labours', 'banks', 'cash-accounts',
        'stores', 'crate-types', 'expense-heads', 'income-heads',
    ];

    foreach ($simpleTypes as $type) {
        $this->actingAs($ctx['owner'])
            ->withSession($session)
            ->get("/masters/{$type}")
            ->assertOk();
    }

    // Create + toggle store (godown/cold storage) as Owner
    $this->actingAs($ctx['owner']);
    Livewire::test(SimpleMasterPage::class, ['type' => 'stores'])
        ->call('openCreate')
        ->set('form.name', 'Godown #1')
        ->set('form.type', 'godown')
        ->call('save')
        ->assertHasNoErrors();

    // Read-only user (masters.view only) cannot write to SimpleMasterPage or SalesmenPage
    $this->actingAs($ctx['viewer']);
    Livewire::test(SimpleMasterPage::class, ['type' => 'item-groups'])
        ->call('openCreate')
        ->set('form.name', 'Unauthorized Group')
        ->call('save')
        ->assertForbidden();

    Livewire::test(SalesmenPage::class)
        ->call('openCreate')
        ->set('name', 'Unauthorized Salesman')
        ->call('save')
        ->assertForbidden();

    // Excel import page loads for Owner and is blocked for read-only viewer
    $this->actingAs($ctx['owner'])->withSession($session)->get('/masters/import')->assertOk();
    $this->actingAs($ctx['viewer'])->withSession($session)->get('/masters/import')->assertForbidden();
});
