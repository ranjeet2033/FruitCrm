<?php

use App\Enums\FreightPaidBy;
use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Enums\PurchaseMode;
use App\Enums\ReceiptMode;
use App\Enums\VoucherStatus;
use App\Enums\VoucherType;
use App\Exceptions\PeriodLockedException;
use App\Livewire\Pages\VoucherEntryPage;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CrateType;
use App\Models\DateLock;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\Store;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AccountingReportService;
use App\Services\ChallanService;
use App\Services\CollectionService;
use App\Services\CrateService;
use App\Services\PartyService;
use App\Services\PattiService;
use App\Services\PostingService;
use App\Services\SaleService;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Validation\ValidationException;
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

function setupAccountingAuditContext(): array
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
        'name' => 'Acc Audit Kisan',
        'mobile' => '9812121201',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Acc Audit Buyer',
        'mobile' => '9812121202',
    ]);

    $item = Item::create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Acc Apple',
        'code' => 'ACC_APL',
        'default_tare_kg' => '1.000',
        'is_active' => true,
    ]);
    $store = Store::create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Acc Shed',
        'type' => 'mandi',
        'is_active' => true,
    ]);
    $crateType = CrateType::create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Acc Crate',
        'size' => '20kg',
        'value_amount' => '250.00',
        'is_own' => true,
        'is_active' => true,
    ]);

    return compact('company', 'branch', 'fy', 'owner', 'supplier', 'customer', 'item', 'store', 'crateType');
}

test('all connected modules post balanced double-entry vouchers and reconcile trial balance, P&L, balance sheet, cash/bank/day books', function () {
    $ctx = setupAccountingAuditContext();
    $this->actingAs($ctx['owner']);

    // 1. Inward Challan (outright + advance + cash freight)
    $challan = app(ChallanService::class)->saveChallan(
        header: [
            'date' => '2026-06-02',
            'freight_amount' => '1000.00',
            'freight_paid_by' => FreightPaidBy::SUPPLIER->value,
            'freight_paid_cash' => '400.00',
        ],
        lines: [
            [
                'supplier_id' => $ctx['supplier']->id,
                'item_id' => $ctx['item']->id,
                'store_id' => $ctx['store']->id,
                'purchase_mode' => PurchaseMode::OUTRIGHT->value,
                'qty_units' => 10,
                'gross_weight' => 110,
                'tare_per_unit' => 1.0,
                'rate' => 40,
                'advance_given' => 500,
            ],
            [
                'supplier_id' => $ctx['supplier']->id,
                'item_id' => $ctx['item']->id,
                'store_id' => $ctx['store']->id,
                'purchase_mode' => PurchaseMode::COMMISSION->value,
                'qty_units' => 10,
                'gross_weight' => 110,
                'tare_per_unit' => 1.0,
            ],
        ]
    );
    $commLot = $challan->lots->firstWhere('purchase_mode', PurchaseMode::COMMISSION);

    // 2. Wholesale Sale
    app(SaleService::class)->saveSale(
        header: ['date' => '2026-06-03', 'customer_id' => $ctx['customer']->id, 'payment_mode' => PaymentMode::CREDIT->value],
        lines: [['lot_id' => $commLot->id, 'item_id' => $ctx['item']->id, 'qty' => 10, 'weight' => 100, 'rate' => 60]]
    );

    // 3. Collection Receipt (UPI -> Bank)
    app(CollectionService::class)->createReceipt([
        'date' => '2026-06-04',
        'party_id' => $ctx['customer']->id,
        'mode' => ReceiptMode::UPI->value,
        'amount' => '2500.00',
        'ref_no' => 'UPI-ACC-1',
    ]);

    // 4. Crate Lost Charge
    app(CrateService::class)->chargeLostCrates($ctx['customer']->id, $ctx['crateType']->id, 2, '2026-06-05');

    // 5. Patti Finalise + Payment
    $patti = app(PattiService::class)->generateDraft([
        'supplier_id' => $ctx['supplier']->id,
        'from_date' => '2026-06-01',
        'to_date' => '2026-06-06',
        'patti_date' => '2026-06-06',
    ]);
    $patti = app(PattiService::class)->finalise($patti);
    app(PattiService::class)->recordPayment($patti, ['date' => '2026-06-06', 'mode' => PaymentMode::CASH->value, 'amount' => '1000.00']);

    // 6. Manual Contra Voucher (Cash -> Bank)
    $cashAcc = Account::where('code', 'CASH')->firstOrFail();
    $bankAcc = Account::where('code', 'BANK')->firstOrFail();
    app(PostingService::class)->post([
        ['account_id' => $bankAcc->id, 'debit' => '500.00'],
        ['account_id' => $cashAcc->id, 'credit' => '500.00'],
    ], VoucherType::CONTRA, '2026-06-07', 'Cash deposited');

    // Assert every posted voucher has equal debit and credit totals
    $vouchers = Voucher::with('lines')->get();
    expect($vouchers->count())->toBeGreaterThanOrEqual(7);
    foreach ($vouchers as $v) {
        expect($v->total_debit)->toBe($v->total_credit);
        $lineDr = $v->lines->reduce(fn ($c, $l) => bcadd($c, (string) $l->debit, 2), '0.00');
        $lineCr = $v->lines->reduce(fn ($c, $l) => bcadd($c, (string) $l->credit, 2), '0.00');
        expect($lineDr)->toBe($v->total_debit)
            ->and($lineCr)->toBe($v->total_credit);
    }

    // Reconcile Trial Balance, P&L, Balance Sheet, Cash Book, Bank Book, Day Book
    $reports = app(AccountingReportService::class);
    $tb = $reports->trialBalance('2026-06-30', $ctx['fy']->id, $ctx['company']->id);
    $bs = $reports->balanceSheet('2026-06-30', $ctx['fy']->id, $ctx['company']->id);
    $cashBook = $reports->cashBook('2026-06-01', '2026-06-30', $cashAcc->id, $ctx['company']->id);
    $bankBook = $reports->bankBook('2026-06-01', '2026-06-30', $bankAcc->id, $ctx['company']->id);
    $dayBook = $reports->dayBook('2026-06-01', '2026-06-30', null, $ctx['company']->id);

    expect($tb['is_balanced'])->toBeTrue()
        ->and($tb['total_debit'])->toBe($tb['total_credit'])
        ->and($bs['is_balanced'])->toBeTrue()
        ->and($bs['total_assets'])->toBe($bs['total_liabilities'])
        ->and(count($cashBook['entries']))->toBeGreaterThan(0)
        ->and(count($bankBook['entries']))->toBeGreaterThan(0)
        ->and($dayBook->count())->toBeGreaterThanOrEqual(7);
});

test('voucher cancellation, policy delete block, date lock, closed FY, and RBAC are enforced', function () {
    $ctx = setupAccountingAuditContext();
    $this->actingAs($ctx['owner']);

    $cashAcc = Account::where('code', 'CASH')->firstOrFail();
    $bankAcc = Account::where('code', 'BANK')->firstOrFail();

    // Non-manual voucher type (reversal) rejected in VoucherEntryPage
    Livewire::test(VoucherEntryPage::class)
        ->set('type', VoucherType::REVERSAL->value)
        ->set('date', '2026-06-10')
        ->set('lines.0.account_id', $bankAcc->id)
        ->set('lines.0.debit', '100')
        ->set('lines.1.account_id', $cashAcc->id)
        ->set('lines.1.credit', '100')
        ->call('saveVoucher')
        ->assertHasErrors(['type']);

    // Post & cancel via VoucherEntryPage
    $v = app(PostingService::class)->post([
        ['account_id' => $bankAcc->id, 'debit' => '250.00'],
        ['account_id' => $cashAcc->id, 'credit' => '250.00'],
    ], VoucherType::CONTRA, '2026-06-10', 'Test contra');

    // Policy delete is always false
    expect($ctx['owner']->can('delete', $v))->toBeFalse();

    Livewire::test(VoucherEntryPage::class)
        ->call('cancelVoucher', $v->id)
        ->assertHasNoErrors();

    expect($v->fresh()->status)->toBe(VoucherStatus::CANCELLED)
        ->and(Voucher::where('reversal_of_id', $v->id)->count())->toBe(1);

    // Date lock blocks posting
    DateLock::withoutGlobalScope('company')->create([
        'company_id' => $ctx['company']->id,
        'locked_till_date' => '2026-06-15',
    ]);
    expect(fn () => app(PostingService::class)->post([
        ['account_id' => $bankAcc->id, 'debit' => '100.00'],
        ['account_id' => $cashAcc->id, 'credit' => '100.00'],
    ], VoucherType::CONTRA, '2026-06-14', 'Locked date'))->toThrow(PeriodLockedException::class);

    // Closed FY blocks posting
    $ctx['fy']->update(['is_closed' => true]);
    expect(fn () => app(PostingService::class)->post([
        ['account_id' => $bankAcc->id, 'debit' => '100.00'],
        ['account_id' => $cashAcc->id, 'credit' => '100.00'],
    ], VoucherType::CONTRA, '2026-06-20', 'Closed FY'))->toThrow(PeriodLockedException::class);

    // Gate Operator blocked 403 on all accounting routes
    $gateOp = User::where('email', 'gate@mandierp.local')->first();
    if ($gateOp) {
        $this->actingAs($gateOp);
        $this->get('/accounts/vouchers')->assertForbidden();
        $this->get('/accounts/day-book')->assertForbidden();
        $this->get('/accounts/ledger')->assertForbidden();
        $this->get('/accounts/day-close')->assertForbidden();
        $this->get('/accounts/year-end')->assertForbidden();
    }
});
