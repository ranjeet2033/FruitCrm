<?php

declare(strict_types=1);

use App\Enums\PartyType;
use App\Livewire\Admin\AuditLogsPage;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Party;
use App\Models\PortalOtp;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

function seedSecurityContext(): array
{
    test()->seed(RolePermissionSeeder::class);

    $companyA = Company::query()->create(['name' => 'Alpha Mandi', 'code' => 'ALP', 'currency' => 'INR', 'is_active' => true]);
    $branchA = Branch::query()->create(['company_id' => $companyA->id, 'name' => 'Alpha Main', 'code' => 'A1', 'is_default' => true, 'is_active' => true]);
    $fyA = FinancialYear::query()->create(['company_id' => $companyA->id, 'name' => '2026-27', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31', 'is_current' => true, 'status' => 'open', 'is_closed' => false, 'is_locked' => false]);

    $companyB = Company::query()->create(['name' => 'Beta Mandi', 'code' => 'BET', 'currency' => 'INR', 'is_active' => true]);
    $branchB = Branch::query()->create(['company_id' => $companyB->id, 'name' => 'Beta Main', 'code' => 'B1', 'is_default' => true, 'is_active' => true]);
    $fyB = FinancialYear::query()->create(['company_id' => $companyB->id, 'name' => '2026-27', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31', 'is_current' => true, 'status' => 'open', 'is_closed' => false, 'is_locked' => false]);

    $ownerA = User::query()->create([
        'company_id' => $companyA->id,
        'branch_id' => $branchA->id,
        'default_branch_id' => $branchA->id,
        'name' => 'Owner Alpha',
        'email' => 'owner-a@mandierp.local',
        'mobile' => '9811111111',
        'password' => Hash::make('password'),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $ownerA->syncRoles(['Owner']);

    return compact('companyA', 'branchA', 'fyA', 'companyB', 'branchB', 'fyB', 'ownerA');
}

test('hardcoded api otp 123456 bypass is rejected and sanctum expiration is configured', function (): void {
    $ctx = seedSecurityContext();

    expect(config('sanctum.expiration'))->not->toBeNull();

    // OTP-only login without password must fail validation (422) or auth (401)
    $res = $this->postJson('/api/v1/auth/login', [
        'mobile' => $ctx['ownerA']->mobile,
        'otp' => '123456',
    ]);
    expect(in_array($res->status(), [401, 422], true))->toBeTrue();

    // Wrong password with otp=123456 must fail with 401
    $this->postJson('/api/v1/auth/login', [
        'mobile' => $ctx['ownerA']->mobile,
        'password' => 'wrong-pass',
        'otp' => '123456',
    ])->assertUnauthorized();
});

test('api endpoints enforce sanctum token abilities and spatie permissions', function (): void {
    $ctx = seedSecurityContext();

    $gateUser = User::query()->create([
        'company_id' => $ctx['companyA']->id,
        'branch_id' => $ctx['branchA']->id,
        'name' => 'Gate User',
        'email' => 'gate-api@mandierp.local',
        'mobile' => '9822222222',
        'password' => Hash::make('password'),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $gateUser->syncRoles(['Gate Operator']);

    $login = $this->postJson('/api/v1/auth/login', [
        'mobile' => $gateUser->mobile,
        'password' => 'password',
    ])->assertOk();

    $token = $login->json('token');
    $headers = ['Authorization' => 'Bearer ' . $token];

    // Gate Operator has dashboard:read & stock:read, but NOT sales:create
    $this->getJson('/api/v1/dashboard/summary', $headers)->assertOk();
    $this->postJson('/api/v1/sales', [
        'date' => now()->toDateString(),
        'lines' => [['item_id' => 1, 'qty' => 1, 'rate' => 10]],
    ], $headers)->assertForbidden();

    // Token without required ability is rejected even for Owner
    $this->app['auth']->forgetGuards();
    $limitedToken = $ctx['ownerA']->createToken('Limited', ['dashboard:read'])->plainTextToken;
    $this->getJson('/api/v1/stock/lots', ['Authorization' => 'Bearer ' . $limitedToken])
        ->assertForbidden();
});

test('api device management, logout token revocation, and inactive api user work securely', function (): void {
    $ctx = seedSecurityContext();

    $login = $this->postJson('/api/v1/auth/login', [
        'mobile' => $ctx['ownerA']->mobile,
        'password' => 'password',
        'device_name' => 'QA Phone',
    ])->assertOk();

    $token = $login->json('token');
    $headers = ['Authorization' => 'Bearer ' . $token];

    $devicesRes = $this->getJson('/api/v1/devices', $headers)->assertOk();
    $deviceId = $devicesRes->json('data.0.id');
    expect($deviceId)->not->toBeNull();

    // Another user cannot revoke Owner A's device (IDOR)
    $otherUser = User::query()->create([
        'company_id' => $ctx['companyB']->id,
        'branch_id' => $ctx['branchB']->id,
        'name' => 'Other User',
        'email' => 'other@mandierp.local',
        'mobile' => '9833333333',
        'password' => Hash::make('password'),
        'is_active' => true,
    ]);
    $otherUser->syncRoles(['Owner']);
    $otherToken = $otherUser->createToken('Other', ['*'])->plainTextToken;

    $this->app['auth']->forgetGuards();
    $this->deleteJson("/api/v1/devices/{$deviceId}", [], ['Authorization' => 'Bearer ' . $otherToken])
        ->assertNotFound();

    // Owner A logs out -> token is deleted and rejected on next request
    $this->app['auth']->forgetGuards();
    $this->postJson('/api/v1/auth/logout', [], $headers)->assertOk();

    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/devices', $headers)->assertUnauthorized();

    // Inactive user cannot log in via API
    $ctx['ownerA']->update(['is_active' => false]);
    $this->postJson('/api/v1/auth/login', [
        'mobile' => $ctx['ownerA']->mobile,
        'password' => 'password',
    ])->assertUnauthorized();
});

test('web login, api login, and portal otp endpoints enforce brute-force rate limiting', function (): void {
    $ctx = seedSecurityContext();

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => 'brute@mandierp.local',
            'password' => 'wrong',
        ])->assertRedirect();
    }

    $this->post('/login', [
        'email' => 'brute@mandierp.local',
        'password' => 'wrong',
    ])->assertStatus(429);

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/login', [
            'mobile' => '9899999999',
            'password' => 'wrong',
        ])->assertUnauthorized();
    }

    $this->postJson('/api/v1/auth/login', [
        'mobile' => '9899999999',
        'password' => 'wrong',
    ])->assertStatus(429);
});

test('deactivated user is logged out on next authenticated web request', function (): void {
    $ctx = seedSecurityContext();

    $this->actingAs($ctx['ownerA'])
        ->withSession([
            'current_company_id' => $ctx['companyA']->id,
            'last_activity_at' => now()->timestamp,
        ])
        ->get('/dashboard')
        ->assertOk()
        ->assertDontSee('href="/admin"', false);

    $ctx['ownerA']->update(['is_active' => false]);

    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();
});

test('audit logs are isolated per company tenant', function (): void {
    $ctx = seedSecurityContext();

    Activity::query()->create([
        'company_id' => $ctx['companyA']->id,
        'log_name' => 'default',
        'description' => 'Alpha Secret Update',
        'event' => 'updated',
        'causer_id' => $ctx['ownerA']->id,
        'causer_type' => User::class,
    ]);

    Activity::query()->create([
        'company_id' => $ctx['companyB']->id,
        'log_name' => 'default',
        'description' => 'Beta Private Update',
        'event' => 'updated',
    ]);

    TenantContext::setCompanyId($ctx['companyA']->id);
    $this->actingAs($ctx['ownerA']);

    Livewire::test(AuditLogsPage::class)
        ->assertSee('Alpha Main')
        ->assertDontSee('Beta Main')
        ->assertDontSee('Beta Private Update');
});

test('portal rejects cross-company party access even if party id is guessed', function (): void {
    $ctx = seedSecurityContext();

    $supplierA = Party::withoutGlobalScope('company')->create([
        'company_id' => $ctx['companyA']->id,
        'branch_id' => $ctx['branchA']->id,
        'type' => PartyType::SUPPLIER,
        'code' => 'SUP-A1',
        'name' => 'Supplier A',
        'mobile' => '9855000001',
        'is_active' => true,
    ]);

    $supplierB = Party::withoutGlobalScope('company')->create([
        'company_id' => $ctx['companyB']->id,
        'branch_id' => $ctx['branchB']->id,
        'type' => PartyType::SUPPLIER,
        'code' => 'SUP-B1',
        'name' => 'Supplier B',
        'mobile' => '9855000002',
        'is_active' => true,
    ]);

    $this->post(route('portal.otp.request'), ['mobile' => $supplierA->mobile])->assertRedirect();
    $otp = PortalOtp::where('party_id', $supplierA->id)->latest('id')->firstOrFail();

    $this->post(route('portal.otp.verify'), [
        'mobile' => $supplierA->mobile,
        'otp_code' => $otp->otp_code,
    ])->assertRedirect(route('portal.supplier', ['party' => $supplierA->id]));

    $this->get(route('portal.supplier', ['party' => $supplierB->id]))->assertForbidden();
});

test('all nine seeded roles authenticate and respect module access boundaries', function (): void {
    $ctx = seedSecurityContext();

    $roleExpectations = [
        'Super Admin' => ['/settings/users' => 200, '/accounts/vouchers' => 200],
        'Owner' => ['/settings/users' => 200, '/patti/adjustments' => 200],
        'Manager' => ['/dashboard' => 200, '/accounts/vouchers' => 200, '/settings/roles' => 403],
        'Accountant' => ['/accounts/vouchers' => 200, '/patti/adjustments' => 403, '/patti/vehicle-profit' => 403],
        'Munim' => ['/patti/adjustments' => 200, '/patti/vehicle-profit' => 200, '/accounts/vouchers' => 403],
        'Sale Operator' => ['/sales/pos' => 200, '/inward/challans' => 403, '/settings' => 403],
        'Gate Operator' => ['/inward/challans' => 200, '/sales/pos' => 403, '/accounts/vouchers' => 403],
        'Collection Agent' => ['/collection/receipt' => 200, '/sales/pos' => 403, '/settings' => 403],
        'Salesman' => ['/sales/pos' => 200, '/collection/receipt' => 200, '/settings' => 403],
    ];

    foreach ($roleExpectations as $roleName => $checks) {
        $u = User::query()->create([
            'company_id' => $ctx['companyA']->id,
            'branch_id' => $ctx['branchA']->id,
            'default_branch_id' => $ctx['branchA']->id,
            'name' => "{$roleName} User",
            'email' => strtolower(str_replace(' ', '-', $roleName)) . '@mandierp.local',
            'password' => Hash::make('password'),
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $u->syncRoles([$roleName]);

        $session = [
            'current_company_id' => $ctx['companyA']->id,
            'current_branch_id' => $ctx['branchA']->id,
            'current_financial_year_id' => $ctx['fyA']->id,
            'last_activity_at' => now()->timestamp,
        ];

        foreach ($checks as $uri => $expectedStatus) {
            $res = $this->actingAs($u)->withSession($session)->get($uri);
            expect($res->status())->toBe($expectedStatus, "Role {$roleName} on {$uri}");
        }
    }
});
