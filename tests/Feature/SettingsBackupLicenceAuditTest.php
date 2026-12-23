<?php

use App\Livewire\Admin\BranchesPage;
use App\Livewire\Admin\FinancialYearsPage;
use App\Livewire\Admin\NumberSeriesPage;
use App\Livewire\Pages\PrintDesignerPage;
use App\Livewire\Pages\SettingsCentrePage;
use App\Models\BackupLog;
use App\Models\Branch;
use App\Models\Company;
use App\Models\DeviceToken;
use App\Models\FinancialYear;
use App\Models\ProductLicence;
use App\Models\User;
use App\Services\BackupAndImportService;
use App\Services\LicenceService;
use App\Support\Setting;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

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

function setupStep22Context(): array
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

test('settings centre saves preferences, creates and downloads local backup, and flags unconfigured cloud disks', function () {
    $ctx = setupStep22Context();
    $this->actingAs($ctx['owner']);

    Livewire::test(SettingsCentrePage::class)
        ->set('settingsValues.ui.theme', 'dark')
        ->set('settingsValues.security.session_timeout_minutes', '45')
        ->call('saveSettings')
        ->assertDispatched('mandi-toast');

    expect(Setting::get('ui.theme', 'light', $ctx['company']->id))->toBe('dark')
        ->and((string) Setting::get('security.session_timeout_minutes', '60', $ctx['company']->id))->toBe('45');

    // Manual local backup + download
    Livewire::test(SettingsCentrePage::class)
        ->call('runManualBackup')
        ->assertDispatched('mandi-toast');

    $log = BackupLog::where('company_id', $ctx['company']->id)->latest('id')->firstOrFail();
    expect($log->status)->toBe('success')
        ->and(Storage::disk('local')->exists($log->filename))->toBeTrue();

    Livewire::test(SettingsCentrePage::class)
        ->call('downloadBackup', $log->id)
        ->assertFileDownloaded(basename($log->filename));

    // Unconfigured cloud disk fails cleanly with Configuration Required
    $cloudLog = app(BackupAndImportService::class)->createBackup($ctx['company']->id, 'gdrive');
    expect($cloudLog->status)->toBe('failed')
        ->and($cloudLog->error_message)->toContain('Configuration Required');

    // Scheduled backup artisan command runs cleanly
    $this->artisan('mandi:backup-run')->assertSuccessful();
});

test('licence verification enforces expiry, grace period, max_users, and max_devices', function () {
    $ctx = setupStep22Context();
    $service = app(LicenceService::class);

    $licence = $service->activate('MANDI-2026-QA', 20, 1, now()->addDays(30)->toDateString(), $ctx['company']->id);
    expect($service->verifyLicence($licence)['valid'])->toBeTrue();

    // Exceed max_users
    $userLimitLic = $service->activate('MANDI-2026-QA-U', 2, 10, now()->addDays(30)->toDateString(), $ctx['company']->id);
    expect($service->verifyLicence($userLimitLic)['valid'])->toBeFalse()
        ->and($service->verifyLicence($userLimitLic)['status'])->toBe('user_limit');

    // Exceed max_devices (1)
    DeviceToken::create([
        'company_id' => $ctx['company']->id,
        'user_id' => $ctx['owner']->id,
        'device_name' => 'Dev 1',
        'push_token' => 'tok-1',
        'is_active' => true,
    ]);
    DeviceToken::create([
        'company_id' => $ctx['company']->id,
        'user_id' => $ctx['owner']->id,
        'device_name' => 'Dev 2',
        'push_token' => 'tok-2',
        'is_active' => true,
    ]);

    $devCheck = $service->verifyLicence($licence->fresh());
    expect($devCheck['valid'])->toBeFalse()
        ->and($devCheck['status'])->toBe('device_limit');

    // Grace period & expired
    DeviceToken::where('push_token', 'tok-2')->update(['is_active' => false]);
    $licence->update(['expires_at' => now()->subDays(2), 'grace_days' => 7]);
    expect($service->verifyLicence($licence->fresh())['status'])->toBe('grace');

    $licence->update(['expires_at' => now()->subDays(15), 'grace_days' => 7]);
    expect($service->verifyLicence($licence->fresh())['status'])->toBe('expired');
});

test('settings and admin pages enforce write permissions, tenant isolation, and load cleanly for Owner', function () {
    $ctx = setupStep22Context();

    $viewer = User::factory()->create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'is_active' => true,
    ]);
    $viewer->givePermissionTo([
        Permission::findOrCreate('settings.view', 'web'),
        Permission::findOrCreate('branches.view', 'web'),
        Permission::findOrCreate('financial_years.view', 'web'),
        Permission::findOrCreate('number_series.view', 'web'),
        Permission::findOrCreate('print_formats.view', 'web'),
    ]);

    $this->actingAs($viewer);
    Livewire::test(SettingsCentrePage::class)->call('saveSettings')->assertForbidden();
    Livewire::test(BranchesPage::class)->call('save')->assertForbidden();
    Livewire::test(FinancialYearsPage::class)->call('save')->assertForbidden();
    Livewire::test(NumberSeriesPage::class)->call('save')->assertForbidden();
    Livewire::test(PrintDesignerPage::class)->call('saveFormat')->assertForbidden();

    // Cross-company backup download blocked
    $otherCompany = Company::create(['name' => 'Other Co 22', 'code' => 'OC22', 'state' => 'Delhi', 'is_active' => true]);
    $otherBackup = BackupLog::create([
        'company_id' => $otherCompany->id,
        'filename' => 'backups/other.zip',
        'disk' => 'local',
        'size_bytes' => 10,
        'status' => 'success',
    ]);

    $this->actingAs($ctx['owner']);
    Livewire::test(SettingsCentrePage::class)
        ->call('downloadBackup', $otherBackup->id)
        ->assertNotFound();

    // Owner can open every settings route + switch locale
    foreach ([
        'settings.centre',
        'settings.company',
        'settings.branches',
        'settings.financial-years',
        'settings.date-locks',
        'settings.number-series',
        'settings.users',
        'settings.roles',
        'settings.print-designer',
        'settings.audit-logs',
        'settings.login-histories',
    ] as $routeName) {
        $this->get(route($routeName))->assertOk();
    }

    $this->get(route('context.locale', ['locale' => 'hi']))->assertRedirect();
    expect(session('locale'))->toBe('hi');
});
