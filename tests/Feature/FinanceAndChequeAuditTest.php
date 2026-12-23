<?php

use App\Enums\ChequeDirection;
use App\Enums\ChequeStatus;
use App\Enums\LoanStatus;
use App\Enums\PartyType;
use App\Enums\VoucherStatus;
use App\Models\Account;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\SupplierLoanRepayment;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AccountService;
use App\Services\ChequeAndBankService;
use App\Services\PartyService;
use App\Services\SupplierFinanceService;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Validation\ValidationException;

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

function setupFinanceAuditContext(): array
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
        'name' => 'Fin Audit Kisan',
        'mobile' => '9813131301',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Fin Audit Buyer',
        'mobile' => '9813131302',
    ]);
    $bank = Bank::create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'SBI Mandi Branch',
        'account_no' => '3344556677',
        'ifsc' => 'SBIN0001122',
        'is_active' => true,
    ]);

    return compact('company', 'branch', 'fy', 'owner', 'supplier', 'customer', 'bank');
}

test('cheque deposit, clearance, duplicate clearance/bounce blocks, cheque cancellation, and BRS work', function () {
    $ctx = setupFinanceAuditContext();
    $this->actingAs($ctx['owner']);

    $svc = app(ChequeAndBankService::class);

    // 1. Received cheque -> deposit -> clear (auto-creates Receipt + Voucher)
    $chq = $svc->recordCheque([
        'direction' => 'received',
        'party_id' => $ctx['customer']->id,
        'bank_id' => $ctx['bank']->id,
        'cheque_no' => 'CHQ-CLR-01',
        'cheque_date' => '2026-06-05',
        'amount' => '3000.00',
    ]);
    $chq = $svc->depositCheque($chq, $ctx['bank']->id, '2026-06-06');
    expect($chq->status)->toBe(ChequeStatus::DEPOSITED);

    $chq = $svc->clearCheque($chq, '2026-06-07');
    expect($chq->status)->toBe(ChequeStatus::CLEARED)
        ->and($chq->receipt_id)->not->toBeNull()
        ->and($chq->voucher_id)->not->toBeNull();

    // Duplicate clearance is blocked!
    expect(fn () => $svc->clearCheque($chq, '2026-06-08'))->toThrow(ValidationException::class);

    // 2. Issued cheque -> cancelCheque
    $issuedChq = $svc->recordCheque([
        'direction' => 'issued',
        'party_id' => $ctx['supplier']->id,
        'bank_id' => $ctx['bank']->id,
        'cheque_no' => 'CHQ-ISS-02',
        'cheque_date' => '2026-06-07',
        'amount' => '1500.00',
    ]);
    $issuedChq = $svc->cancelCheque($issuedChq, 'Wrong payee');
    expect($issuedChq->status)->toBe(ChequeStatus::CANCELLED);
    expect(fn () => $svc->clearCheque($issuedChq))->toThrow(ValidationException::class);

    // 3. Bounce once succeeds, duplicate bounce is blocked
    $bChq = $svc->recordCheque([
        'direction' => 'received',
        'party_id' => $ctx['customer']->id,
        'bank_id' => $ctx['bank']->id,
        'cheque_no' => 'CHQ-BNC-03',
        'cheque_date' => '2026-06-08',
        'amount' => '1000.00',
    ]);
    $svc->bounceCheque($bChq, 200, '2026-06-09');
    expect(fn () => $svc->bounceCheque($bChq->fresh(), 200, '2026-06-10'))->toThrow(ValidationException::class);

    // 4. BRS CSV import & reconcile
    $csv = "date,description,ref_no,debit,credit\n2026-06-07,Cheque Clear,CHQ-CLR-01,0,3000.00\n";
    expect($svc->importBankStatementCsv($ctx['bank']->id, $csv))->toBe(1);
    $brs = $svc->getBrsSummary($ctx['bank']->id);
    expect($brs['unreconciled_count'])->toBe(1)
        ->and($brs['statement_total'])->toBe('3000.00');
});

test('supplier loan interest, repayment voucher, over-repayment block, closed loan block, and RBAC work', function () {
    $ctx = setupFinanceAuditContext();
    $this->actingAs($ctx['owner']);

    $supFin = app(SupplierFinanceService::class);
    $loan = $supFin->createLoan([
        'supplier_id' => $ctx['supplier']->id,
        'principal_amount' => '10000.00',
        'interest_rate_percent' => '10.00',
        'interest_type' => 'simple',
        'start_date' => '2026-06-01',
    ]);

    // 73 days simple interest: 10000 * 10 * 73 / 36500 = 200.00
    expect($supFin->calculateAccruedInterest($loan, '2026-08-13'))->toBe('200.00');

    // Over-repayment (> 10200.00) is blocked!
    expect(fn () => $supFin->recordLoanRepayment($loan, '10500.00', null, '2026-08-13'))
        ->toThrow(ValidationException::class);

    // Full repayment of 10200.00 (200 interest + 10000 principal) closes loan and posts voucher
    $repayment = $supFin->recordLoanRepayment($loan, '10200.00', null, '2026-08-13');
    $loan->refresh();
    expect($loan->status)->toBe(LoanStatus::CLOSED)
        ->and($repayment->interest_paid)->toBe('200.00')
        ->and($repayment->principal_paid)->toBe('10000.00')
        ->and(Voucher::where('source_type', SupplierLoanRepayment::class)->where('source_id', $repayment->id)->where('status', VoucherStatus::POSTED)->count())->toBe(1);

    // Duplicate repayment on closed loan is blocked!
    expect(fn () => $supFin->recordLoanRepayment($loan, '100.00', null, '2026-08-14'))
        ->toThrow(ValidationException::class);

    // SUP_ADV balance should be 0.00 (10000 disbursed - 10000 principal repaid)
    $supAdv = Account::where('code', 'SUP_ADV')->firstOrFail();
    expect(app(AccountService::class)->getAccountBalance($supAdv)['closing_amount'])->toBe('0.00');

    // Gate Operator blocked 403 on cheque-bank and supplier-finance
    $gateOp = User::where('email', 'gate@mandierp.local')->first();
    if ($gateOp) {
        $this->actingAs($gateOp);
        $this->get('/accounts/cheques-bank')->assertForbidden();
        $this->get('/accounts/supplier-finance')->assertForbidden();
    }
});
