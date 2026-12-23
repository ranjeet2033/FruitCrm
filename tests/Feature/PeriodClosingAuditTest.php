<?php

use App\Enums\VoucherType;
use App\Exceptions\PeriodLockedException;
use App\Livewire\Admin\DateLocksPage;
use App\Livewire\Pages\DayClosePage;
use App\Livewire\Pages\YearEndClosingPage;
use App\Models\Account;
use App\Models\AccountOpeningBalance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\DateLock;
use App\Models\FinancialYear;
use App\Models\User;
use App\Services\AccountingReportService;
use App\Services\DayCloseService;
use App\Services\PostingService;
use App\Services\YearEndClosingService;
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

function setupPeriodClosingContext(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    return compact('company', 'branch', 'fy', 'owner');
}

test('day close counts denominations, computes cash difference, locks date, blocks entries, and allows authorized unlock', function () {
    $ctx = setupPeriodClosingContext();
    $this->actingAs($ctx['owner']);

    $cashAcc = Account::where('code', 'CASH')->firstOrFail();
    $salesAcc = Account::where('code', 'SALES')->firstOrFail();

    // Cash sale of 2500.00 on 2026-06-10
    app(PostingService::class)->post([
        ['account_id' => $cashAcc->id, 'debit' => '2500.00'],
        ['account_id' => $salesAcc->id, 'credit' => '2500.00'],
    ], VoucherType::RECEIPT, '2026-06-10', 'Cash sale');

    $dayCloseSvc = app(DayCloseService::class);

    // Negative denomination rejected
    expect(fn () => $dayCloseSvc->closeDay('2026-06-10', ['500' => -1]))
        ->toThrow(ValidationException::class);

    // Physical cash = 4*500 + 2*200 + 1*50 = 2450.00 (difference = -50.00)
    $dc = $dayCloseSvc->closeDay('2026-06-10', ['500' => 4, '200' => 2, '50' => 1], 'Short by 50');
    expect($dc->book_balance)->toBe('2500.00')
        ->and($dc->physical_cash)->toBe('2450.00')
        ->and($dc->difference_amount)->toBe('-50.00');

    // Locked date blocks posting on 2026-06-10
    expect(fn () => app(PostingService::class)->post([
        ['account_id' => $cashAcc->id, 'debit' => '100.00'],
        ['account_id' => $salesAcc->id, 'credit' => '100.00'],
    ], VoucherType::RECEIPT, '2026-06-10', 'Should fail'))->toThrow(PeriodLockedException::class);

    // Owner unlocks via DateLocksPage -> posting succeeds again
    $lock = DateLock::where('company_id', $ctx['company']->id)->where('is_locked', true)->firstOrFail();
    Livewire::test(DateLocksPage::class)
        ->call('toggleLock', $lock->id)
        ->assertHasNoErrors();

    $v = app(PostingService::class)->post([
        ['account_id' => $cashAcc->id, 'debit' => '100.00'],
        ['account_id' => $salesAcc->id, 'credit' => '100.00'],
    ], VoucherType::RECEIPT, '2026-06-10', 'Unlocked OK');
    expect($v->id)->not->toBeNull();
});

test('year end closing carries forward balanced opening balances, prevents duplicate closing, and blocks closed FY', function () {
    $ctx = setupPeriodClosingContext();
    $this->actingAs($ctx['owner']);

    $cashAcc = Account::where('code', 'CASH')->firstOrFail();
    $salesAcc = Account::where('code', 'SALES')->firstOrFail();
    $capAcc = Account::where('code', 'CAP')->firstOrFail();

    app(PostingService::class)->post([
        ['account_id' => $cashAcc->id, 'debit' => '5000.00'],
        ['account_id' => $capAcc->id, 'credit' => '5000.00'],
    ], VoucherType::RECEIPT, '2026-06-01', 'Capital');

    app(PostingService::class)->post([
        ['account_id' => $cashAcc->id, 'debit' => '2000.00'],
        ['account_id' => $salesAcc->id, 'credit' => '2000.00'],
    ], VoucherType::RECEIPT, '2026-06-02', 'Sales');

    $yeSvc = app(YearEndClosingService::class);
    $res = $yeSvc->closeAndCarryForward($ctx['fy'], '2027-28', '2027-04-01', '2028-03-31');
    $newFy = $res['new_year'];

    expect($res['closed_year']->is_closed)->toBeTrue()
        ->and($res['net_profit'])->toBe('2000.00')
        ->and($res['is_profit'])->toBeTrue();

    // No duplicate AccountOpeningBalance per account in new FY
    $dupes = AccountOpeningBalance::where('financial_year_id', $newFy->id)
        ->selectRaw('account_id, COUNT(*) as cnt')
        ->groupBy('account_id')
        ->having('cnt', '>', 1)
        ->count();
    expect($dupes)->toBe(0);

    // New FY Trial Balance is balanced (Cash 7000 Dr == Capital 5000 Cr + Reserves 2000 Cr)
    $tbNew = app(AccountingReportService::class)->trialBalance('2027-04-01', $newFy->id, $ctx['company']->id);
    expect($tbNew['is_balanced'])->toBeTrue()
        ->and($tbNew['total_debit'])->toBe('7000.00')
        ->and($tbNew['total_credit'])->toBe('7000.00');

    // Re-closing already closed FY is blocked
    expect(fn () => $yeSvc->closeAndCarryForward($ctx['fy']->fresh(), '2028-29', '2028-04-01', '2029-03-31'))
        ->toThrow(ValidationException::class);

    // Posting into closed FY is blocked
    expect(fn () => app(PostingService::class)->post([
        ['account_id' => $cashAcc->id, 'debit' => '100.00'],
        ['account_id' => $salesAcc->id, 'credit' => '100.00'],
    ], VoucherType::RECEIPT, '2026-06-15', 'Closed FY'))->toThrow(PeriodLockedException::class);
});
