<?php

use App\Contracts\AiHelperInterface;
use App\Enums\VoucherType;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Sale;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AccountingReportService;
use App\Services\BackupAndImportService;
use App\Services\LicenceService;
use App\Services\MultiBranchService;
use App\Services\PostingService;
use App\Support\Setting;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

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

function setupM26Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch1 = Branch::where('company_id', $company->id)->firstOrFail();
    $branch2 = Branch::create([
        'company_id' => $company->id,
        'name' => 'Okhla Branch',
        'code' => 'OKH',
        'is_default' => false,
    ]);
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch1->id);
    TenantContext::setFinancialYearId($fy->id);

    return compact('company', 'branch1', 'branch2', 'fy', 'owner');
}

test('backup zip restores into a clean db and trial balance matches the original', function () {
    $ctx = setupM26Context();
    $this->actingAs($ctx['owner']);

    $cash = Account::where('company_id', $ctx['company']->id)->where('code', 'CASH')->firstOrFail();
    $sales = Account::where('company_id', $ctx['company']->id)->where('code', 'SALES')->firstOrFail();

    app(PostingService::class)->post([
        ['account_id' => $cash->id, 'debit' => '5000.00', 'narration' => 'Backup Test'],
        ['account_id' => $sales->id, 'credit' => '5000.00', 'narration' => 'Backup Test'],
    ], VoucherType::RECEIPT, now()->toDateString(), 'Backup Check');

    $tbBefore = app(AccountingReportService::class)->trialBalance(now()->toDateString(), null, $ctx['company']->id);

    $backupService = app(BackupAndImportService::class);
    $log = $backupService->createBackup($ctx['company']->id, 'local');

    expect($log->status)->toBe('success')
        ->and($log->size_bytes)->toBeGreaterThan(0);

    $zipPath = Storage::disk('local')->path($log->filename);
    expect(file_exists($zipPath))->toBeTrue();

    // Wipe vouchers to simulate a clean DB before restore
    Schema::disableForeignKeyConstraints();
    DB::table('voucher_lines')->truncate();
    DB::table('vouchers')->truncate();
    Schema::enableForeignKeyConstraints();

    expect(Voucher::count())->toBe(0);

    // Restore from ZIP
    $res = $backupService->restoreFromZip($zipPath);
    expect($res['restored_tables'])->toBeGreaterThan(5);

    $tbAfter = app(AccountingReportService::class)->trialBalance(now()->toDateString(), null, $ctx['company']->id);
    expect($tbAfter['total_debit'])->toBe($tbBefore['total_debit'])
        ->and($tbAfter['total_credit'])->toBe($tbBefore['total_credit']);

    @unlink($zipPath);
});

test('branch user cannot see or access another branch data', function () {
    $ctx = setupM26Context();

    $branchUser = User::factory()->create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch1']->id,
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $branchUser->assignRole('Sale Operator');
    $branchUser->assignedBranches()->sync([$ctx['branch1']->id]);

    $multiBranch = app(MultiBranchService::class);
    $visibleIds = $multiBranch->visibleBranchesForUser($branchUser)->pluck('id')->all();

    expect($visibleIds)->toContain($ctx['branch1']->id)
        ->and($visibleIds)->not->toContain($ctx['branch2']->id)
        ->and($multiBranch->canAccessBranch($branchUser, $ctx['branch1']->id))->toBeTrue()
        ->and($multiBranch->canAccessBranch($branchUser, $ctx['branch2']->id))->toBeFalse();

    expect(fn () => $multiBranch->assertCanAccessBranch($branchUser, $ctx['branch2']->id))
        ->toThrow(AuthorizationException::class);
});

test('ai parse feature parses quick entry into draft and never saves without confirmation', function () {
    $ctx = setupM26Context();
    Setting::set('ai.enabled', true, 'general', $ctx['company']->id);

    $salesBefore = Sale::count();
    $draft = app(AiHelperInterface::class)->parseQuickEntryText('Ramesh 10 crate tamatar 22 rupaye', $ctx['company']->id);

    expect($draft['enabled'])->toBeTrue()
        ->and($draft['party_query'])->toBe('Ramesh')
        ->and($draft['qty'])->toBe('10.000')
        ->and($draft['unit'])->toBe('crate')
        ->and($draft['item_query'])->toBe('tamatar')
        ->and($draft['rate'])->toBe('22.00')
        ->and($draft['requires_confirmation'])->toBeTrue()
        ->and(Sale::count())->toBe($salesBefore);
});

test('product licence activation, offline token, and dry-run import work', function () {
    $ctx = setupM26Context();

    $licenceService = app(LicenceService::class);
    $lic = $licenceService->activate('MANDI-ENT-2026', 25, 25, now()->addYear()->toDateString(), $ctx['company']->id);
    $check = $licenceService->verifyLicence($lic);

    expect($check['valid'])->toBeTrue()
        ->and($check['status'])->toBe('active')
        ->and($lic->offline_token)->not->toBeEmpty();

    $dry = app(BackupAndImportService::class)->importOpeningBalances([
        ['party_code' => 'MISSING-999', 'opening_balance' => 1000, 'dr_cr' => 'dr'],
    ], true, $ctx['company']->id);

    expect($dry['dry_run'])->toBeTrue()
        ->and($dry['error_count'])->toBe(1);
});
