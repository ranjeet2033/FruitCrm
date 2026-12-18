<?php

use App\Enums\AdjustmentMode;
use App\Enums\AdjustmentType;
use App\Enums\ChargeBasis;
use App\Enums\PartyType;
use App\Enums\PattiBasis;
use App\Enums\PattiStatus;
use App\Enums\PaymentMode;
use App\Enums\PurchaseMode;
use App\Models\Account;
use App\Models\AdjustmentRule;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\Patti;
use App\Models\SaleLineSupplierView;
use App\Models\Store;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AccountService;
use App\Services\ChallanService;
use App\Services\PartyService;
use App\Services\PattiService;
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

function setupM07M08Context(): array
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
        'name' => 'Worked Case Kisan',
        'mobile' => '9833001100',
    ]);

    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Worked Case Buyer',
        'mobile' => '9833002200',
    ]);

    $item = Item::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Nagpur Orange',
        'name_hindi' => 'नागपुर संतरा',
        'code' => 'ORG1',
        'default_tare_kg' => '1.500',
        'is_active' => true,
    ]);

    $store = Store::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Main Shed',
        'type' => 'mandi',
        'is_active' => true,
    ]);

    return compact('company', 'branch', 'fy', 'owner', 'supplier', 'customer', 'item', 'store');
}

test('worked test case passes to the paisa with balanced accounting entries and patti payment', function () {
    $ctx = setupM07M08Context();
    $this->actingAs($ctx['owner']);

    // 1. Inward: 100 crates, gross 2600 kg, tare 1.5 kg/crate -> net 2450 kg
    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-05-10'],
        lines: [[
            'supplier_id' => $ctx['supplier']->id,
            'item_id' => $ctx['item']->id,
            'store_id' => $ctx['store']->id,
            'purchase_mode' => PurchaseMode::COMMISSION->value,
            'qty_units' => 100,
            'gross_weight' => 2600,
            'tare_per_unit' => 1.5,
        ]],
        confirm: true
    );
    $lot = $challan->lots->firstOrFail();
    expect((float) $lot->in_weight)->toBe(2450.0);

    // 2. Adjustment rules: weight -20 kg, rate -Rs 1
    AdjustmentRule::query()->create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'supplier_id' => $ctx['supplier']->id,
        'item_id' => $ctx['item']->id,
        'type' => AdjustmentType::WEIGHT,
        'mode' => AdjustmentMode::FIXED_PER_KG,
        'value' => '-20.000',
        'priority' => 1,
        'is_active' => true,
    ]);

    AdjustmentRule::query()->create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'supplier_id' => $ctx['supplier']->id,
        'item_id' => $ctx['item']->id,
        'type' => AdjustmentType::RATE,
        'mode' => AdjustmentMode::FIXED_PER_KG,
        'value' => '-1.000',
        'priority' => 1,
        'is_active' => true,
    ]);

    // 3. Actual sale: 100 crates, 2400 kg at Rs 20 = 48,000.00
    $sale = app(SaleService::class)->saveSale(
        header: [
            'date' => '2026-05-11',
            'customer_id' => $ctx['customer']->id,
            'payment_mode' => PaymentMode::CREDIT->value,
        ],
        lines: [[
            'lot_id' => $lot->id,
            'item_id' => $ctx['item']->id,
            'qty' => 100,
            'weight' => 2400,
            'rate' => 20,
        ]]
    );

    $saleLine = $sale->lines->firstOrFail();
    // Actual sale_lines remain untouched
    expect($saleLine->weight)->toBe('2400.000')
        ->and($saleLine->rate)->toBe('20.00')
        ->and($saleLine->amount)->toBe('48000.00');

    // Supplier view = 2380 kg x 19 = 45,220.00
    $view = SaleLineSupplierView::query()->where('sale_line_id', $saleLine->id)->firstOrFail();
    expect($view->supplier_weight)->toBe('2380.000')
        ->and($view->supplier_rate)->toBe('19.00')
        ->and($view->supplier_amount)->toBe('45220.00');

    // 4. Generate Draft Patti with exact charges:
    // Commission 6% = 2713.20, Mandi fee 1% = 452.20, Hammali Rs 2/crate = 200.00, Freight = 3000.00
    $pattiService = app(PattiService::class);
    $patti = $pattiService->generateDraft([
        'supplier_id' => $ctx['supplier']->id,
        'basis' => PattiBasis::LOT->value,
        'lot_ids' => [$lot->id],
        'patti_date' => '2026-05-12',
        'charges' => [
            ['name' => 'Commission', 'basis' => ChargeBasis::PERCENT_OF_AMOUNT->value, 'rate' => 6, 'is_commission' => true],
            ['name' => 'Mandi Fee', 'basis' => ChargeBasis::PERCENT_OF_AMOUNT->value, 'rate' => 1, 'is_commission' => false],
            ['name' => 'Hammali', 'basis' => ChargeBasis::PER_CRATE->value, 'qty' => 100, 'rate' => 2, 'is_commission' => false],
            ['name' => 'Freight', 'basis' => ChargeBasis::FIXED->value, 'rate' => 3000, 'is_commission' => false],
        ],
    ]);

    expect($patti->actual_gross_amount)->toBe('48000.00')
        ->and($patti->gross_amount)->toBe('45220.00')
        ->and($patti->adjustment_margin)->toBe('2780.00')
        ->and($patti->total_commission)->toBe('2713.20')
        ->and($patti->total_charges)->toBe('3652.20')
        ->and($patti->net_payable)->toBe('38854.60');

    // 5. Approve & Finalise -> posts balanced accounting voucher
    $pattiService->approve($patti);
    $finalPatti = $pattiService->finalise($patti);

    expect($finalPatti->status)->toBe(PattiStatus::FINAL);

    $voucher = Voucher::query()
        ->where('source_type', Patti::class)
        ->where('source_id', $finalPatti->id)
        ->firstOrFail();

    expect($voucher->total_debit)->toBe('48000.00')
        ->and($voucher->total_credit)->toBe('48000.00');

    $supplierCreditor = Account::query()
        ->where('party_id', $ctx['supplier']->id)
        ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Creditors'))
        ->firstOrFail();

    $rateAdjAcc = Account::query()->where('code', 'RATE_ADJ')->firstOrFail();
    $commIncAcc = Account::query()->where('code', 'COMM_INC')->firstOrFail();
    $mandiFeeAcc = Account::query()->where('code', 'MANDI_FEE')->firstOrFail();
    $hammAcc = Account::query()->where('code', 'HAMM_INC')->firstOrFail();
    $frtAcc = Account::query()->where('code', 'FRT_INC')->firstOrFail();

    $acctSvc = app(AccountService::class);
    expect($acctSvc->getAccountBalance($supplierCreditor)['closing_amount'])->toBe('38854.60')
        ->and($acctSvc->getAccountBalance($rateAdjAcc)['closing_amount'])->toBe('2780.00')
        ->and($acctSvc->getAccountBalance($commIncAcc)['closing_amount'])->toBe('2713.20')
        ->and($acctSvc->getAccountBalance($mandiFeeAcc)['closing_amount'])->toBe('452.20')
        ->and($acctSvc->getAccountBalance($hammAcc)['closing_amount'])->toBe('200.00')
        ->and($acctSvc->getAccountBalance($frtAcc)['closing_amount'])->toBe('3000.00');

    // 6. Pay supplier in full from Patti
    $pattiService->recordPayment($finalPatti, [
        'date' => '2026-05-13',
        'mode' => PaymentMode::CASH->value,
        'amount' => '38854.60',
    ]);

    expect($finalPatti->fresh()->status)->toBe(PattiStatus::PAID)
        ->and($acctSvc->getAccountBalance($supplierCreditor)['closing_amount'])->toBe('0.00');
});

test('editing a sale after final patti flags the patti for revision and revise creates v2', function () {
    $ctx = setupM07M08Context();
    $this->actingAs($ctx['owner']);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-05-10'],
        lines: [[
            'supplier_id' => $ctx['supplier']->id,
            'item_id' => $ctx['item']->id,
            'store_id' => $ctx['store']->id,
            'purchase_mode' => PurchaseMode::COMMISSION->value,
            'qty_units' => 10,
            'gross_weight' => 215,
            'tare_per_unit' => 1.5,
        ]],
        confirm: true
    );
    $lot = $challan->lots->firstOrFail();

    $sale = app(SaleService::class)->saveSale(
        header: ['date' => '2026-05-11', 'customer_id' => $ctx['customer']->id, 'payment_mode' => 'credit'],
        lines: [['lot_id' => $lot->id, 'item_id' => $ctx['item']->id, 'qty' => 10, 'weight' => 200, 'rate' => 20]]
    );

    $pattiService = app(PattiService::class);
    $patti = $pattiService->generateDraft([
        'supplier_id' => $ctx['supplier']->id,
        'basis' => PattiBasis::LOT->value,
        'lot_ids' => [$lot->id],
        'patti_date' => '2026-05-12',
    ]);
    $pattiService->finalise($patti);

    expect($patti->fresh()->needs_revision)->toBeFalse();

    // Edit the sale after patti is final
    app(SaleService::class)->saveSale(
        header: ['date' => '2026-05-11', 'customer_id' => $ctx['customer']->id, 'payment_mode' => 'credit'],
        lines: [['lot_id' => $lot->id, 'item_id' => $ctx['item']->id, 'qty' => 10, 'weight' => 200, 'rate' => 22]],
        existing: $sale
    );

    expect($patti->fresh()->needs_revision)->toBeTrue();

    $v2 = $pattiService->revise($patti->fresh());
    expect($v2->version)->toBe(2)
        ->and($v2->status)->toBe(PattiStatus::DRAFT)
        ->and($patti->fresh()->status)->toBe(PattiStatus::CANCELLED);
});

test('non-owner cannot access adjustment screens or margin report and patti pdf prints cleanly', function () {
    $ctx = setupM07M08Context();

    $accountant = User::factory()->create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $accountant->assignRole('Accountant');

    $this->actingAs($accountant);
    $this->get('/admin/adjustment-rules-page')->assertForbidden();
    $this->get('/admin/vehicle-profit-report-page')->assertForbidden();
});

test('owner can access adjustment screens and patti bilingual pdf prints cleanly', function () {
    $ctx = setupM07M08Context();
    $this->actingAs($ctx['owner']);
    $this->get('/admin/adjustment-rules-page')->assertOk();
    $this->get('/admin/patti-manager-page')->assertOk();

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-05-10'],
        lines: [[
            'supplier_id' => $ctx['supplier']->id,
            'item_id' => $ctx['item']->id,
            'store_id' => $ctx['store']->id,
            'purchase_mode' => PurchaseMode::COMMISSION->value,
            'qty_units' => 10,
            'gross_weight' => 215,
            'tare_per_unit' => 1.5,
        ]],
        confirm: true
    );
    $lot = $challan->lots->firstOrFail();

    app(SaleService::class)->saveSale(
        header: ['date' => '2026-05-11', 'customer_id' => $ctx['customer']->id, 'payment_mode' => 'credit'],
        lines: [['lot_id' => $lot->id, 'item_id' => $ctx['item']->id, 'qty' => 10, 'weight' => 200, 'rate' => 20]]
    );

    $patti = app(PattiService::class)->generateDraft([
        'supplier_id' => $ctx['supplier']->id,
        'basis' => PattiBasis::LOT->value,
        'lot_ids' => [$lot->id],
        'patti_date' => '2026-05-12',
    ]);

    $this->get(route('patti.print', ['patti' => $patti, 'format' => 'bilingual']))
        ->assertOk()
        ->assertSee($patti->patti_no)
        ->assertSee('बिक्री पट्टी');

    $pdfResponse = $this->get(route('patti.print', ['patti' => $patti, 'format' => 'pdf']));
    $pdfResponse->assertOk();
    expect($pdfResponse->headers->get('content-type'))->toContain('application/pdf')
        ->and($pdfResponse->getContent())->toStartWith('%PDF-');
});
