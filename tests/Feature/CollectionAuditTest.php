<?php

use App\Enums\PartyType;
use App\Enums\ReceiptMode;
use App\Enums\VoucherStatus;
use App\Livewire\Collection\CollectionAgentMobilePage;
use App\Livewire\Collection\FastReceiptPage;
use App\Livewire\Pages\UgrahiDashboardPage;
use App\Models\Account;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\MandiRoute;
use App\Models\Receipt;
use App\Models\ReceiptAllocation;
use App\Models\Store;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AccountService;
use App\Services\ChallanService;
use App\Services\CollectionService;
use App\Services\PartyService;
use App\Services\SaleService;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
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

function setupCollectionAuditContext(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $route = MandiRoute::create(['company_id' => $company->id, 'branch_id' => $branch->id, 'name' => 'Audit Route 1', 'is_active' => true]);
    $area = Area::create(['company_id' => $company->id, 'branch_id' => $branch->id, 'route_id' => $route->id, 'name' => 'Audit Area 1', 'is_active' => true]);

    $partyService = app(PartyService::class);
    $supplier = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'Col Audit Kisan',
        'mobile' => '9899999901',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Col Audit Buyer',
        'mobile' => '9899999902',
        'area_id' => $area->id,
    ]);

    $item = Item::create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Col Banana',
        'code' => 'COL_BAN',
        'default_tare_kg' => '1.000',
        'is_active' => true,
    ]);
    $store = Store::create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Col Shed',
        'type' => 'mandi',
        'is_active' => true,
    ]);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-06-01'],
        lines: [[
            'supplier_id' => $supplier->id,
            'item_id' => $item->id,
            'store_id' => $store->id,
            'qty_units' => 20,
            'gross_weight' => 220,
            'tare_per_unit' => 1.0,
        ]]
    );
    $lot = $challan->lots->firstOrFail();

    $sale1 = app(SaleService::class)->saveSale(
        header: ['date' => '2026-06-02', 'customer_id' => $customer->id, 'payment_mode' => 'credit'],
        lines: [['lot_id' => $lot->id, 'item_id' => $item->id, 'qty' => 5, 'weight' => 50, 'rate' => 40]] // 2000.00
    );
    $sale2 = app(SaleService::class)->saveSale(
        header: ['date' => '2026-06-04', 'customer_id' => $customer->id, 'payment_mode' => 'credit'],
        lines: [['lot_id' => $lot->id, 'item_id' => $item->id, 'qty' => 5, 'weight' => 50, 'rate' => 60]] // 3000.00
    );

    return compact('company', 'branch', 'fy', 'owner', 'route', 'area', 'supplier', 'customer', 'item', 'store', 'lot', 'sale1', 'sale2');
}

test('manual allocation, advance on-account, receipt cancellation, duplicate and over-allocation guards work', function () {
    $ctx = setupCollectionAuditContext();
    $this->actingAs($ctx['owner']);

    $colService = app(CollectionService::class);

    // Over-allocation (allocating 2500 on a 2000 receipt) is blocked
    expect(fn () => $colService->createReceipt([
        'date' => '2026-06-05',
        'party_id' => $ctx['customer']->id,
        'mode' => ReceiptMode::UPI->value,
        'amount' => '2000.00',
    ], [
        ['sale_id' => $ctx['sale1']->id, 'amount' => '2000.00'],
        ['sale_id' => $ctx['sale2']->id, 'amount' => '500.00'],
    ]))->toThrow(ValidationException::class);

    // Bill over-allocation (allocating 2500 on a 2000 bill) is blocked
    expect(fn () => $colService->createReceipt([
        'date' => '2026-06-05',
        'party_id' => $ctx['customer']->id,
        'mode' => ReceiptMode::BANK->value,
        'amount' => '3000.00',
    ], [
        ['sale_id' => $ctx['sale1']->id, 'amount' => '2500.00'],
    ]))->toThrow(ValidationException::class);

    // Manual allocation of 1500 to sale2 + 1000 On-Account advance = 2500 Cheque receipt
    $receipt = $colService->createReceipt([
        'date' => '2026-06-05',
        'receipt_no' => 'REC-AUDIT-01',
        'party_id' => $ctx['customer']->id,
        'mode' => ReceiptMode::CHEQUE->value,
        'amount' => '2500.00',
        'ref_no' => 'CHQ-123456',
    ], [
        ['sale_id' => $ctx['sale2']->id, 'amount' => '1500.00'],
    ]);

    expect($receipt->allocations)->toHaveCount(2)
        ->and($ctx['sale2']->fresh()->paid_amount)->toBe('1500.00')
        ->and($ctx['sale1']->fresh()->paid_amount)->toBe('0.00');

    // On-account allocation created for remaining 1000.00
    $onAcc = ReceiptAllocation::where('receipt_id', $receipt->id)->whereNull('sale_id')->firstOrFail();
    expect($onAcc->amount)->toBe('1000.00');

    // Duplicate receipt_no blocked
    expect(fn () => $colService->createReceipt([
        'date' => '2026-06-05',
        'receipt_no' => 'REC-AUDIT-01',
        'party_id' => $ctx['customer']->id,
        'mode' => ReceiptMode::CASH->value,
        'amount' => '100.00',
    ]))->toThrow(ValidationException::class);

    // Customer debtor balance: 2000 + 3000 - 2500 = 2500.00 Dr
    $debtor = Account::where('party_id', $ctx['customer']->id)->whereHas('group', fn ($q) => $q->where('name', 'Sundry Debtors'))->firstOrFail();
    expect(app(AccountService::class)->getAccountBalance($debtor)['closing_amount'])->toBe('2500.00');

    // Cancel receipt -> sale2 paid_amount returns to 0.00, voucher cancelled, debtor returns to 5000.00
    $colService->cancelReceipt($receipt, 'Cheque bounced');
    expect($ctx['sale2']->fresh()->paid_amount)->toBe('0.00')
        ->and(Voucher::find($receipt->voucher_id)->status)->toBe(VoucherStatus::CANCELLED)
        ->and(app(AccountService::class)->getAccountBalance($debtor)['closing_amount'])->toBe('5000.00');
});

test('GPS-tagged mobile collection, follow-ups, receipt printing, and RBAC work', function () {
    $ctx = setupCollectionAuditContext();
    $this->actingAs($ctx['owner']);

    DB::table('area_user')->insert([
        'company_id' => $ctx['company']->id,
        'area_id' => $ctx['area']->id,
        'user_id' => $ctx['owner']->id,
    ]);

    Livewire::test(CollectionAgentMobilePage::class)
        ->call('openCollect', $ctx['customer']->id)
        ->set('collectAmount', '1000.00')
        ->set('collectMode', 'upi')
        ->set('collectRef', 'UPI-7788')
        ->set('gpsLat', '22.7196')
        ->set('gpsLng', '75.8577')
        ->call('submitCollect')
        ->assertHasNoErrors();

    $receipt = Receipt::latest('id')->firstOrFail();
    expect((string) $receipt->gps_lat)->toBe('22.7196')
        ->and((string) $receipt->gps_lng)->toBe('75.8577');

    // Receipt voucher print route works
    $this->get(route('billing.voucher', ['voucher' => $receipt->voucher_id, 'format' => 'a5']))
        ->assertOk();

    // Follow-up creation on UgrahiDashboardPage
    Livewire::test(UgrahiDashboardPage::class)
        ->set('followupPartyId', $ctx['customer']->id)
        ->set('followupNote', 'Promised next week')
        ->set('followupPromisedAmount', '1500.00')
        ->call('addFollowup')
        ->assertHasNoErrors();

    // Gate Operator blocked 403 on all collection routes
    $gateOp = User::where('email', 'gate@mandierp.local')->first();
    if ($gateOp) {
        $this->actingAs($gateOp);
        $this->get(route('collection.receipt'))->assertForbidden();
        $this->get(route('collection.dashboard'))->assertForbidden();
        $this->get(route('collection.agent'))->assertForbidden();
    }
});
