<?php

use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Enums\PurchaseMode;
use App\Enums\ReceiptMode;
use App\Enums\StoreType;
use App\Enums\VoucherType;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CrateTransaction;
use App\Models\CrateType;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Lot;
use App\Models\Store;
use App\Models\Unit;
use App\Models\User;
use App\Services\AccountingReportService;
use App\Services\ChallanService;
use App\Services\CollectionService;
use App\Services\CrateService;
use App\Services\PartyService;
use App\Services\PostingService;
use App\Services\SaleService;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;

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

test('integrity test: 5000 transactions keep trial balance, stock ledger, party ledger, and crate balances exact', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);
    $this->actingAs($owner);

    $store = Store::firstOrCreate(
        ['company_id' => $company->id, 'name' => 'Integrity Store'],
        ['branch_id' => $branch->id, 'type' => StoreType::MANDI, 'is_active' => true]
    );
    $group = ItemGroup::create(['company_id' => $company->id, 'name' => 'Veg', 'is_active' => true]);
    $unit = Unit::create(['company_id' => $company->id, 'name' => 'Kg', 'short_name' => 'kg', 'type' => 'weight', 'conversion_to_kg' => 1]);
    $item = Item::create([
        'company_id' => $company->id,
        'name' => 'Potato',
        'code' => 'POT99',
        'group_id' => $group->id,
        'base_unit_id' => $unit->id,
        'gst_percent' => 0,
        'taxability' => 'exempt',
        'is_active' => true,
    ]);

    $crateType = CrateType::firstOrCreate(
        ['company_id' => $company->id, 'name' => 'Plastic Crate'],
        ['size' => '20kg', 'value_amount' => 250, 'is_own' => true]
    );

    $partyService = app(PartyService::class);
    $supplier = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'Integrity Farmer',
        'mobile' => '9877000001',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Integrity Buyer',
        'mobile' => '9877000002',
    ]);

    // Large inward lot (100,000 kg across 5,000 crates)
    $challan = app(ChallanService::class)->saveChallan([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'date' => now()->toDateString(),
    ], [[
        'supplier_id' => $supplier->id,
        'item_id' => $item->id,
        'store_id' => $store->id,
        'purchase_mode' => PurchaseMode::COMMISSION->value,
        'qty_units' => 5000,
        'gross_weight' => 100000,
        'tare_weight' => 0,
    ]]);
    $lot = $challan->lines->first()->lot;

    $saleService = app(SaleService::class);
    $collectionService = app(CollectionService::class);
    $crateService = app(CrateService::class);
    $postingService = app(PostingService::class);

    $cash = Account::where('company_id', $company->id)->where('code', 'CASH')->firstOrFail();
    $commInc = Account::where('company_id', $company->id)->where('code', 'COMM_INC')->firstOrFail();

    $today = now()->toDateString();

    // Execute 5,000 operations: 500 sales + 500 receipts + 500 crate txns + 3,500 accounting postings
    for ($i = 1; $i <= 500; $i++) {
        $saleService->saveSale([
            'date' => $today,
            'customer_id' => $customer->id,
            'payment_mode' => PaymentMode::CREDIT,
        ], [[
            'lot_id' => $lot->id,
            'item_id' => $item->id,
            'qty' => 2,
            'weight' => 20,
            'rate' => 10,
        ]]);

        $collectionService->createReceipt([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'date' => $today,
            'party_id' => $customer->id,
            'amount' => 100.00,
            'mode' => ReceiptMode::CASH->value,
        ]);

        $crateService->recordTransaction([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'date' => $today,
            'party_id' => $customer->id,
            'crate_type_id' => $crateType->id,
            'issued' => 2,
            'received' => 1,
            'ref_type' => 'manual',
        ]);
    }

    for ($j = 1; $j <= 3500; $j++) {
        $postingService->post([
            ['account_id' => $cash->id, 'debit' => '10.00', 'narration' => "Stress #{$j}"],
            ['account_id' => $commInc->id, 'credit' => '10.00', 'narration' => "Stress #{$j}"],
        ], VoucherType::RECEIPT, $today, "Stress #{$j}");
    }

    // 1. Trial balance Dr == Cr
    $tb = app(AccountingReportService::class)->trialBalance($today, $fy->id, $company->id);
    expect($tb['total_debit'])->toBe($tb['total_credit']);

    // 2. Stock ledger equals lot balances and no negative balances
    $lot->refresh();
    $ledgerNet = (float) DB::table('stock_ledger')
        ->where('company_id', $company->id)
        ->where('lot_id', $lot->id)
        ->selectRaw('COALESCE(SUM(weight_in - weight_out), 0) as net')
        ->value('net');

    expect(number_format((float) $lot->balance_weight, 3, '.', ''))
        ->toBe(number_format($ledgerNet, 3, '.', ''))
        ->and((float) $lot->balance_weight)->toBeGreaterThanOrEqual(0);

    // 3. Party ledger equals sum of bills (500 * 200 = 100,000) minus receipts (500 * 100 = 50,000) = 50,000
    $snap = $saleService->getCustomerSnapshot($customer->id, $company->id);
    expect(number_format((float) $snap['outstanding'], 2, '.', ''))->toBe('50000.00');

    // 4. Crate balance equals sum(issued - received) = 500 * (2 - 1) = 500
    $crateBal = $crateService->getPartyCrateBalance($customer->id, $company->id);
    $crateTxnSum = (float) CrateTransaction::where('party_id', $customer->id)->selectRaw('SUM(issued - received) as bal')->value('bal');
    expect((float) $crateBal)->toBe($crateTxnSum)
        ->and((float) $crateBal)->toBe(500.0);
});
