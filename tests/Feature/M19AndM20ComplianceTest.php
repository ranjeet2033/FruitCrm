<?php

use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Enums\PurchaseMode;
use App\Enums\StoreType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\ComplianceLicence;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\MandiReturnTemplate;
use App\Models\Store;
use App\Models\TdsSection;
use App\Models\Unit;
use App\Models\User;
use App\Services\ChallanService;
use App\Services\PartyService;
use App\Services\RetailPosService;
use App\Services\SaleService;
use App\Services\TaxExportService;
use App\Services\TaxService;
use App\Support\Setting;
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

function setupM19Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $company->update(['state' => 'Delhi', 'gstin' => '07AAACS1234A1Z5', 'default_mandi_fee_rate' => 1.00]);

    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $store = Store::firstOrCreate(
        ['company_id' => $company->id, 'name' => 'Main Mandi Store'],
        ['branch_id' => $branch->id, 'type' => StoreType::MANDI, 'is_active' => true]
    );
    $shop = Store::firstOrCreate(
        ['company_id' => $company->id, 'name' => 'Shop Store'],
        ['branch_id' => $branch->id, 'type' => StoreType::SHOP, 'is_active' => true]
    );

    $group = ItemGroup::create(['company_id' => $company->id, 'name' => 'Dry Fruits & Veg', 'is_active' => true]);
    $unit = Unit::create(['company_id' => $company->id, 'name' => 'Kilogram', 'short_name' => 'kg', 'type' => 'weight', 'conversion_to_kg' => 1]);

    $exemptItem = Item::create([
        'company_id' => $company->id,
        'name' => 'Fresh Potato',
        'code' => 'POT01',
        'hsn_code' => '0701',
        'group_id' => $group->id,
        'base_unit_id' => $unit->id,
        'gst_percent' => 0,
        'taxability' => 'exempt',
        'mandi_fee_applicable' => true,
        'is_active' => true,
    ]);

    $taxableItem = Item::create([
        'company_id' => $company->id,
        'name' => 'Cashew Nuts',
        'code' => 'CAS01',
        'hsn_code' => '0801',
        'group_id' => $group->id,
        'base_unit_id' => $unit->id,
        'gst_percent' => 12.00,
        'taxability' => 'taxable',
        'mandi_fee_applicable' => true,
        'is_active' => true,
    ]);

    $partyService = app(PartyService::class);
    $supplier = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'Kisan Ram',
        'mobile' => '9811000011',
        'state' => 'Delhi',
        'kisan_id' => 'KISAN-UP-0099',
    ]);

    $localBuyer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Delhi Trader',
        'mobile' => '9811000022',
        'state' => 'Delhi',
        'gstin' => '07AAACB9999B1Z2',
    ]);

    // Inward challan to create lots for both items
    $challan = app(ChallanService::class)->saveChallan([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'date' => now()->toDateString(),
    ], [
        [
            'supplier_id' => $supplier->id,
            'item_id' => $exemptItem->id,
            'store_id' => $store->id,
            'purchase_mode' => PurchaseMode::COMMISSION->value,
            'qty_units' => 10,
            'gross_weight' => 500,
            'tare_weight' => 0,
        ],
        [
            'supplier_id' => $supplier->id,
            'item_id' => $taxableItem->id,
            'store_id' => $store->id,
            'purchase_mode' => PurchaseMode::COMMISSION->value,
            'qty_units' => 10,
            'gross_weight' => 200,
            'tare_weight' => 0,
        ],
    ]);

    $lots = $challan->lines->map(fn ($l) => $l->lot)->keyBy('item_id');

    return compact('company', 'branch', 'fy', 'owner', 'store', 'shop', 'exemptItem', 'taxableItem', 'supplier', 'localBuyer', 'lots');
}

test('exempt item produces bill of supply, taxable item produces tax invoice with cgst sgst split, and rate change does not alter old bills', function () {
    $ctx = setupM19Context();
    $this->actingAs($ctx['owner']);

    $saleService = app(SaleService::class);

    // 1. Exempt item sale -> Bill of Supply
    $exemptSale = $saleService->saveSale([
        'date' => now()->toDateString(),
        'customer_id' => $ctx['localBuyer']->id,
        'payment_mode' => PaymentMode::CREDIT,
    ], [[
        'lot_id' => $ctx['lots'][$ctx['exemptItem']->id]->id,
        'item_id' => $ctx['exemptItem']->id,
        'qty' => 2,
        'weight' => 100,
        'rate' => 20,
    ]]);

    expect($exemptSale->gst_doc_type)->toBe('bill_of_supply')
        ->and((string) $exemptSale->total_gst_amount)->toBe('0.00');

    // 2. Taxable item sale (12% intra-state Delhi->Delhi => 6% CGST + 6% SGST)
    $taxSale = $saleService->saveSale([
        'date' => now()->toDateString(),
        'customer_id' => $ctx['localBuyer']->id,
        'payment_mode' => PaymentMode::CREDIT,
    ], [[
        'lot_id' => $ctx['lots'][$ctx['taxableItem']->id]->id,
        'item_id' => $ctx['taxableItem']->id,
        'qty' => 1,
        'weight' => 10,
        'rate' => 100,
    ]]);

    // Amount = 1000, GST 12% = 120 => CGST 60.00, SGST 60.00, Total = 1120.00
    expect($taxSale->gst_doc_type)->toBe('tax_invoice')
        ->and((string) $taxSale->cgst_amount)->toBe('60.00')
        ->and((string) $taxSale->sgst_amount)->toBe('60.00')
        ->and((string) $taxSale->igst_amount)->toBe('0.00')
        ->and((string) $taxSale->total_gst_amount)->toBe('120.00')
        ->and((string) $taxSale->total)->toBe('1120.00');

    // 3. Change GST % on master to 18% -> old bill stays 12%, new bill gets 18%
    $ctx['taxableItem']->update(['gst_percent' => 18.00]);

    $newSale = $saleService->saveSale([
        'date' => now()->toDateString(),
        'customer_id' => $ctx['localBuyer']->id,
        'payment_mode' => PaymentMode::CREDIT,
    ], [[
        'lot_id' => $ctx['lots'][$ctx['taxableItem']->id]->id,
        'item_id' => $ctx['taxableItem']->id,
        'qty' => 1,
        'weight' => 10,
        'rate' => 100,
    ]]);

    expect((string) $taxSale->fresh()->total_gst_amount)->toBe('120.00')
        ->and((string) $taxSale->fresh()->lines->first()->gst_percent)->toBe('12.00')
        ->and((string) $newSale->total_gst_amount)->toBe('180.00')
        ->and((string) $newSale->lines->first()->gst_percent)->toBe('18.00');
});

test('gstr1 and gstr3b summary totals match sale and purchase itc registers', function () {
    $ctx = setupM19Context();
    $this->actingAs($ctx['owner']);

    app(SaleService::class)->saveSale([
        'date' => now()->toDateString(),
        'customer_id' => $ctx['localBuyer']->id,
        'payment_mode' => PaymentMode::CREDIT,
    ], [[
        'lot_id' => $ctx['lots'][$ctx['taxableItem']->id]->id,
        'item_id' => $ctx['taxableItem']->id,
        'qty' => 1,
        'weight' => 10,
        'rate' => 500,
    ]]);

    // Purchase ITC: 1000 @ 5% = 50.00 ITC
    app(RetailPosService::class)->recordPurchase([
        'date' => now()->toDateString(),
        'supplier_id' => $ctx['supplier']->id,
        'store_id' => $ctx['shop']->id,
    ], [[
        'item_id' => $ctx['taxableItem']->id,
        'qty' => 1,
        'weight' => 10,
        'rate' => 100,
        'gst_percent' => 5,
    ]]);

    $from = now()->startOfMonth()->toDateString();
    $to = now()->toDateString();

    $exportService = app(TaxExportService::class);
    $saleReg = $exportService->getSaleRegister($from, $to);
    $purchReg = $exportService->getPurchaseItcRegister($from, $to);
    $gstr1 = $exportService->generateGstr1Data($from, $to);
    $gstr3b = $exportService->generateGstr3bData($from, $to);

    $regTaxable = number_format((float) $saleReg->sum('sub_total'), 2, '.', '');
    $regGst = number_format((float) $saleReg->sum('total_gst_amount'), 2, '.', '');
    $regItc = number_format((float) $purchReg->sum('gst_amount'), 2, '.', '');

    expect($gstr1['totals']['taxable'])->toBe($regTaxable)
        ->and($gstr1['totals']['total_gst'])->toBe($regGst)
        ->and($gstr3b['outward_total_gst'])->toBe($regGst)
        ->and($gstr3b['itc_available'])->toBe($regItc)
        ->and($gstr3b['net_tax_payable'])->toBe('550.00'); // 600 output - 50 ITC
});

test('einvoice retry, tds deduction, mandi fee state template, enam csv, ca pack, tally xml, and licence reminders work', function () {
    $ctx = setupM19Context();
    $this->actingAs($ctx['owner']);

    Setting::set('gst.mandi_fee_payer', 'buyer', $ctx['company']->id);

    $sale = app(SaleService::class)->saveSale([
        'date' => now()->toDateString(),
        'customer_id' => $ctx['localBuyer']->id,
        'payment_mode' => PaymentMode::CREDIT,
    ], [[
        'lot_id' => $ctx['lots'][$ctx['exemptItem']->id]->id,
        'item_id' => $ctx['exemptItem']->id,
        'qty' => 2,
        'weight' => 100,
        'rate' => 50,
    ]]);

    $taxService = app(TaxService::class);
    $exportService = app(TaxExportService::class);

    // E-invoice failure + retry
    $failedLog = $taxService->generateEinvoice($sale, true);
    expect($failedLog->status)->toBe('failed');
    $retried = $taxService->retryEinvoiceEwayLog($failedLog);
    expect($retried->status)->toBe('success')
        ->and($retried->irn)->not->toBeNull()
        ->and($retried->attempts)->toBe(2);

    // TDS
    $tdsSec = TdsSection::create([
        'company_id' => $ctx['company']->id,
        'code' => '194C',
        'name' => 'Contractor',
        'rate_percent' => 1.00,
        'threshold_amount' => 30000.00,
        'is_active' => true,
    ]);
    $tds = $taxService->deductTds($tdsSec->id, $ctx['supplier']->id, now()->toDateString(), 50000.00);
    expect((string) $tds->tds_amount)->toBe('500.00')
        ->and((string) $tds->net_amount)->toBe('49500.00');

    // Mandi fee template + e-NAM CSV
    $template = MandiReturnTemplate::create([
        'company_id' => $ctx['company']->id,
        'state_name' => 'Uttar Pradesh',
        'template_name' => 'UP Mandi 6R Return',
        'columns_json' => ['date', 'item_name', 'sale_value', 'fee_amount'],
        'is_active' => true,
    ]);

    $from = now()->startOfMonth()->toDateString();
    $to = now()->toDateString();
    $mandiData = $exportService->generateMandiReturnData($from, $to, $template);
    expect($mandiData['total_fee'])->toBe('50.00'); // 1% of 5000

    $csv = $exportService->generateEnamCsv($from, $to);
    expect($csv)->toContain('KISAN-UP-0099');

    $xml = $exportService->generateTallyXml($from, $to);
    expect($xml)->toContain('<ENVELOPE>');

    // Licence reminder
    ComplianceLicence::create([
        'company_id' => $ctx['company']->id,
        'licence_type' => 'mandi_licence',
        'licence_no' => 'ML-2026-001',
        'expiry_date' => now()->addDays(10)->toDateString(),
        'reminder_days' => 30,
        'is_active' => true,
    ]);
    expect($taxService->getExpiringLicences(30))->toHaveCount(1);

    // Export download routes
    $this->get(route('tax.export.gstr1', ['from' => $from, 'to' => $to]))->assertOk();
    $this->get(route('tax.export.enam-csv', ['from' => $from, 'to' => $to]))->assertOk();
    $this->get(route('tax.export.tally-xml', ['from' => $from, 'to' => $to]))->assertOk();
    $this->get(route('tax.export.ca-pack', ['from' => $from, 'to' => $to]))->assertOk();
});
