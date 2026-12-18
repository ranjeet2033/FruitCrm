<?php

use App\Enums\PartyType;
use App\Enums\StoreType;
use App\Livewire\Pos\RetailPosPage;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\LoyaltyAccount;
use App\Models\PosCounter;
use App\Models\RetailStock;
use App\Models\Store;
use App\Models\Unit;
use App\Models\User;
use App\Models\VoucherLine;
use App\Services\PartyService;
use App\Services\RetailPosService;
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

function setupM15Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $shopStore = Store::firstOrCreate(
        ['company_id' => $company->id, 'name' => 'Retail Shop Counter'],
        ['branch_id' => $branch->id, 'type' => StoreType::SHOP, 'is_active' => true]
    );

    $counter = PosCounter::create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'store_id' => $shopStore->id,
        'name' => 'Main Counter',
        'code' => 'POS-1',
        'is_active' => true,
    ]);

    $group = ItemGroup::create(['company_id' => $company->id, 'name' => 'Fruits', 'is_active' => true]);
    $unit = Unit::create(['company_id' => $company->id, 'name' => 'Kilogram', 'short_name' => 'kg', 'type' => 'weight', 'conversion_to_kg' => 1]);

    $apple = Item::create([
        'company_id' => $company->id,
        'name' => 'Shimla Apple',
        'name_hindi' => 'शिमला सेब',
        'code' => 'APL01',
        'group_id' => $group->id,
        'base_unit_id' => $unit->id,
        'gst_percent' => 0,
        'is_active' => true,
    ]);

    $partyService = app(PartyService::class);
    $supplier = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'Kashmir Orchards',
        'mobile' => '9811111111',
    ]);

    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Ramesh Retail Buyer',
        'mobile' => '9822222222',
    ]);

    return compact('company', 'branch', 'fy', 'owner', 'shopStore', 'counter', 'apple', 'supplier', 'customer');
}

test('retail purchase bill increases shop stock and supplier payable', function () {
    $ctx = setupM15Context();
    $this->actingAs($ctx['owner']);

    $service = app(RetailPosService::class);
    $purchase = $service->recordPurchase([
        'date' => now()->toDateString(),
        'supplier_id' => $ctx['supplier']->id,
        'store_id' => $ctx['shopStore']->id,
    ], [[
        'item_id' => $ctx['apple']->id,
        'qty' => 10,
        'weight' => 100.000,
        'rate' => 80.00,
        'gst_percent' => 5.00,
    ]]);

    expect((string) $purchase->sub_total)->toBe('8000.00')
        ->and((string) $purchase->gst_amount)->toBe('400.00')
        ->and((string) $purchase->total)->toBe('8400.00')
        ->and($purchase->voucher_id)->not->toBeNull();

    $stock = RetailStock::where('store_id', $ctx['shopStore']->id)
        ->where('item_id', $ctx['apple']->id)
        ->firstOrFail();

    expect((string) $stock->qty)->toBe('10.000')
        ->and((string) $stock->weight)->toBe('100.000')
        ->and((string) $stock->avg_cost)->toBe('80.00');

    $supplierCredit = VoucherLine::where('voucher_id', $purchase->voucher_id)
        ->where('party_id', $ctx['supplier']->id)
        ->sum('credit');

    expect(number_format((float) $supplierCredit, 2, '.', ''))->toBe('8400.00');
});

test('z report totals equal cash plus upi plus card plus credit sales for the shift', function () {
    $ctx = setupM15Context();
    $this->actingAs($ctx['owner']);

    $service = app(RetailPosService::class);
    $service->setDailyRate($ctx['apple']->id, now()->toDateString(), 120.00);

    $shift = $service->openShift($ctx['counter']->id, $ctx['owner']->id, 1000.00);

    // Sale 1: 2.5 kg @ 120 = 300 (Cash 200 + UPI 100)
    $sale1 = $service->recordSale([
        'date' => now()->toDateString(),
        'shift_id' => $shift->id,
        'counter_id' => $ctx['counter']->id,
        'store_id' => $ctx['shopStore']->id,
        'customer_id' => $ctx['customer']->id,
        'cash_paid' => 200.00,
        'upi_paid' => 100.00,
    ], [[
        'item_id' => $ctx['apple']->id,
        'qty' => 1,
        'weight' => 2.500,
        'rate' => 120.00,
    ]]);

    // Sale 2: 5 kg @ 120 = 600 (Card 250 + Credit 350)
    $service->recordSale([
        'date' => now()->toDateString(),
        'shift_id' => $shift->id,
        'counter_id' => $ctx['counter']->id,
        'store_id' => $ctx['shopStore']->id,
        'customer_id' => $ctx['customer']->id,
        'card_paid' => 250.00,
        'credit_amount' => 350.00,
    ], [[
        'item_id' => $ctx['apple']->id,
        'qty' => 2,
        'weight' => 5.000,
        'rate' => 120.00,
    ]]);

    // Close shift with 1200 counted (1000 opening + 200 cash sales)
    $closed = $service->closeShift($shift, 1200.00, 'Owner');
    $z = $service->getShiftReport($closed);

    expect($z['bill_count'])->toBe(2)
        ->and($z['net_sales'])->toBe('900.00')
        ->and($z['cash_sales'])->toBe('200.00')
        ->and($z['upi_sales'])->toBe('100.00')
        ->and($z['card_sales'])->toBe('250.00')
        ->and($z['credit_sales'])->toBe('350.00')
        ->and($z['expected_cash_in_drawer'])->toBe('1200.00')
        ->and($z['cash_variance'])->toBe('0.00');

    // Verify loyalty points earned (900 / 100 * 1 = 9.00 pts)
    $loyalty = LoyaltyAccount::where('party_id', $ctx['customer']->id)->firstOrFail();
    expect((string) $loyalty->points_balance)->toBe('9.00');

    // Verify receipt prints cleanly in 80mm and GST format
    $this->get(route('pos.receipt', ['sale' => $sale1->id, 'format' => '80mm']))->assertOk()->assertSee($sale1->bill_no);
    $this->get(route('pos.receipt', ['sale' => $sale1->id, 'format' => 'gst']))->assertOk()->assertSee('TAX INVOICE');
});

test('pos livewire component scans item, holds and recalls bill, and handles wastage and delivery', function () {
    $ctx = setupM15Context();
    $this->actingAs($ctx['owner']);

    $service = app(RetailPosService::class);
    $service->setDailyRate($ctx['apple']->id, now()->toDateString(), 100.00);
    $service->recordPurchase([
        'date' => now()->toDateString(),
        'supplier_id' => $ctx['supplier']->id,
        'store_id' => $ctx['shopStore']->id,
    ], [[
        'item_id' => $ctx['apple']->id,
        'qty' => 10,
        'weight' => 50.000,
        'rate' => 70.00,
    ]]);

    $service->openShift($ctx['counter']->id, $ctx['owner']->id, 500.00);

    $lw = Livewire::test(RetailPosPage::class)
        ->set('search', 'APL01')
        ->call('scanBarcodeOrEnter')
        ->assertCount('cart', 1)
        ->set('isHomeDelivery', true)
        ->set('deliveryAddress', 'Sector 14, Gurgaon')
        ->set('deliveryBoyName', 'Raju')
        ->set('cashPaid', '100.00')
        ->call('checkout', 'active');

    expect($lw->errors()->toArray())->toBe([]);

    $sale = \App\Models\RetailSale::latest('id')->firstOrFail();
    expect($sale->is_home_delivery)->toBeTrue()
        ->and($sale->delivery_status)->toBe('new');

    $service->updateDeliveryStatus($sale, 'delivered');
    expect($sale->fresh()->delivery_status)->toBe('delivered');

    // Wastage deducts shop stock
    $service->recordWastage([
        'date' => now()->toDateString(),
        'store_id' => $ctx['shopStore']->id,
        'item_id' => $ctx['apple']->id,
        'qty' => 1,
        'weight' => 2.000,
        'reason_type' => 'rotten',
    ]);

    $stock = RetailStock::where('store_id', $ctx['shopStore']->id)
        ->where('item_id', $ctx['apple']->id)
        ->firstOrFail();

    // 50.000 purchased - 1.000 sold - 2.000 wasted = 47.000
    expect((string) $stock->weight)->toBe('47.000');

    $this->get(route('pos.rates.print'))->assertOk()->assertSee('Shimla Apple');
});

test('retail management page validates purchase and saves daily rates cleanly', function () {
    $ctx = setupM15Context();
    $this->actingAs($ctx['owner']);

    Livewire::test(\App\Livewire\Pages\RetailManagementPage::class)
        ->set('rateInputs.' . $ctx['apple']->id . '.rate_per_kg', '150.00')
        ->call('saveDailyRates')
        ->call('copyPreviousDayRates')
        ->set('activeTab', 'purchase')
        ->call('savePurchase')
        ->assertHasErrors(['supplierId', 'purchaseItemId', 'purchaseRate'])
        ->set('supplierId', $ctx['supplier']->id)
        ->set('purchaseItemId', $ctx['apple']->id)
        ->set('purchaseWeight', '20.000')
        ->set('purchaseRate', '90.00')
        ->call('savePurchase')
        ->assertHasNoErrors();

    expect((string) app(RetailPosService::class)->getTodayRate($ctx['apple']->id)->rate_per_kg)->toBe('150.00');

    // Verify filters & pagination across all tabs
    Livewire::test(\App\Livewire\Pages\RetailManagementPage::class)
        ->set('rateSearch', 'APL01')
        ->assertSee('Shimla Apple')
        ->set('activeTab', 'purchase')
        ->set('purchaseSearch', 'RP-')
        ->set('activeTab', 'stock')
        ->set('stockSearch', 'Shimla')
        ->assertSee('Shimla Apple')
        ->set('activeTab', 'wastage')
        ->set('wastageFilterReason', 'rotten')
        ->set('activeTab', 'deliveries')
        ->set('deliveryStatusFilter', 'new')
        ->assertOk();
});
