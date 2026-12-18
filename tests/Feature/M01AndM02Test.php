<?php

use App\Enums\DocumentType;
use App\Enums\LoginEventType;
use App\Enums\SettingGroup;
use App\Exceptions\PeriodLockedException;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\LoginHistory;
use App\Models\NumberSeries as NumberSeriesModel;
use App\Models\User;
use App\Services\CompanyService;
use App\Services\DateLockService;
use App\Services\FinancialYearService;
use App\Services\RolePermissionService;
use App\Services\UserSecurityService;
use App\Support\NumberSeries;
use App\Support\PermissionRegistry;
use App\Support\Setting;
use App\Support\TenantContext;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

afterEach(function () {
    TenantContext::reset();
});

test('first run setup wizard creates company, branch, financial year, number series, settings, and logs in owner', function () {
    $this->get('/')->assertRedirect('/setup');

    $response = $this->post('/setup', [
        'company_name' => 'Mahakal Sabzi Bhandar',
        'company_name_hi' => 'महाकाल सब्जी भंडार',
        'owner_name' => 'Vikram Joshi',
        'company_code' => 'MSB',
        'company_mobile' => '9826111222',
        'gstin' => '23AABCM1234F1Z5',
        'pan' => 'AABCM1234F',
        'mandi_licence_no' => 'MP-UJJ-2026-09',
        'mandi_licence_expiry' => '2028-03-31',
        'company_address' => 'Shop 5, Krishi Upaj Mandi',
        'city' => 'Ujjain',
        'state' => 'Madhya Pradesh',
        'pincode' => '456001',
        'bank_name' => 'State Bank of India',
        'bank_account_no' => '12345678901',
        'bank_ifsc' => 'SBIN0001234',
        'bank_branch' => 'Ujjain Mandi',
        'currency' => 'INR',
        'default_commission_rate' => '6.00',
        'default_mandi_fee_rate' => '1.50',
        'branch_name' => 'Main Yard Shop 5',
        'branch_code' => 'MAIN',
        'fy_name' => '2026-27',
        'fy_start_date' => '01-04-2026',
        'fy_end_date' => '31-03-2027',
        'owner_email' => 'vikram@mahakal.local',
        'owner_mobile' => '9826111222',
        'owner_language' => 'en',
        'owner_password' => 'secret123',
        'owner_password_confirmation' => 'secret123',
    ]);

    $response->assertRedirect('/dashboard');
    $this->assertAuthenticated();

    $company = Company::where('code', 'MSB')->firstOrFail();
    $branch = Branch::withoutGlobalScope('company')->where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::withoutGlobalScope('company')->where('company_id', $company->id)->firstOrFail();
    $owner = User::where('email', 'vikram@mahakal.local')->firstOrFail();

    expect($company->owner_name)->toBe('Vikram Joshi')
        ->and($branch->is_default)->toBeTrue()
        ->and($fy->is_current)->toBeTrue()
        ->and($owner->hasRole('Owner'))->toBeTrue()
        ->and(NumberSeriesModel::withoutGlobalScope('company')->where('company_id', $company->id)->count())->toBe(count(DocumentType::cases()))
        ->and(Setting::get('security.session_timeout_minutes', null, $company->id))->toBe(60);

    // Setup route redirects once configured
    $this->get('/setup')->assertRedirect('/dashboard');
});

test('all seven mandi roles are seeded and gate operator cannot see sales or accounts menus', function () {
    $this->seed([RolePermissionSeeder::class, MandiFoundationSeeder::class]);

    foreach (['Owner', 'Manager', 'Accountant', 'Sale Operator', 'Gate Operator', 'Collection Agent', 'Salesman'] as $roleName) {
        expect(Role::where('name', $roleName)->exists())->toBeTrue();
    }

    $gateUser = User::where('email', 'gate@mandierp.local')->firstOrFail();

    $this->actingAs($gateUser)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('/inward/challans')
        ->assertSee('/admin/crate-management-page')
        ->assertDontSee('/sales/pos')
        ->assertDontSee('/modules/accounts');

    $this->actingAs($gateUser)->get('/modules/inward')->assertOk();
    $this->actingAs($gateUser)->get('/modules/sales')->assertForbidden();
    $this->actingAs($gateUser)->get('/modules/accounts')->assertForbidden();
    $this->actingAs($gateUser)->get('/admin')->assertForbidden();
});

test('editing a record writes an audit log with old and new values', function () {
    $this->seed([RolePermissionSeeder::class, MandiFoundationSeeder::class]);

    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();
    $this->actingAs($owner);

    $company = Company::where('code', 'SGFC')->firstOrFail();
    TenantContext::setCompanyId($company->id);

    $branch = Branch::where('code', 'MAIN')->firstOrFail();
    $oldName = $branch->name;

    app(CompanyService::class)->saveBranch($company, [
        'name' => 'Main Mandi Shop #12 Updated',
        'code' => $branch->code,
        'is_default' => true,
        'is_active' => true,
    ], $branch);

    $activity = Activity::query()
        ->where('subject_type', Branch::class)
        ->where('subject_id', $branch->id)
        ->where('event', 'updated')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->causer_id)->toBe($owner->id)
        ->and($activity->properties->get('old')['name'] ?? null)->toBe($oldName)
        ->and($activity->properties->get('attributes')['name'] ?? null)->toBe('Main Mandi Shop #12 Updated');
});

test('date lock service rejects entries on or before locked till date with friendly message', function () {
    $this->seed([RolePermissionSeeder::class, MandiFoundationSeeder::class]);

    $company = Company::where('code', 'SGFC')->firstOrFail();
    $dateLockService = app(DateLockService::class);

    $dateLockService->lockTillDate('2026-06-15', $company->id, null, 'Monthly audit completed');

    expect($dateLockService->isDateLocked('10-06-2026', $company->id))->toBeTrue()
        ->and($dateLockService->isDateLocked('15-06-2026', $company->id))->toBeTrue()
        ->and($dateLockService->isDateLocked('16-06-2026', $company->id))->toBeFalse();

    expect(fn () => $dateLockService->assertDateUnlocked('15-06-2026', $company->id))
        ->toThrow(PeriodLockedException::class, '15-06-2026');
});

test('financial year switching, locking, settings json lookup, and number series yearly reset work properly', function () {
    $this->seed([RolePermissionSeeder::class, MandiFoundationSeeder::class]);

    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::withoutGlobalScope('company')->where('company_id', $company->id)->where('code', 'MAIN')->firstOrFail();
    $fyService = app(FinancialYearService::class);

    Setting::set('commission.custom_tiers', ['fruit' => 8, 'sabzi' => 6], SettingGroup::COMMISSION, $company->id);
    expect(Setting::get('commission.custom_tiers', [], $company->id))->toBe(['fruit' => 8, 'sabzi' => 6])
        ->and(Setting::get('missing.key', 'fallback', $company->id))->toBe('fallback');

    $n1 = NumberSeries::next('sale', $company->id, $branch->id);
    $n2 = NumberSeries::next('sale', $company->id, $branch->id);
    expect($n1)->toBe('SL-0001')
        ->and($n2)->toBe('SL-0002');

    $nextFy = $fyService->createYear($company, [
        'name' => '2027-28',
        'start_date' => '2027-04-01',
        'end_date' => '2028-03-31',
        'is_current' => false,
    ]);

    $fyService->switchCurrentYear($nextFy);
    expect($nextFy->fresh()->is_current)->toBeTrue();

    // Switching FY triggers reset_yearly back to 0001
    $n3 = NumberSeries::next('sale', $company->id, $branch->id, $nextFy->id);
    expect($n3)->toBe('SL-0001');

    $fyService->lockYear($nextFy);
    expect($nextFy->fresh()->is_locked)->toBeTrue()
        ->and(app(DateLockService::class)->isDateLocked('2027-05-01', $company->id))->toBeTrue();
});

test('force password change, login history, session timeout, and admin m01/m02 screens work', function () {
    $this->seed([RolePermissionSeeder::class, MandiFoundationSeeder::class]);

    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();
    $munim = User::where('email', 'munim@mandierp.local')->firstOrFail();

    app(UserSecurityService::class)->resetPassword($munim, 'TempPass@123', true);
    expect($munim->fresh()->must_change_password)->toBeTrue();

    $this->post('/login', [
        'email' => 'munim@mandierp.local',
        'password' => 'TempPass@123',
    ])->assertRedirect('/password/force-change');

    $this->get('/dashboard')->assertRedirect('/password/force-change');

    $this->post('/password/force-change', [
        'password' => 'NewSecurePass@2026',
        'password_confirmation' => 'NewSecurePass@2026',
    ])->assertRedirect('/dashboard');

    expect($munim->fresh()->must_change_password)->toBeFalse()
        ->and(Hash::check('NewSecurePass@2026', $munim->fresh()->password))->toBeTrue();

    expect(LoginHistory::withoutGlobalScope('company')
        ->where('user_id', $munim->id)
        ->where('event', LoginEventType::LOGIN)
        ->exists())->toBeTrue();

    // Session timeout triggers auto-logout
    Setting::set('security.session_timeout_minutes', 5, SettingGroup::SECURITY, $owner->company_id);
    $this->actingAs($owner)
        ->withSession(['last_activity_at' => now()->subMinutes(10)->timestamp])
        ->get('/dashboard')
        ->assertRedirect('/login');

    $this->assertGuest();

    // Admin M01/M02 screens load for Owner
    $this->actingAs($owner)
        ->withSession(['last_activity_at' => now()->timestamp]);

    foreach ([
        '/admin/company-profile-page',
        '/admin/role-permission-matrix-page',
        '/admin/number-series',
        '/admin/settings',
        '/admin/audit-logs',
        '/admin/login-histories',
    ] as $url) {
        $this->get($url)->assertOk();
    }

    // Permission registry includes auto-discovered resources and 7 actions
    expect(PermissionRegistry::allPermissionNames())
        ->toContain('sales.approve', 'inward.print', 'number_series.view', 'audit_logs.view');

    // RolePermissionService updates role permissions cleanly
    $saleOp = Role::where('name', 'Sale Operator')->firstOrFail();
    app(RolePermissionService::class)->updateRolePermissions($saleOp, ['dashboard.view', 'sales.view', 'sales.create']);
    expect($saleOp->fresh()->hasPermissionTo('sales.create'))->toBeTrue()
        ->and($saleOp->fresh()->hasPermissionTo('accounts.view'))->toBeFalse();
});
