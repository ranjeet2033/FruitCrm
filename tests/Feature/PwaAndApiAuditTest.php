<?php

use App\Enums\PartyType;
use App\Enums\PurchaseMode;
use App\Enums\StoreType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\DateLock;
use App\Models\DeviceToken;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Party;
use App\Models\Patti;
use App\Models\Receipt;
use App\Models\Sale;
use App\Models\Store;
use App\Models\Unit;
use App\Models\User;
use App\Services\ChallanService;
use App\Services\PartyService;
use App\Services\PattiService;
use App\Services\SaleService;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\PersonalAccessToken;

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

function setupStep23Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();
    $owner->update(['mobile' => '9800000001']);

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $store = Store::firstOrCreate(
        ['company_id' => $company->id, 'name' => 'Step23 Store'],
        ['branch_id' => $branch->id, 'type' => StoreType::MANDI, 'is_active' => true]
    );
    $group = ItemGroup::create(['company_id' => $company->id, 'name' => 'Veg23', 'is_active' => true]);
    $unit = Unit::create(['company_id' => $company->id, 'name' => 'Kg', 'short_name' => 'kg', 'type' => 'weight', 'conversion_to_kg' => 1]);
    $item = Item::create([
        'company_id' => $company->id,
        'name' => 'Potato23',
        'code' => 'POT23',
        'group_id' => $group->id,
        'base_unit_id' => $unit->id,
        'is_active' => true,
    ]);

    $partyService = app(PartyService::class);
    $supplier = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'Supplier 23',
        'mobile' => '9855000011',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Customer 23',
        'mobile' => '9855000022',
    ]);

    return compact('company', 'branch', 'fy', 'owner', 'store', 'item', 'supplier', 'customer');
}

test('all 14 API endpoints, OpenAPI spec, PWA files, and idempotency endpoint scoping work cleanly', function () {
    $ctx = setupStep23Context();

    // 1. OpenAPI documents all 14 endpoints
    $openApi = $this->getJson('/api/v1/openapi.json')->assertOk();
    expect(count($openApi->json('paths')))->toBe(14);

    // 2. PWA shell, manifest, and service worker
    $this->get('/pwa')->assertOk();
    expect(file_exists(public_path('manifest.json')))->toBeTrue()
        ->and(file_exists(public_path('sw.js')))->toBeTrue();

    // 3. Login + invalid credentials
    $this->postJson('/api/v1/auth/login', [
        'mobile' => '9800000001',
        'password' => 'wrong-password',
    ])->assertUnauthorized();

    $loginRes = $this->postJson('/api/v1/auth/login', [
        'mobile' => '9800000001',
        'password' => 'password',
        'device_name' => 'Step23 Device',
    ])->assertOk();
    $token = $loginRes->json('token');
    $headers = ['Authorization' => 'Bearer ' . $token];

    // 4. Push registration & devices list
    $this->postJson('/api/v1/push/register', [
        'push_token' => 'push-23-abc',
        'device_name' => 'Step23 Device',
    ], $headers)->assertOk();
    $devicesRes = $this->getJson('/api/v1/devices', $headers)->assertOk()->assertJsonCount(1, 'data');
    $deviceId = $devicesRes->json('data.0.id');

    // 5. Masters sync (all 4 valid types + 404 unknown)
    foreach (['items', 'parties', 'areas', 'vehicles'] as $type) {
        $this->getJson("/api/v1/masters/{$type}", $headers)->assertOk()->assertJsonPath('status', 'ok');
    }
    $this->getJson('/api/v1/masters/unknown_type', $headers)->assertNotFound();

    // 6. Create Challan (Idempotent)
    $challanRes = $this->postJson('/api/v1/challans', [
        'date' => now()->toDateString(),
        'lines' => [[
            'supplier_id' => $ctx['supplier']->id,
            'item_id' => $ctx['item']->id,
            'store_id' => $ctx['store']->id,
            'purchase_mode' => PurchaseMode::COMMISSION->value,
            'qty_units' => 10,
            'gross_weight' => 200,
            'tare_weight' => 0,
        ]],
    ], array_merge($headers, ['X-Idempotency-Key' => 'step23-challan-1']))->assertCreated();

    $lotId = \App\Models\Lot::where('company_id', $ctx['company']->id)->latest('id')->value('id');

    // 7. Stock lots, Dashboard summary, Customer ledger
    $this->getJson('/api/v1/stock/lots', $headers)->assertOk()->assertJsonPath('status', 'ok');
    $this->getJson('/api/v1/dashboard/summary', $headers)->assertOk()->assertJsonPath('data.open_lots', 1);
    $this->getJson("/api/v1/customers/{$ctx['customer']->id}/ledger", $headers)->assertOk();

    // 8. Create Sale (idempotent replay) & verify reusing same key on different endpoint returns 409 Conflict
    $sharedKey = 'step23-shared-key';
    $salePayload = [
        'date' => now()->toDateString(),
        'customer_id' => $ctx['customer']->id,
        'payment_mode' => 'credit',
        'lines' => [[
            'lot_id' => $lotId,
            'item_id' => $ctx['item']->id,
            'qty' => 2,
            'weight' => 20,
            'rate' => 50,
        ]],
    ];
    $this->postJson('/api/v1/sales', $salePayload, array_merge($headers, ['X-Idempotency-Key' => $sharedKey]))->assertCreated();
    $this->postJson('/api/v1/sales', $salePayload, array_merge($headers, ['X-Idempotency-Key' => $sharedKey]))->assertCreated();

    $this->postJson('/api/v1/receipts', [
        'date' => now()->toDateString(),
        'party_id' => $ctx['customer']->id,
        'amount' => 500,
        'mode' => 'cash',
    ], array_merge($headers, ['X-Idempotency-Key' => $sharedKey]))->assertStatus(409);

    $this->postJson('/api/v1/receipts', [
        'date' => now()->toDateString(),
        'party_id' => $ctx['customer']->id,
        'amount' => 500,
        'mode' => 'cash',
    ], array_merge($headers, ['X-Idempotency-Key' => 'step23-receipt-1']))->assertCreated();

    expect(Sale::where('company_id', $ctx['company']->id)->count())->toBe(1)
        ->and(Receipt::where('company_id', $ctx['company']->id)->count())->toBe(1);

    // 9. Patti show
    $patti = Patti::create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'financial_year_id' => $ctx['fy']->id,
        'patti_no' => 'PT-2301',
        'patti_date' => now()->toDateString(),
        'supplier_id' => $ctx['supplier']->id,
        'from_date' => now()->startOfMonth()->toDateString(),
        'to_date' => now()->toDateString(),
        'gross_amount' => 1000,
        'net_payable' => 950,
    ]);
    $this->getJson("/api/v1/pattis/{$patti->id}", $headers)->assertOk();

    // 10. Revoke device & verify token invalidation
    $this->deleteJson("/api/v1/devices/{$deviceId}", [], $headers)->assertOk();
    app('auth')->forgetGuards();
    $this->getJson('/api/v1/dashboard/summary', $headers)->assertUnauthorized();

    // 11. Login again and test logout
    $login2 = $this->postJson('/api/v1/auth/login', [
        'mobile' => '9800000001',
        'password' => 'password',
    ])->assertOk();
    $h2 = ['Authorization' => 'Bearer ' . $login2->json('token')];
    $this->postJson('/api/v1/auth/logout', [], $h2)->assertOk();
    app('auth')->forgetGuards();
    $this->getJson('/api/v1/dashboard/summary', $h2)->assertUnauthorized();
});

test('API enforces token abilities, expired tokens, cross-company IDOR, and date locks', function () {
    $ctx = setupStep23Context();

    // Gate Operator has challans:create but NOT sales:create or patti:read
    $gateUser = User::where('email', 'gate@mandierp.local')->firstOrFail();
    $gateUser->update(['mobile' => '9800000007']);

    $gateLogin = $this->postJson('/api/v1/auth/login', [
        'mobile' => '9800000007',
        'password' => 'password',
    ])->assertOk();
    $gateHeaders = ['Authorization' => 'Bearer ' . $gateLogin->json('token')];

    $this->postJson('/api/v1/sales', [
        'date' => now()->toDateString(),
        'lines' => [['item_id' => $ctx['item']->id, 'qty' => 1, 'weight' => 10, 'rate' => 10]],
    ], $gateHeaders)->assertForbidden();

    // Owner token tests: cross-company IDOR, expired token, date lock
    app('auth')->forgetGuards();
    $ownerLogin = $this->postJson('/api/v1/auth/login', [
        'mobile' => '9800000001',
        'password' => 'password',
    ])->assertOk();
    $ownerToken = $ownerLogin->json('token');
    $ownerHeaders = ['Authorization' => 'Bearer ' . $ownerToken];

    $otherCompany = Company::create(['name' => 'Other Co 23', 'code' => 'OC23', 'state' => 'Delhi', 'is_active' => true]);
    $otherParty = Party::withoutGlobalScope('company')->create([
        'company_id' => $otherCompany->id,
        'type' => PartyType::CUSTOMER->value,
        'code' => 'OC-P1',
        'name' => 'Other Co Party',
        'mobile' => '9877777777',
    ]);

    $this->getJson("/api/v1/customers/{$otherParty->id}/ledger", $ownerHeaders)->assertNotFound();
    $this->postJson('/api/v1/receipts', [
        'date' => now()->toDateString(),
        'party_id' => $otherParty->id,
        'amount' => 100,
    ], $ownerHeaders)->assertUnprocessable();

    // Date lock blocks receipt creation via API
    DateLock::create([
        'company_id' => $ctx['company']->id,
        'locked_till_date' => now()->toDateString(),
        'reason' => 'Closed',
    ]);
    $this->postJson('/api/v1/receipts', [
        'date' => now()->toDateString(),
        'party_id' => $ctx['customer']->id,
        'amount' => 100,
    ], $ownerHeaders)->assertStatus(422);

    // Expired Sanctum token rejected with 401
    $tokenId = explode('|', $ownerToken)[0];
    PersonalAccessToken::where('id', $tokenId)->update(['expires_at' => now()->subMinute()]);
    app('auth')->forgetGuards();
    $this->getJson('/api/v1/dashboard/summary', $ownerHeaders)->assertUnauthorized();
});
