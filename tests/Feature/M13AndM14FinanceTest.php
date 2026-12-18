<?php

use App\Enums\ChargeBasis;
use App\Enums\ChequeStatus;
use App\Enums\PartyType;
use App\Enums\PattiBasis;
use App\Enums\PurchaseMode;
use App\Enums\ReceiptMode;
use App\Enums\RiskRating;
use App\Models\Account;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\Store;
use App\Models\User;
use App\Services\AccountService;
use App\Services\ChallanService;
use App\Services\ChequeAndBankService;
use App\Services\CollectionService;
use App\Services\PartyService;
use App\Services\PattiService;
use App\Services\SaleService;
use App\Services\SupplierFinanceService;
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

function setupM13M14Context(): array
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
        'name' => 'M14 Kisan',
        'mobile' => '9866001100',
        'bank_account_no' => '1234567890',
        'bank_ifsc' => 'SBIN0001234',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'M13 Buyer',
        'mobile' => '9866002200',
    ]);

    $item = Item::query()->create(['company_id' => $company->id, 'branch_id' => $branch->id, 'name' => 'Mango', 'code' => 'MNG1', 'is_active' => true]);
    $store = Store::query()->create(['company_id' => $company->id, 'branch_id' => $branch->id, 'name' => 'Main Shed', 'type' => 'mandi', 'is_active' => true]);
    $bank = Bank::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'SBI Mandi Branch',
        'account_no' => '9988776655',
        'ifsc' => 'SBIN0000111',
        'is_active' => true,
    ]);

    return compact('company', 'branch', 'fy', 'owner', 'supplier', 'customer', 'item', 'store', 'bank');
}

test('advance rs 20000 then patti net 38854.60 adjusts cleanly and ledger shows exact balance', function () {
    $ctx = setupM13M14Context();
    $this->actingAs($ctx['owner']);

    $supFin = app(SupplierFinanceService::class);
    $supFin->giveAdvance([
        'date' => '2026-05-05',
        'supplier_id' => $ctx['supplier']->id,
        'amount' => '20000.00',
        'mode' => 'cash',
    ]);

    expect($supFin->getUnadjustedAdvanceBalance($ctx['supplier']->id))->toBe('20000.00');

    // Inward & Sale totaling 45,220.00
    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-05-10'],
        lines: [[
            'supplier_id' => $ctx['supplier']->id,
            'item_id' => $ctx['item']->id,
            'store_id' => $ctx['store']->id,
            'purchase_mode' => PurchaseMode::COMMISSION->value,
            'qty_units' => 100,
            'gross_weight' => 2380,
        ]],
        confirm: true
    );
    $lot = $challan->lots->firstOrFail();

    app(SaleService::class)->saveSale(
        ['date' => '2026-05-11', 'customer_id' => $ctx['customer']->id, 'payment_mode' => 'credit'],
        [['lot_id' => $lot->id, 'item_id' => $ctx['item']->id, 'qty' => 100, 'weight' => 2380, 'rate' => 19]] // 45,220.00
    );

    // Charges = 2713.20 + 452.20 + 200 + 3000 = 6365.40 -> before advance = 38854.60; minus 20000 advance = 18854.60
    $pattiSvc = app(PattiService::class);
    $patti = $pattiSvc->generateDraft([
        'supplier_id' => $ctx['supplier']->id,
        'basis' => PattiBasis::LOT->value,
        'lot_ids' => [$lot->id],
        'patti_date' => '2026-05-12',
        'advance_adjusted' => '20000.00',
        'charges' => [
            ['name' => 'Commission', 'basis' => ChargeBasis::PERCENT_OF_AMOUNT->value, 'rate' => 6, 'is_commission' => true],
            ['name' => 'Mandi Fee', 'basis' => ChargeBasis::PERCENT_OF_AMOUNT->value, 'rate' => 1, 'is_commission' => false],
            ['name' => 'Hammali', 'basis' => ChargeBasis::PER_CRATE->value, 'qty' => 100, 'rate' => 2, 'is_commission' => false],
            ['name' => 'Freight', 'basis' => ChargeBasis::FIXED->value, 'rate' => 3000, 'is_commission' => false],
        ],
    ]);

    expect($patti->net_payable)->toBe('18854.60');
    $pattiSvc->finalise($patti);

    expect($supFin->getUnadjustedAdvanceBalance($ctx['supplier']->id))->toBe('0.00');

    $supplierCreditor = Account::query()
        ->where('party_id', $ctx['supplier']->id)
        ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Creditors'))
        ->firstOrFail();
    $supAdvAcc = Account::query()->where('code', 'SUP_ADV')->firstOrFail();

    $acctSvc = app(AccountService::class);
    expect($acctSvc->getAccountBalance($supplierCreditor)['closing_amount'])->toBe('18854.60')
        ->and($acctSvc->getAccountBalance($supAdvAcc)['closing_amount'])->toBe('0.00');

    // NEFT CSV export contains supplier bank details & 18854.60
    $csv = $supFin->exportNeftCsv([$patti->id]);
    expect($csv)->toContain('1234567890')->toContain('18854.60');
});

test('bounced cheque reverses receipt, restores sale balance, and flags customer', function () {
    $ctx = setupM13M14Context();
    $this->actingAs($ctx['owner']);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-05-10'],
        lines: [[
            'supplier_id' => $ctx['supplier']->id,
            'item_id' => $ctx['item']->id,
            'store_id' => $ctx['store']->id,
            'purchase_mode' => PurchaseMode::COMMISSION->value,
            'qty_units' => 10,
            'gross_weight' => 200,
        ]],
        confirm: true
    );
    $sale = app(SaleService::class)->saveSale(
        ['date' => '2026-05-11', 'customer_id' => $ctx['customer']->id, 'payment_mode' => 'credit'],
        [['lot_id' => $challan->lots->firstOrFail()->id, 'item_id' => $ctx['item']->id, 'qty' => 10, 'weight' => 200, 'rate' => 20]] // 4000
    );

    $receipt = app(CollectionService::class)->createReceipt([
        'date' => '2026-05-12',
        'party_id' => $ctx['customer']->id,
        'mode' => ReceiptMode::CHEQUE->value,
        'amount' => '4000.00',
        'ref_no' => 'CHQ001',
    ]);
    expect($sale->fresh()->paid_amount)->toBe('4000.00');

    $chequeSvc = app(ChequeAndBankService::class);
    $cheque = $chequeSvc->recordCheque([
        'direction' => 'received',
        'party_id' => $ctx['customer']->id,
        'bank_id' => $ctx['bank']->id,
        'cheque_no' => 'CHQ001',
        'cheque_date' => '2026-05-12',
        'amount' => '4000.00',
        'receipt_id' => $receipt->id,
    ]);

    $chequeSvc->bounceCheque($cheque, 250, '2026-05-14', 'Insufficient funds');

    expect($cheque->fresh()->status)->toBe(ChequeStatus::BOUNCED)
        ->and($sale->fresh()->paid_amount)->toBe('0.00')
        ->and($ctx['customer']->fresh()->risk_rating)->toBe(RiskRating::C);

    // Customer ledger should owe 4000 (bill) + 250 (bounce charge) = 4250.00
    $debtor = Account::query()
        ->where('party_id', $ctx['customer']->id)
        ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Debtors'))
        ->firstOrFail();
    expect(app(AccountService::class)->getAccountBalance($debtor)['closing_amount'])->toBe('4250.00');
});

test('brs shows unreconciled items, totals tally, loan interest works, and pages load', function () {
    $ctx = setupM13M14Context();
    $this->actingAs($ctx['owner']);

    $chequeSvc = app(ChequeAndBankService::class);
    $csv = "date,description,ref_no,debit,credit\n2026-05-10,NEFT Inward,UTR1,0,5000.00\n2026-05-11,Bank Charge,CHG1,150.00,0\n";
    $count = $chequeSvc->importBankStatementCsv($ctx['bank']->id, $csv);
    expect($count)->toBe(2);

    $brs = $chequeSvc->getBrsSummary($ctx['bank']->id);
    expect($brs['unreconciled_count'])->toBe(2)
        ->and($brs['statement_total'])->toBe('4850.00')
        ->and($brs['unreconciled_total'])->toBe('4850.00');

    $chequeSvc->reconcileLine($brs['lines']->first());
    $brsAfter = $chequeSvc->getBrsSummary($ctx['bank']->id);
    expect($brsAfter['unreconciled_count'])->toBe(1)
        ->and($brsAfter['reconciled_total'])->toBe('5000.00')
        ->and($brsAfter['unreconciled_total'])->toBe('-150.00')
        ->and(bcadd($brsAfter['reconciled_total'], $brsAfter['unreconciled_total'], 2))->toBe($brsAfter['statement_total']);

    // Loan simple interest: 10,000 @ 12% for 365 days = 1,200.00
    $supFin = app(SupplierFinanceService::class);
    $loan = $supFin->createLoan([
        'supplier_id' => $ctx['supplier']->id,
        'principal_amount' => '10000.00',
        'interest_type' => 'simple',
        'interest_rate_percent' => '12.00',
        'start_date' => '2026-04-01',
    ]);
    expect($supFin->calculateAccruedInterest($loan, '2027-04-01'))->toBe('1200.00');

    $this->get('/admin/supplier-finance-page')->assertOk();
    $this->get('/admin/cheque-and-bank-page')->assertOk();
});
