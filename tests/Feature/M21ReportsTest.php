<?php

use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Enums\PurchaseMode;
use App\Enums\StoreType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Store;
use App\Models\Unit;
use App\Models\User;
use App\Reports\ReportRegistry;
use App\Services\ChallanService;
use App\Services\PartyService;
use App\Services\SaleService;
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

function setupM21Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $store = Store::firstOrCreate(
        ['company_id' => $company->id, 'name' => 'M21 Store'],
        ['branch_id' => $branch->id, 'type' => StoreType::MANDI, 'is_active' => true]
    );

    $group = ItemGroup::create(['company_id' => $company->id, 'name' => 'Veg', 'is_active' => true]);
    $unit = Unit::create(['company_id' => $company->id, 'name' => 'Kilogram', 'short_name' => 'kg', 'type' => 'weight', 'conversion_to_kg' => 1]);
    $item = Item::create([
        'company_id' => $company->id,
        'name' => 'Onion',
        'code' => 'ONI01',
        'group_id' => $group->id,
        'base_unit_id' => $unit->id,
        'gst_percent' => 0,
        'taxability' => 'exempt',
        'is_active' => true,
    ]);

    $partyService = app(PartyService::class);
    $supplier = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'Nashik Farmer',
        'mobile' => '9833000011',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Azadpur Buyer',
        'mobile' => '9833000022',
    ]);

    $challan = app(ChallanService::class)->saveChallan([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'date' => now()->toDateString(),
    ], [[
        'supplier_id' => $supplier->id,
        'item_id' => $item->id,
        'store_id' => $store->id,
        'purchase_mode' => PurchaseMode::COMMISSION->value,
        'qty_units' => 10,
        'gross_weight' => 500,
        'tare_weight' => 0,
    ]]);

    $lot = $challan->lines->first()->lot;

    app(SaleService::class)->saveSale([
        'date' => now()->toDateString(),
        'customer_id' => $customer->id,
        'payment_mode' => PaymentMode::CREDIT,
    ], [[
        'lot_id' => $lot->id,
        'item_id' => $item->id,
        'qty' => 2,
        'weight' => 100,
        'rate' => 25,
    ]]);

    return compact('company', 'branch', 'fy', 'owner', 'customer', 'supplier', 'item');
}

test('smoke test: every report opens, filters, paginates, and exports to excel and pdf without error', function () {
    $ctx = setupM21Context();
    $this->actingAs($ctx['owner']);

    $from = now()->startOfMonth()->toDateString();
    $to = now()->toDateString();
    $reports = ReportRegistry::all();

    expect(count($reports))->toBeGreaterThanOrEqual(55);

    foreach ($reports as $report) {
        $filters = ['from_date' => $from, 'to_date' => $to];
        $page = $report->paginate($filters, 10);
        expect($page)->not->toBeNull();

        $this->get(route('reports.export', ['key' => $report->key(), 'format' => 'excel', 'from_date' => $from, 'to_date' => $to]))
            ->assertOk();

        $this->get(route('reports.export', ['key' => $report->key(), 'format' => 'pdf', 'from_date' => $from, 'to_date' => $to]))
            ->assertOk();
    }
});

test('totals on screen equal totals in export and customer ageing equals ledger outstanding', function () {
    $ctx = setupM21Context();
    $this->actingAs($ctx['owner']);

    $from = now()->startOfMonth()->toDateString();
    $to = now()->toDateString();
    $filters = ['from_date' => $from, 'to_date' => $to];

    $daily = ReportRegistry::find('sales_daily_register');
    $totals = $daily->totals($filters);
    $exportRows = $daily->exportRows($filters);

    $exportSum = array_reduce($exportRows, fn ($carry, $r) => bcadd($carry, number_format((float) $r['total'], 2, '.', ''), 2), '0.00');
    expect($totals['total'])->toBe($exportSum);

    // Customer ageing vs ledger outstanding
    $outstandingRep = ReportRegistry::find('customer_outstanding');
    $ageingRep = ReportRegistry::find('customer_ageing');

    $outRow = $outstandingRep->query(['party_id' => $ctx['customer']->id])->first();
    $ageRow = $ageingRep->query(['party_id' => $ctx['customer']->id])->first();

    expect(number_format((float) $ageRow->total_outstanding, 2, '.', ''))
        ->toBe(number_format((float) $outRow->balance, 2, '.', ''));
});

test('non-owner users cannot view or export profit or adjustment reports', function () {
    $ctx = setupM21Context();
    $gateUser = User::factory()->create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $gateUser->assignRole('Gate Operator');

    $visibleKeys = array_map(fn ($r) => $r->key(), ReportRegistry::forUser($gateUser));
    expect($visibleKeys)->not->toContain('profit_daily')
        ->and($visibleKeys)->not->toContain('profit_adjustment_margin');

    $this->actingAs($gateUser)
        ->get(route('reports.export', ['key' => 'profit_adjustment_margin', 'format' => 'excel']))
        ->assertForbidden();
});
