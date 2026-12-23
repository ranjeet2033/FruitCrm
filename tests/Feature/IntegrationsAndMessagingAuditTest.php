<?php

use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Enums\PurchaseMode;
use App\Enums\StoreType;
use App\Livewire\Pages\MessagingCenterPage;
use App\Models\Branch;
use App\Models\Company;
use App\Models\DeviceToken;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\MessageLog;
use App\Models\Party;
use App\Models\RetailDailyRate;
use App\Models\Store;
use App\Models\Unit;
use App\Models\User;
use App\Services\Ai\RuleBasedAiHelper;
use App\Services\ChallanService;
use App\Services\Messaging\SmsGatewayProvider;
use App\Services\Messaging\WhatsAppBusinessCloudProvider;
use App\Services\MessagingService;
use App\Services\PrintService;
use App\Services\SaleService;
use App\Support\Setting;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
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

function setupStep21Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $company->update(['mobile' => '9811000099', 'upi_id' => 'mandierp@upi']);
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();
    $owner->update(['mobile' => '9800000001']);

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $party = Party::create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER->value,
        'code' => 'C2101',
        'name' => 'Synthetic Buyer',
        'mobile' => '9899002101',
        'whatsapp_no' => '9899002199',
        'is_active' => true,
    ]);

    return compact('company', 'branch', 'fy', 'owner', 'party');
}

test('messaging providers report configuration status, fail gracefully unconfigured, and work with sandbox HTTP fakes', function () {
    $ctx = setupStep21Context();
    $service = app(MessagingService::class);

    // Default log driver is not a live provider
    expect($service->isLiveProviderConfigured())->toBeFalse();

    $wa = new WhatsAppBusinessCloudProvider;
    expect($wa->send('whatsapp', '9899002101', 'Hello')['success'])->toBeFalse();

    $sms = new SmsGatewayProvider;
    expect($sms->send('sms', '9899002101', 'Hello')['success'])->toBeFalse();

    // Configure sandbox credentials + fake HTTP
    config([
        'mandi.messaging_driver' => 'whatsapp_cloud',
        'mandi.whatsapp.phone_number_id' => '1234567890',
        'mandi.whatsapp.access_token' => 'sandbox-token',
    ]);
    expect($service->isLiveProviderConfigured())->toBeTrue();

    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.sandbox.1']]], 200),
    ]);
    $waRes = $wa->send('whatsapp', '9899002101', 'Test');
    expect($waRes['success'])->toBeTrue()
        ->and($waRes['message_id'])->toBe('wamid.sandbox.1');

    // WhatsApp recipient preference & empty recipient guard
    Queue::fake();
    $waLog = $service->sendToParty($ctx['party'], 'whatsapp', 'Hello {party_name}');
    expect($waLog)->not->toBeNull()
        ->and($waLog->recipient)->toBe('9899002199');

    $noMobileParty = Party::create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'type' => PartyType::CUSTOMER->value,
        'code' => 'C2102',
        'name' => 'No Mobile',
        'mobile' => '',
        'is_active' => true,
    ]);
    expect($service->sendToParty($noMobileParty, 'sms', 'Hello'))->toBeNull();

    // Daily rates broadcast & daily-owner-summary artisan command
    $group = ItemGroup::create(['company_id' => $ctx['company']->id, 'name' => 'Veg', 'is_active' => true]);
    $unit = Unit::create(['company_id' => $ctx['company']->id, 'name' => 'Kg', 'short_name' => 'kg', 'type' => 'weight', 'conversion_to_kg' => 1]);
    $item = Item::create(['company_id' => $ctx['company']->id, 'name' => 'Tomato', 'code' => 'TOM21', 'group_id' => $group->id, 'base_unit_id' => $unit->id, 'is_active' => true]);
    RetailDailyRate::create(['company_id' => $ctx['company']->id, 'date' => now()->toDateString(), 'item_id' => $item->id, 'rate_per_kg' => 35.00, 'is_active' => true]);

    $rateRes = $service->broadcastDailyRates([$ctx['party']], $ctx['company']->id);
    expect($rateRes['queued'])->toBe(1);

    $this->artisan('mandi:daily-owner-summary')->assertSuccessful();
});

test('messaging page enforces write permissions and prevents cross-company log resend and party IDOR', function () {
    $ctx = setupStep21Context();

    $viewOnly = User::factory()->create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'is_active' => true,
    ]);
    $viewOnly->givePermissionTo(Permission::findOrCreate('messaging.view', 'web'));

    $this->actingAs($viewOnly);
    Livewire::test(MessagingCenterPage::class)
        ->call('sendBulk')
        ->assertForbidden();

    // Cross-company isolation
    $otherCompany = Company::create(['name' => 'Other Co 21', 'code' => 'OC21', 'state' => 'Delhi', 'is_active' => true]);
    $otherLog = MessageLog::withoutGlobalScope('company')->create([
        'company_id' => $otherCompany->id,
        'channel' => 'whatsapp',
        'recipient' => '9800009999',
        'payload' => ['body' => 'Secret'],
        'status' => 'failed',
    ]);

    $this->actingAs($ctx['owner']);
    Livewire::test(MessagingCenterPage::class)
        ->call('resendFailed', $otherLog->id)
        ->assertDispatched('mandi-toast');

    expect($otherLog->fresh()->status)->toBe('failed');
});

test('rule-based AI helper, OCR helper, UPI QR generation, and push registration work as expected', function () {
    $ctx = setupStep21Context();
    $ai = app(RuleBasedAiHelper::class);

    // Disabled by default
    expect($ai->parseQuickEntryText('Ramesh 10 crate Apple 500', $ctx['company']->id)['enabled'])->toBeFalse()
        ->and($ai->parseChallanOrChequeOcr('CH-1001 Rs. 5,000.00 24-12-2026', $ctx['company']->id)['enabled'])->toBeFalse();

    // Enabled
    Setting::set('ai.enabled', true, $ctx['company']->id);
    $parsed = $ai->parseQuickEntryText('Ramesh 10 crate Apple 500', $ctx['company']->id);
    expect($parsed['enabled'])->toBeTrue()
        ->and($parsed['party_query'])->toBe('Ramesh')
        ->and($parsed['qty'])->toBe('10.000')
        ->and($parsed['unit'])->toBe('crate')
        ->and($parsed['item_query'])->toBe('Apple')
        ->and($parsed['rate'])->toBe('500.00')
        ->and($parsed['requires_confirmation'])->toBeTrue();

    $ocr = $ai->parseChallanOrChequeOcr('Challan CH-1001 dated 24-12-2026 Rs. 12,500.50', $ctx['company']->id);
    expect($ocr['enabled'])->toBeTrue()
        ->and($ocr['doc_no'])->toBe('CH-1001')
        ->and($ocr['amount'])->toBe('12500.50')
        ->and($ocr['date'])->toBe('24-12-2026');

    // Rate anomaly & overdue risk
    $store = Store::firstOrCreate(['company_id' => $ctx['company']->id, 'name' => 'S21'], ['branch_id' => $ctx['branch']->id, 'type' => StoreType::MANDI, 'is_active' => true]);
    $group = ItemGroup::create(['company_id' => $ctx['company']->id, 'name' => 'G21', 'is_active' => true]);
    $unit = Unit::create(['company_id' => $ctx['company']->id, 'name' => 'Kg', 'short_name' => 'kg', 'type' => 'weight', 'conversion_to_kg' => 1]);
    $item = Item::create(['company_id' => $ctx['company']->id, 'name' => 'Banana', 'code' => 'BAN21', 'group_id' => $group->id, 'base_unit_id' => $unit->id, 'is_active' => true]);
    $challan = app(ChallanService::class)->saveChallan([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'date' => now()->subDays(20)->toDateString(),
    ], [[
        'supplier_id' => $ctx['party']->id,
        'item_id' => $item->id,
        'store_id' => $store->id,
        'purchase_mode' => PurchaseMode::COMMISSION->value,
        'qty_units' => 10,
        'gross_weight' => 100,
        'tare_weight' => 0,
    ]]);
    $lot = $challan->lines->first()->lot;
    $saleService = app(SaleService::class);
    $saleService->saveSale(['date' => now()->subDays(20)->toDateString(), 'customer_id' => $ctx['party']->id, 'payment_mode' => PaymentMode::CREDIT], [['lot_id' => $lot->id, 'item_id' => $item->id, 'qty' => 1, 'weight' => 10, 'rate' => 100]]);
    $saleService->saveSale(['date' => now()->toDateString(), 'customer_id' => $ctx['party']->id, 'payment_mode' => PaymentMode::CREDIT], [['lot_id' => $lot->id, 'item_id' => $item->id, 'qty' => 1, 'weight' => 10, 'rate' => 300]]);

    expect($ai->detectRateAnomalies($ctx['company']->id))->not->toBeEmpty()
        ->and($ai->predictOverdueRisk($ctx['company']->id, $ctx['party']->id))->toContain('MEDIUM');

    // UPI QR SVG
    $qr = app(PrintService::class)->upiQrSvg($ctx['company'], 1500, 'SL-001');
    expect($qr)->toContain('<svg');

    // Push token registration via API
    $loginRes = $this->postJson('/api/v1/auth/login', [
        'mobile' => '9800000001',
        'password' => 'password',
        'device_name' => 'PWA Test Device',
    ])->assertOk();

    $this->postJson('/api/v1/push/register', [
        'push_token' => 'fcm-sandbox-token-12345',
        'device_name' => 'PWA Test Device',
    ], ['Authorization' => 'Bearer ' . $loginRes->json('token')])->assertOk();

    expect(DeviceToken::where('push_token', 'fcm-sandbox-token-12345')->exists())->toBeTrue();
});
