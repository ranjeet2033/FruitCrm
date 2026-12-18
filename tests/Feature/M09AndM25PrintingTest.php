<?php

use App\Enums\PartyType;
use App\Enums\PrintDocType;
use App\Enums\PurchaseMode;
use App\Models\Branch;
use App\Models\ChequeLayout;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\PrintFormat;
use App\Models\Store;
use App\Models\User;
use App\Services\ChallanService;
use App\Services\PartyService;
use App\Services\SaleService;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\PrintFormatSeeder;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    TenantContext::reset();
    $this->seed([
        RolePermissionSeeder::class,
        MandiFoundationSeeder::class,
        ChartOfAccountsSeeder::class,
        PrintFormatSeeder::class,
    ]);
});

afterEach(function () {
    TenantContext::reset();
});

function setupM09M25Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $partyService = app(PartyService::class);
    $supplier = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'M09 Kisan',
        'mobile' => '9844001100',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Ramesh Fruit Shop',
        'name_hindi' => 'रमेश फ्रूट शॉप',
        'mobile' => '9844002200',
    ]);

    $item = Item::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Banana',
        'name_hindi' => 'केला',
        'code' => 'BAN1',
        'is_active' => true,
    ]);

    $store = Store::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Main Shed',
        'type' => 'mandi',
        'is_active' => true,
    ]);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-05-10'],
        lines: [[
            'supplier_id' => $supplier->id,
            'item_id' => $item->id,
            'store_id' => $store->id,
            'purchase_mode' => PurchaseMode::COMMISSION->value,
            'qty_units' => 20,
            'gross_weight' => 400,
        ]],
        confirm: true
    );

    $sale = app(SaleService::class)->saveSale(
        header: ['date' => '2026-05-12', 'customer_id' => $customer->id, 'payment_mode' => 'credit'],
        lines: [[
            'lot_id' => $challan->lots->firstOrFail()->id,
            'item_id' => $item->id,
            'qty' => 5,
            'weight' => 100,
            'rate' => 25, // 2500.00
        ]]
    );

    return compact('company', 'branch', 'fy', 'owner', 'supplier', 'customer', 'item', 'sale');
}

test('print format seeder creates 3 presets per document type and amountInWords works in EN and HI', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    expect(PrintFormat::withoutGlobalScope('company')->where('company_id', $company->id)->count())
        ->toBe(count(PrintDocType::cases()) * 3);

    expect(amountInWords(2500, 'en'))->toContain('Two Thousand Five Hundred')
        ->and(amountInWords(2500, 'hi'))->toContain('दो हज़ार पांच सौ');
});

test('same bill prints in 80mm, A4, PDF with Hindi text and shows Duplicate watermark on reprint', function () {
    $ctx = setupM09M25Context();
    $this->actingAs($ctx['owner']);
    $sale = $ctx['sale'];

    // First print -> no Duplicate watermark, shows Hindi item name & amount in words
    $this->get(route('sales.print', ['sale' => $sale, 'format' => '80mm']))
        ->assertOk()
        ->assertSee($sale->bill_no)
        ->assertSee('केला')
        ->assertSee('Two Thousand Five Hundred')
        ->assertDontSee('DUPLICATE / प्रतिलिपि');

    // Second print (reprint) in A4 -> shows Duplicate watermark
    $this->get(route('sales.print', ['sale' => $sale, 'format' => 'a4']))
        ->assertOk()
        ->assertSee('DUPLICATE / प्रतिलिपि')
        ->assertSee('188mm', false);

    // PDF print -> valid PDF bytes
    $pdfRes = $this->get(route('sales.print', ['sale' => $sale, 'format' => 'pdf']));
    $pdfRes->assertOk();
    expect($pdfRes->headers->get('content-type'))->toContain('application/pdf')
        ->and($pdfRes->getContent())->toStartWith('%PDF-');
});

test('daily consolidated bill, customer statement pdf, cheque print, and filament billing/designer pages work', function () {
    $ctx = setupM09M25Context();
    $this->actingAs($ctx['owner']);

    $this->get(route('billing.daily', ['customer' => $ctx['customer'], 'date' => '2026-05-12', 'format' => 'a5']))
        ->assertOk()
        ->assertSee($ctx['sale']->bill_no)
        ->assertSee('2,500.00');

    $stmtPdf = $this->get(route('billing.statement', [
        'customer' => $ctx['customer'],
        'format' => 'pdf',
        'from' => '2026-05-01',
        'to' => '2026-05-31',
    ]));
    $stmtPdf->assertOk();
    expect($stmtPdf->headers->get('content-type'))->toContain('application/pdf')
        ->and($stmtPdf->getContent())->toStartWith('%PDF-');

    $layout = ChequeLayout::query()->firstOrFail();
    $this->get(route('billing.cheque', $layout) . '?payee=Kisan&amount=5000')
        ->assertOk()
        ->assertSee('5,000.00');

    $this->get('/admin/customer-billing-page')->assertOk();
    $this->get('/admin/print-designer-page')->assertOk();
});
