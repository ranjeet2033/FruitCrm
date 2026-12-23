<?php

use App\Enums\DrCr;
use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Livewire\Pages\CustomerBillingPage;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\Store;
use App\Models\User;
use App\Services\AccountService;
use App\Services\ChallanService;
use App\Services\CollectionService;
use App\Services\PartyService;
use App\Services\PrintService;
use App\Services\SaleService;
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

function setupBillingAuditContext(): array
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
        'name' => 'Billing Audit Kisan',
        'mobile' => '9866666601',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Billing Audit Buyer',
        'mobile' => '9866666602',
        'opening_balance' => '1500.00',
        'opening_dr_cr' => DrCr::DR,
    ]);

    $item = Item::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Billing Mango',
        'code' => 'BIL_MNG',
        'default_tare_kg' => '1.000',
        'is_active' => true,
    ]);

    $store = Store::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Billing Shed',
        'type' => 'mandi',
        'is_active' => true,
    ]);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-06-01'],
        lines: [[
            'supplier_id' => $supplier->id,
            'item_id' => $item->id,
            'store_id' => $store->id,
            'qty_units' => 20,
            'gross_weight' => 220,
            'tare_per_unit' => 1.0,
        ]]
    );
    $lot = $challan->lots->firstOrFail();

    return compact('company', 'branch', 'fy', 'user', 'supplier', 'customer', 'item', 'store', 'lot');
}

test('customer outstanding reconciles opening balance, sales, partial payments, receipts, credit notes, and cancelled sales', function () {
    $ctx = setupBillingAuditContext();
    $this->actingAs($ctx['user']);

    $saleService = app(SaleService::class);

    // 1. Opening balance = 1500.00 Dr
    // 2. Credit sale on 2026-06-10: 50 kg @ Rs. 100 = 5000.00, partial cash paid = 1000.00 (net +4000.00)
    $sale1 = $saleService->saveSale(
        header: [
            'date' => '2026-06-10',
            'customer_id' => $ctx['customer']->id,
            'payment_mode' => PaymentMode::CREDIT->value,
            'paid_amount' => '1000.00',
        ],
        lines: [[
            'lot_id' => $ctx['lot']->id,
            'item_id' => $ctx['item']->id,
            'qty' => 5,
            'weight' => 50,
            'rate' => 100,
        ]],
        payments: [['mode' => 'cash', 'amount' => '1000.00']]
    );

    // 3. Another sale on 2026-06-10 that gets cancelled (must NOT affect balance)
    $sale2 = $saleService->saveSale(
        header: [
            'date' => '2026-06-10',
            'customer_id' => $ctx['customer']->id,
            'payment_mode' => PaymentMode::CREDIT->value,
        ],
        lines: [[
            'lot_id' => $ctx['lot']->id,
            'item_id' => $ctx['item']->id,
            'qty' => 2,
            'weight' => 20,
            'rate' => 100,
        ]]
    );
    $saleService->cancelSale($sale2, 'Billing test cancel');

    // 4. Collection receipt of 1200.00 on 2026-06-11
    app(CollectionService::class)->createReceipt([
        'date' => '2026-06-11',
        'party_id' => $ctx['customer']->id,
        'mode' => PaymentMode::CASH->value,
        'amount' => '1200.00',
        'remarks' => 'Part payment',
    ]);

    // 5. Credit Note of 300.00 via CustomerBillingPage on 2026-06-12
    Livewire::test(CustomerBillingPage::class)
        ->set('fromDate', '2026-06-01')
        ->set('toDate', '2026-06-12')
        ->set('customerId', $ctx['customer']->id)
        ->set('date', '2026-06-12')
        ->set('noteType', 'credit_note')
        ->set('noteAmount', '300.00')
        ->set('noteNarration', 'Quality allowance')
        ->call('postNote')
        ->assertHasNoErrors()
        ->call('exportStatementCsv')
        ->assertFileDownloaded();

    // Expected Closing Balance = 1500 + (5000 - 1000) - 1200 - 300 = 4000.00 Dr
    $stmt = app(PrintService::class)->getCustomerStatementData($ctx['customer']->id, '2026-06-01', '2026-06-12');
    expect($stmt['report']['opening_balance'])->toBe('1500.00')
        ->and($stmt['report']['closing_balance'])->toBe('4000.00');

    // Daily consolidated on 2026-06-10 reflects today_bill 5000.00, today_paid 2200.00 (1000 bill + 1200 allocated receipt), closing 5500.00
    $daily = app(PrintService::class)->getCustomerDailyConsolidatedData($ctx['customer']->id, '2026-06-10');
    expect($daily['today_bill'])->toBe('5000.00')
        ->and($daily['today_paid'])->toBe('2200.00')
        ->and($daily['closing_balance'])->toBe('5500.00');
});

test('incorrect customer selection and unauthorized invoice/note access are blocked', function () {
    $ctx = setupBillingAuditContext();
    $this->actingAs($ctx['user']);

    // Passing a supplier-only party to postNote fails validation cleanly
    Livewire::test(CustomerBillingPage::class)
        ->set('customerId', $ctx['supplier']->id)
        ->set('date', '2026-06-12')
        ->set('noteType', 'credit_note')
        ->set('noteAmount', '100.00')
        ->call('postNote')
        ->assertHasErrors(['note']);

    // Gate Operator cannot access billing manager or customer statement/daily routes
    $gateOp = User::where('email', 'gate@mandierp.local')->first();
    if ($gateOp) {
        $this->actingAs($gateOp);
        $this->get(route('billing.manager'))->assertForbidden();
        $this->get(route('billing.daily', ['customer' => $ctx['customer']->id]))->assertForbidden();
        $this->get(route('billing.statement', ['customer' => $ctx['customer']->id]))->assertForbidden();
    }
});
