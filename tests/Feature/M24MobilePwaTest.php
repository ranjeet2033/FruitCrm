<?php

use App\Enums\PartyType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\PortalOtp;
use App\Models\Receipt;
use App\Models\Unit;
use App\Models\User;
use App\Services\PartyService;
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

function setupM24Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();
    $owner->update(['mobile' => '9800000001']);

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $partyService = app(PartyService::class);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'PWA Buyer',
        'mobile' => '9844000011',
    ]);

    $supplierA = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'Supplier Alpha',
        'mobile' => '9844000022',
    ]);

    $supplierB = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'Supplier Beta',
        'mobile' => '9844000033',
    ]);

    $group = ItemGroup::create(['company_id' => $company->id, 'name' => 'Fruits', 'is_active' => true]);
    $unit = Unit::create(['company_id' => $company->id, 'name' => 'Kg', 'short_name' => 'kg', 'type' => 'weight', 'conversion_to_kg' => 1]);
    Item::create([
        'company_id' => $company->id,
        'name' => 'Mango',
        'code' => 'MNG01',
        'group_id' => $group->id,
        'base_unit_id' => $unit->id,
        'is_active' => true,
    ]);

    return compact('company', 'branch', 'fy', 'owner', 'customer', 'supplierA', 'supplierB');
}

test('5 offline receipts sync once with idempotency keys and zero duplicates', function () {
    $ctx = setupM24Context();

    $loginRes = $this->postJson('/api/v1/auth/login', [
        'mobile' => '9800000001',
        'password' => 'password',
        'device_name' => 'Android Chrome PWA',
    ])->assertOk();

    $token = $loginRes->json('token');
    expect($token)->not->toBeEmpty();

    $headers = ['Authorization' => 'Bearer ' . $token];

    // Send 5 offline receipts
    $keys = [];
    for ($i = 1; $i <= 5; $i++) {
        $key = "offline-rcpt-{$i}-" . uniqid();
        $keys[] = $key;

        $this->postJson('/api/v1/receipts', [
            'date' => now()->toDateString(),
            'party_id' => $ctx['customer']->id,
            'amount' => 1000 * $i,
            'mode' => 'cash',
        ], array_merge($headers, ['X-Idempotency-Key' => $key]))->assertCreated();
    }

    expect(Receipt::where('party_id', $ctx['customer']->id)->count())->toBe(5);

    // Replay all 5 with same idempotency keys -> still 5 receipts, no duplicates
    foreach ($keys as $idx => $key) {
        $this->postJson('/api/v1/receipts', [
            'date' => now()->toDateString(),
            'party_id' => $ctx['customer']->id,
            'amount' => 1000 * ($idx + 1),
            'mode' => 'cash',
        ], array_merge($headers, ['X-Idempotency-Key' => $key]))->assertCreated();
    }

    expect(Receipt::where('party_id', $ctx['customer']->id)->count())->toBe(5);

    // Verify incremental masters sync, dashboard summary, devices, and OpenAPI
    $this->getJson('/api/v1/masters/items?updated_since=' . urlencode(now()->subHour()->toIso8601String()), $headers)
        ->assertOk()
        ->assertJsonPath('status', 'ok');

    $this->getJson('/api/v1/dashboard/summary', $headers)->assertOk();
    $this->getJson('/api/v1/devices', $headers)->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/openapi.json')->assertOk()->assertJsonPath('openapi', '3.0.3');
});

test('supplier portal user cannot access any other supplier data', function () {
    $ctx = setupM24Context();

    // Request & verify OTP for Supplier A
    $this->post(route('portal.otp.request'), ['mobile' => $ctx['supplierA']->mobile])
        ->assertRedirect();

    $otp = PortalOtp::where('party_id', $ctx['supplierA']->id)->latest('id')->firstOrFail();

    $this->post(route('portal.otp.verify'), [
        'mobile' => $ctx['supplierA']->mobile,
        'otp_code' => $otp->otp_code,
    ])->assertRedirect(route('portal.supplier', ['party' => $ctx['supplierA']->id]));

    // Own portal works
    $this->get(route('portal.supplier', ['party' => $ctx['supplierA']->id]))
        ->assertOk()
        ->assertSee($ctx['supplierA']->name);

    // Other supplier's portal is strictly forbidden (403)
    $this->get(route('portal.supplier', ['party' => $ctx['supplierB']->id]))
        ->assertForbidden();
});

test('pwa shell, manifest, and service worker load cleanly', function () {
    $this->get('/pwa')->assertOk()->assertSee('Mandi ERP Mobile PWA');
    expect(file_exists(public_path('manifest.json')))->toBeTrue();
    expect(file_exists(public_path('sw.js')))->toBeTrue();
});
