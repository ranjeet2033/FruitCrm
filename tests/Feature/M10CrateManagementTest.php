<?php

use App\Enums\PartyType;
use App\Enums\PurchaseMode;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CrateStock;
use App\Models\CrateType;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\Store;
use App\Models\User;
use App\Services\AccountService;
use App\Services\ChallanService;
use App\Services\CrateService;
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

function setupM10Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $user = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $partyService = app(PartyService::class);
    $supplier = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'M10 Kisan',
        'mobile' => '9822001100',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'M10 Buyer',
        'mobile' => '9822002200',
    ]);

    $item = Item::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Tomato',
        'code' => 'TOM1',
        'is_active' => true,
    ]);

    $store = Store::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Main Shed',
        'type' => 'mandi',
        'is_active' => true,
    ]);

    $crateType = CrateType::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Own Plastic Crate',
        'size' => '20kg',
        'value_amount' => '250.00',
        'is_own' => true,
        'is_active' => true,
    ]);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-05-10'],
        lines: [[
            'supplier_id' => $supplier->id,
            'item_id' => $item->id,
            'store_id' => $store->id,
            'purchase_mode' => PurchaseMode::COMMISSION->value,
            'qty_units' => 30,
            'gross_weight' => 600,
        ]],
        crateEntries: [[
            'crate_type_id' => $crateType->id,
            'supplier_id' => $supplier->id,
            'qty_received' => 30,
        ]],
        confirm: true
    );

    return [
        'company' => $company,
        'branch' => $branch,
        'fy' => $fy,
        'user' => $user,
        'supplier' => $supplier,
        'customer' => $customer,
        'item' => $item,
        'crateType' => $crateType,
        'lot' => $challan->lots->firstOrFail(),
    ];
}

test('issuing 20 crates in sale and receiving 15 back shows balance 5 everywhere', function () {
    $ctx = setupM10Context();
    $this->actingAs($ctx['user']);

    $sale = app(SaleService::class)->saveSale(
        header: ['date' => '2026-05-12', 'customer_id' => $ctx['customer']->id, 'payment_mode' => 'credit'],
        lines: [[
            'lot_id' => $ctx['lot']->id,
            'item_id' => $ctx['item']->id,
            'qty' => 20,
            'weight' => 400,
            'rate' => 30,
        ]],
        crateIssues: [[
            'crate_type_id' => $ctx['crateType']->id,
            'qty' => 20,
        ]]
    );

    // Receive 15 crates back
    app(CrateService::class)->recordTransaction([
        'date' => '2026-05-13',
        'party_id' => $ctx['customer']->id,
        'party_type' => 'customer',
        'crate_type_id' => $ctx['crateType']->id,
        'transaction_type' => 'receive',
        'received' => 15,
        'remarks' => 'Returned 15 crates',
    ]);

    $crateService = app(CrateService::class);
    expect($crateService->getPartyCrateBalance($ctx['customer']->id))->toBe(5.0);

    // Appears in SaleService customer snapshot
    $snap = app(SaleService::class)->getCustomerSnapshot($ctx['customer']->id, $ctx['company']->id);
    expect($snap['crate_balance'])->toBe(5.0);

    // Appears in ageing report
    $reportRow = $crateService->getPartyBalancesWithAgeing('customer')->firstWhere('party_id', $ctx['customer']->id);
    expect($reportRow['balance'])->toBe(5.0);

    // Appears on printed customer bill
    $this->get(route('sales.print', ['sale' => $sale, 'format' => '80mm']))
        ->assertOk()
        ->assertSee('5');
});

test('lost crate charge posts correct accounting entry and settles crate balance', function () {
    $ctx = setupM10Context();
    $this->actingAs($ctx['user']);

    $crateService = app(CrateService::class);
    $crateService->recordOwnCrateStock($ctx['crateType']->id, 50, 'purchase', '2026-05-01');
    $crateService->recordTransaction([
        'date' => '2026-05-10',
        'party_id' => $ctx['customer']->id,
        'party_type' => 'customer',
        'crate_type_id' => $ctx['crateType']->id,
        'transaction_type' => 'issue',
        'issued' => 10,
    ]);

    // Charge 4 lost crates @ Rs. 250 = Rs. 1000.00
    $tx = $crateService->chargeLostCrates($ctx['customer']->id, $ctx['crateType']->id, 4, '2026-05-20');
    expect($tx->charge_amount)->toBe('1000.00')
        ->and($crateService->getPartyCrateBalance($ctx['customer']->id))->toBe(6.0);

    $customerDebtor = Account::query()
        ->where('party_id', $ctx['customer']->id)
        ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Debtors'))
        ->firstOrFail();

    $crateDep = Account::query()->where('code', 'CRATE_DEP')->firstOrFail();

    expect(app(AccountService::class)->getAccountBalance($customerDebtor)['closing_amount'])->toBe('1000.00')
        ->and(app(AccountService::class)->getAccountBalance($crateDep)['closing_amount'])->toBe('1000.00');

    $stock = CrateStock::query()->where('crate_type_id', $ctx['crateType']->id)->firstOrFail();
    expect((float) $stock->lost_damaged_qty)->toBe(4.0);
});

test('crate statement pdf opens and returns to supplier and filament pages work', function () {
    $ctx = setupM10Context();
    $this->actingAs($ctx['user']);

    $crateService = app(CrateService::class);
    $crateService->returnToSupplier($ctx['supplier']->id, $ctx['crateType']->id, 10, 'MP09TR1122', '2026-05-14');

    // Supplier received 30 in setup, returned 10 -> balance -20
    expect($crateService->getPartyCrateBalance($ctx['supplier']->id))->toBe(-20.0);

    $response = $this->get(route('crates.statement.pdf', $ctx['supplier']));
    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and($response->getContent())->toStartWith('%PDF-');

    $this->get('/admin/crate-management-page')->assertOk();
    $this->get('/admin/crate-reports-page')->assertOk();
});
