<?php

use App\Enums\DrCr;
use App\Enums\PartyType;
use App\Enums\VoucherStatus;
use App\Enums\VoucherType;
use App\Exceptions\PeriodLockedException;
use App\Models\Account;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\User;
use App\Services\AccountService;
use App\Services\AccountingReportService;
use App\Services\DateLockService;
use App\Services\DayCloseService;
use App\Services\PartyService;
use App\Services\PostingService;
use App\Services\YearEndClosingService;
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

test('default mandi chart of accounts is seeded and system accounts cannot be deleted', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();
    TenantContext::setCompanyId($company->id);

    foreach ([
        'CAP', 'RES', 'CASH', 'BANK', 'COMM_CTRL', 'SALES', 'PURCH',
        'COMM_INC', 'HAMM_INC', 'TULAI_INC', 'FRT_INC', 'MANDI_FEE',
        'RATE_ADJ', 'CRATE_DEP', 'SUP_ADV', 'STAFF_ADV', 'GST_IN',
        'GST_OUT', 'TDS', 'RENT', 'ELEC', 'SALARY', 'LABOUR_EXP',
        'VEH_EXP', 'TEA_MISC', 'BAD_DEBTS', 'DISC_ALL', 'DISC_REC',
        'ROUND_OFF', 'SUSPENSE',
    ] as $code) {
        expect(Account::where('code', $code)->exists())->toBeTrue("Missing system account {$code}");
    }

    $cash = Account::where('code', 'CASH')->firstOrFail();
    expect($cash->is_system)->toBeTrue()
        ->and($owner->can('delete', $cash))->toBeFalse();
});

test('party creation auto creates ledger(s) and both-type party gets two ledgers', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    TenantContext::setCompanyId($company->id);
    $partyService = app(PartyService::class);

    $bothParty = $partyService->createParty([
        'type' => PartyType::BOTH,
        'name' => 'Dual Mandi Trader',
        'opening_balance' => '10000.00',
        'dr_cr' => DrCr::DR,
    ]);

    $ledgers = Account::where('party_id', $bothParty->id)->get();
    expect($ledgers)->toHaveCount(2)
        ->and($bothParty->ledger_id)->not->toBeNull();
});

test('unbalanced voucher is rejected and cancelled voucher creates reversal returning ledger to previous balance', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();
    $this->actingAs($owner);
    TenantContext::setCompanyId($company->id);

    $posting = app(PostingService::class);
    $accountService = app(AccountService::class);
    $cash = Account::where('code', 'CASH')->firstOrFail();
    $capital = Account::where('code', 'CAP')->firstOrFail();

    // Unbalanced voucher rejected
    expect(fn () => $posting->post([
        ['account_id' => $cash->id, 'debit' => 1000],
        ['account_id' => $capital->id, 'credit' => 900],
    ], VoucherType::RECEIPT, '2026-05-10', 'Unbalanced test'))
        ->toThrow(ValidationException::class);

    // Post balanced voucher
    $voucher = $posting->post([
        ['account_id' => $cash->id, 'debit' => 5000],
        ['account_id' => $capital->id, 'credit' => 5000],
    ], VoucherType::RECEIPT, '2026-05-10', 'Initial cash capital');

    expect($voucher->status)->toBe(VoucherStatus::POSTED)
        ->and($accountService->getAccountBalance($cash)['closing_amount'])->toBe('5000.00')
        ->and($accountService->getAccountBalance($capital)['closing_amount'])->toBe('5000.00');

    // Cancel creates reversal and restores balance to 0.00
    $reversal = $posting->cancel($voucher, 'Entered by mistake');

    expect($voucher->fresh()->status)->toBe(VoucherStatus::CANCELLED)
        ->and($reversal->type)->toBe(VoucherType::REVERSAL)
        ->and($reversal->reversal_of_id)->toBe($voucher->id)
        ->and($accountService->getAccountBalance($cash)['closing_amount'])->toBe('0.00')
        ->and($accountService->getAccountBalance($capital)['closing_amount'])->toBe('0.00')
        ->and($owner->can('delete', $voucher))->toBeFalse();
});

test('trial balance totals equal Dr and Cr after 100 random vouchers', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();
    $this->actingAs($owner);
    TenantContext::setCompanyId($company->id);

    $posting = app(PostingService::class);
    $accounts = Account::where('is_active', true)->pluck('id')->all();

    for ($i = 1; $i <= 100; $i++) {
        $drIdx = array_rand($accounts);
        do {
            $crIdx = array_rand($accounts);
        } while ($crIdx === $drIdx);

        $amount = number_format(random_int(100, 50000) / 100, 2, '.', '');
        $types = VoucherType::manualTypes();
        $type = $types[$i % count($types)];

        $posting->post([
            ['account_id' => $accounts[$drIdx], 'debit' => $amount],
            ['account_id' => $accounts[$crIdx], 'credit' => $amount],
        ], $type, '2026-06-' . str_pad((string) (($i % 28) + 1), 2, '0', STR_PAD_LEFT), "Random voucher #{$i}");
    }

    $tb = app(AccountingReportService::class)->trialBalance();
    expect($tb['is_balanced'])->toBeTrue()
        ->and($tb['total_debit'])->toBe($tb['total_credit'])
        ->and((float) $tb['total_debit'])->toBeGreaterThan(0);
});

test('party ledger running balance is accurate with opening balance', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();
    $this->actingAs($owner);
    TenantContext::setCompanyId($company->id);

    $customer = app(PartyService::class)->createParty([
        'type' => PartyType::CUSTOMER,
        'name' => 'Patel Fruit Buyer',
        'opening_balance' => '15000.00',
        'dr_cr' => DrCr::DR,
    ]);

    $cash = Account::where('code', 'CASH')->firstOrFail();
    $commIncome = Account::where('code', 'COMM_INC')->firstOrFail();
    $posting = app(PostingService::class);

    // Receipt of 5,000 -> running balance becomes 10,000.00 Dr
    $posting->post([
        ['account_id' => $cash->id, 'debit' => 5000],
        ['account_id' => $customer->ledger_id, 'party_id' => $customer->id, 'credit' => 5000, 'bill_no' => 'SL-0010'],
    ], VoucherType::RECEIPT, '2026-05-12', 'Ugrahi cash received');

    // Debit note of 2,500 -> running balance becomes 12,500.00 Dr
    $posting->post([
        ['account_id' => $customer->ledger_id, 'party_id' => $customer->id, 'debit' => 2500],
        ['account_id' => $commIncome->id, 'credit' => 2500],
    ], VoucherType::DEBIT_NOTE, '2026-05-15', 'Additional charge');

    $statement = app(AccountingReportService::class)->partyStatement($customer->id, '2026-05-01', '2026-05-31');

    expect($statement['opening_balance'])->toBe('15000.00')
        ->and($statement['opening_dr_cr'])->toBe('dr')
        ->and($statement['entries'])->toHaveCount(2)
        ->and($statement['entries'][0]['running_balance'])->toBe('10000.00')
        ->and($statement['entries'][0]['running_dr_cr'])->toBe('dr')
        ->and($statement['entries'][1]['running_balance'])->toBe('12500.00')
        ->and($statement['closing_balance'])->toBe('12500.00')
        ->and($statement['closing_dr_cr'])->toBe('dr');
});

test('year end closing carries correct opening balances to next year and transfers P&L', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();
    $this->actingAs($owner);
    TenantContext::setCompanyId($company->id);

    $fy26 = FinancialYear::where('name', '2026-27')->firstOrFail();
    TenantContext::setFinancialYearId($fy26->id);

    $cash = Account::where('code', 'CASH')->firstOrFail();
    $capital = Account::where('code', 'CAP')->firstOrFail();
    $commIncome = Account::where('code', 'COMM_INC')->firstOrFail();
    $rent = Account::where('code', 'RENT')->firstOrFail();
    $reserves = Account::where('code', 'RES')->firstOrFail();

    $posting = app(PostingService::class);
    $posting->post([
        ['account_id' => $cash->id, 'debit' => 50000],
        ['account_id' => $capital->id, 'credit' => 50000],
    ], VoucherType::RECEIPT, '2026-05-01', 'Capital introduced');

    $posting->post([
        ['account_id' => $cash->id, 'debit' => 12000],
        ['account_id' => $commIncome->id, 'credit' => 12000],
    ], VoucherType::RECEIPT, '2026-06-01', 'Commission earned');

    $posting->post([
        ['account_id' => $rent->id, 'debit' => 2000],
        ['account_id' => $cash->id, 'credit' => 2000],
    ], VoucherType::PAYMENT, '2026-06-02', 'Shop rent paid');

    // Net Profit = 10,000 Cr; Cash closing = 60,000 Dr; Capital closing = 50,000 Cr
    $result = app(YearEndClosingService::class)->closeAndCarryForward(
        $fy26,
        '2027-28',
        '2027-04-01',
        '2028-03-31'
    );

    $newFy = $result['new_year'];
    $accountService = app(AccountService::class);

    expect($result['closed_year']->is_locked)->toBeTrue()
        ->and($result['net_profit'])->toBe('10000.00')
        ->and($result['is_profit'])->toBeTrue()
        ->and($accountService->getOpeningBalance($cash, $newFy->id)['amount'])->toBe('60000.00')
        ->and($accountService->getOpeningBalance($capital, $newFy->id)['amount'])->toBe('50000.00')
        ->and($accountService->getOpeningBalance($reserves, $newFy->id)['amount'])->toBe('10000.00')
        ->and($accountService->getOpeningBalance($reserves, $newFy->id)['dr_cr'])->toBe(DrCr::CR);

    $newTb = app(AccountingReportService::class)->trialBalance(null, $newFy->id, $company->id);
    expect($newTb['is_balanced'])->toBeTrue()
        ->and($newTb['total_debit'])->toBe('60000.00')
        ->and($newTb['total_credit'])->toBe('60000.00');
});

test('day close counts cash denominations, locks the day, and filament m12 screens load', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();
    $this->actingAs($owner);
    TenantContext::setCompanyId($company->id);

    $cash = Account::where('code', 'CASH')->firstOrFail();
    $capital = Account::where('code', 'CAP')->firstOrFail();

    app(PostingService::class)->post([
        ['account_id' => $cash->id, 'debit' => 1500],
        ['account_id' => $capital->id, 'credit' => 1500],
    ], VoucherType::RECEIPT, '2026-07-01', 'Cash receipt');

    $dayClose = app(DayCloseService::class)->closeDay('2026-07-01', [
        '500' => 2,
        '100' => 5,
    ], 'Drawer tallied');

    expect($dayClose->book_balance)->toBe('1500.00')
        ->and($dayClose->physical_cash)->toBe('1500.00')
        ->and($dayClose->difference_amount)->toBe('0.00')
        ->and(app(DateLockService::class)->isDateLocked('2026-07-01', $company->id))->toBeTrue();

    expect(fn () => app(PostingService::class)->post([
        ['account_id' => $cash->id, 'debit' => 100],
        ['account_id' => $capital->id, 'credit' => 100],
    ], VoucherType::RECEIPT, '2026-07-01', 'Late entry'))
        ->toThrow(PeriodLockedException::class);

    foreach ([
        '/modules/accounts',
        '/admin/account-groups',
        '/admin/accounts',
        '/admin/vouchers',
        '/admin/voucher-entry-page',
        '/admin/account-ledger-report-page',
        '/admin/day-book-report-page',
        '/admin/financial-statements-page',
        '/admin/day-close-page',
        '/admin/year-end-closing-page',
    ] as $url) {
        $this->get($url)->assertOk();
    }
});
