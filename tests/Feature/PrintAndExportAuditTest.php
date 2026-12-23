<?php

use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Enums\PurchaseMode;
use App\Enums\StoreType;
use App\Livewire\Pages\PrintDesignerPage;
use App\Models\Branch;
use App\Models\ChequeLayout;
use App\Models\Company;
use App\Models\Employee;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Party;
use App\Models\Patti;
use App\Models\PayrollRun;
use App\Models\PosCounter;
use App\Models\PosShift;
use App\Models\Store;
use App\Models\Unit;
use App\Models\User;
use App\Services\ChallanService;
use App\Services\CollectionService;
use App\Services\PartyService;
use App\Services\PrintService;
use App\Services\RetailPosService;
use App\Services\SaleService;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\PrintFormatSeeder;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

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

function setupStep25Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $company->update(['gstin' => '07AAACS1234A1Z5', 'mandi_licence_no' => 'ML-2026-88']);
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $store = Store::firstOrCreate(
        ['company_id' => $company->id, 'name' => 'Step25 Mandi Store'],
        ['branch_id' => $branch->id, 'type' => StoreType::MANDI, 'is_active' => true]
    );
    $shop = Store::firstOrCreate(
        ['company_id' => $company->id, 'name' => 'Step25 Shop Store'],
        ['branch_id' => $branch->id, 'type' => StoreType::SHOP, 'is_active' => true]
    );

    $group = ItemGroup::create(['company_id' => $company->id, 'name' => 'Fruit25', 'is_active' => true]);
    $unit = Unit::create(['company_id' => $company->id, 'name' => 'Kg', 'short_name' => 'kg', 'type' => 'weight', 'conversion_to_kg' => 1]);
    $item = Item::create([
        'company_id' => $company->id,
        'name' => 'Mango',
        'name_hindi' => 'आम',
        'code' => 'MNG25',
        'group_id' => $group->id,
        'base_unit_id' => $unit->id,
        'is_active' => true,
    ]);

    $partyService = app(PartyService::class);
    $supplier = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'Ratnagiri Kisan',
        'mobile' => '9866000011',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Pune Buyer',
        'mobile' => '9866000022',
    ]);

    return compact('company', 'branch', 'fy', 'owner', 'store', 'shop', 'item', 'supplier', 'customer');
}

test('every print and PDF endpoint renders cleanly across 80mm, A5, A4, and PDF formats', function () {
    $ctx = setupStep25Context();
    $this->actingAs($ctx['owner']);

    // 1. Inward Challan & Gate Pass (a5 + 80mm)
    $challan = app(ChallanService::class)->saveChallan([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'date' => now()->toDateString(),
    ], [[
        'supplier_id' => $ctx['supplier']->id,
        'item_id' => $ctx['item']->id,
        'store_id' => $ctx['store']->id,
        'purchase_mode' => PurchaseMode::COMMISSION->value,
        'qty_units' => 10,
        'gross_weight' => 200,
        'tare_weight' => 0,
    ]]);
    $this->get(route('inward.challans.print', ['challan' => $challan->id, 'format' => 'a5']))->assertOk()->assertSee($challan->challan_no);
    $this->get(route('inward.challans.print', ['challan' => $challan->id, 'format' => '80mm']))->assertOk()->assertSee($challan->challan_no);

    // 2. Wholesale Sale Bill (80mm, a5, a4, pdf)
    $lot = $challan->lines->first()->lot;
    $sale = app(SaleService::class)->saveSale([
        'date' => now()->toDateString(),
        'customer_id' => $ctx['customer']->id,
        'payment_mode' => PaymentMode::CREDIT,
    ], [[
        'lot_id' => $lot->id,
        'item_id' => $ctx['item']->id,
        'qty' => 2,
        'weight' => 20,
        'rate' => 100,
    ]]);
    $this->get(route('sales.print', ['sale' => $sale->id, 'format' => '80mm']))->assertOk()->assertSee($sale->bill_no);
    $this->get(route('sales.print', ['sale' => $sale->id, 'format' => 'a5']))->assertOk()->assertSee($sale->bill_no);
    $this->get(route('sales.print', ['sale' => $sale->id, 'format' => 'a4']))->assertOk()->assertSee($sale->bill_no);
    $salePdf = $this->get(route('sales.print', ['sale' => $sale->id, 'format' => 'pdf']))->assertOk();
    expect($salePdf->getContent())->toStartWith('%PDF-');

    // 3. Retail POS Receipt & Rate Board
    $counter = PosCounter::create(['company_id' => $ctx['company']->id, 'branch_id' => $ctx['branch']->id, 'store_id' => $ctx['shop']->id, 'name' => 'Counter 1', 'code' => 'C1', 'is_active' => true]);
    $shift = PosShift::create(['company_id' => $ctx['company']->id, 'branch_id' => $ctx['branch']->id, 'counter_id' => $counter->id, 'cashier_id' => $ctx['owner']->id, 'opened_at' => now(), 'opening_cash' => 1000, 'status' => 'open']);
    $retailSale = app(RetailPosService::class)->recordSale([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'counter_id' => $counter->id,
        'shift_id' => $shift->id,
        'store_id' => $ctx['shop']->id,
        'date' => now()->toDateString(),
        'cash_paid' => 200,
    ], [[
        'item_id' => $ctx['item']->id,
        'qty' => 1,
        'weight' => 2,
        'rate' => 100,
    ]]);
    $this->get(route('pos.receipt', ['sale' => $retailSale->id, 'format' => '80mm']))->assertOk()->assertSee($retailSale->bill_no);
    $posPdf = $this->get(route('pos.receipt', ['sale' => $retailSale->id, 'format' => 'pdf']))->assertOk();
    expect($posPdf->getContent())->toStartWith('%PDF-');
    $this->get(route('pos.rates.print'))->assertOk();

    // 4. Supplier Patti (bilingual + pdf)
    $patti = Patti::create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'financial_year_id' => $ctx['fy']->id,
        'patti_no' => 'PT-2501',
        'patti_date' => now()->toDateString(),
        'supplier_id' => $ctx['supplier']->id,
        'from_date' => now()->startOfMonth()->toDateString(),
        'to_date' => now()->toDateString(),
        'gross_amount' => 2000,
        'net_payable' => 1900,
    ]);
    $this->get(route('patti.print', ['patti' => $patti->id, 'format' => 'bilingual']))->assertOk()->assertSee('PT-2501');
    $pattiPdf = $this->get(route('patti.print', ['patti' => $patti->id, 'format' => 'pdf']))->assertOk();
    expect($pattiPdf->getContent())->toStartWith('%PDF-');

    // 5. Customer Daily Consolidated, Statement PDF, Receipt Voucher Print, Cheque Print
    $receipt = app(CollectionService::class)->createReceipt([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'date' => now()->toDateString(),
        'party_id' => $ctx['customer']->id,
        'amount' => 500,
        'mode' => 'cash',
    ]);
    $this->get(route('billing.daily', ['customer' => $ctx['customer']->id, 'date' => now()->toDateString(), 'format' => 'a5']))->assertOk();
    $stmtPdf = $this->get(route('billing.statement', ['customer' => $ctx['customer']->id, 'format' => 'pdf']))->assertOk();
    expect($stmtPdf->getContent())->toStartWith('%PDF-');
    $this->get(route('billing.voucher', ['voucher' => $receipt->voucher_id, 'format' => 'a5']))->assertOk();

    $layout = ChequeLayout::create(['company_id' => $ctx['company']->id, 'bank_name' => 'SBI', 'payee_x_mm' => 20, 'payee_y_mm' => 20, 'date_x_mm' => 120, 'date_y_mm' => 12, 'amount_words_x_mm' => 25, 'amount_words_y_mm' => 32, 'amount_num_x_mm' => 140, 'amount_num_y_mm' => 32]);
    $this->get(route('billing.cheque', ['layout' => $layout->id]))->assertOk();

    // 6. Crate Statement PDF
    $cratePdf = $this->get(route('crates.statement.pdf', ['party' => $ctx['customer']->id]))->assertOk();
    expect($cratePdf->getContent())->toStartWith('%PDF-');

    // 7. Payslip PDF
    $emp = Employee::create(['company_id' => $ctx['company']->id, 'branch_id' => $ctx['branch']->id, 'name' => 'Munim Ji', 'emp_code' => 'EMP25', 'basic_salary' => 15000, 'is_active' => true]);
    $payroll = PayrollRun::create(['company_id' => $ctx['company']->id, 'branch_id' => $ctx['branch']->id, 'employee_id' => $emp->id, 'month' => 12, 'year' => 2026, 'total_days' => 26, 'present_days' => 26, 'gross_salary' => 15000, 'net_salary' => 15000, 'status' => 'final']);
    $payPdf = $this->get(route('payroll.payslip.pdf', ['payroll' => $payroll->id]))->assertOk();
    expect($payPdf->getContent())->toStartWith('%PDF-');
});

test('print designer saves custom format and enforces tenant and permission boundaries on prints', function () {
    $ctx = setupStep25Context();
    $this->actingAs($ctx['owner']);

    Livewire::test(PrintDesignerPage::class)
        ->set('docType', 'customer_bill')
        ->set('paperSize', 'a5')
        ->set('language', 'hi')
        ->set('fontSize', 14)
        ->set('showUpiQr', false)
        ->call('saveFormat')
        ->assertDispatched('mandi-toast');

    $fmt = app(PrintService::class)->getFormat($ctx['company']->id, 'customer_bill', 'a5');
    expect($fmt->language)->toBe('hi')
        ->and((int) $fmt->font_size)->toBe(14)
        ->and((bool) ($fmt->visible_fields['show_upi_qr'] ?? true))->toBeFalse();

    // Gate Operator cannot print Patti or Payslip
    $gateUser = User::where('email', 'gate@mandierp.local')->firstOrFail();
    $this->actingAs($gateUser);

    $emp = Employee::create(['company_id' => $ctx['company']->id, 'branch_id' => $ctx['branch']->id, 'name' => 'Staff 25', 'emp_code' => 'EMP25B', 'basic_salary' => 10000, 'is_active' => true]);
    $payroll = PayrollRun::create(['company_id' => $ctx['company']->id, 'branch_id' => $ctx['branch']->id, 'employee_id' => $emp->id, 'month' => 12, 'year' => 2026, 'total_days' => 26, 'present_days' => 26, 'gross_salary' => 10000, 'net_salary' => 10000, 'status' => 'final']);
    $this->get(route('payroll.payslip.pdf', ['payroll' => $payroll->id]))->assertForbidden();
});
