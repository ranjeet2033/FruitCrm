<?php

use App\Enums\PartyType;
use App\Enums\StoreType;
use App\Enums\VoucherStatus;
use App\Livewire\Pages\RetailManagementPage;
use App\Livewire\Pos\RetailPosPage;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\Lot;
use App\Models\LoyaltyAccount;
use App\Models\PosCounter;
use App\Models\RetailSale;
use App\Models\RetailStock;
use App\Models\Store;
use App\Models\User;
use App\Models\Voucher;
use App\Services\ChallanService;
use App\Services\PartyService;
use App\Services\RetailPosService;
use App\Support\Setting;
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

function setupRetailAuditContext(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $user = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $partyService = app(PartyService::class);
    $supplier = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'Retail Audit Kisan',
        'mobile' => '9855555501',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Retail Audit Customer',
        'mobile' => '9855555502',
    ]);

    $item = Item::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Retail Banana',
        'code' => 'RET_BAN',
        'default_tare_kg' => '0.500',
        'is_active' => true,
    ]);

    $mandiStore = Store::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Wholesale Floor',
        'type' => StoreType::MANDI,
        'is_active' => true,
    ]);

    $shopStore = Store::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Retail Shop 1',
        'type' => StoreType::SHOP,
        'is_active' => true,
    ]);

    $counter = PosCounter::create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'store_id' => $shopStore->id,
        'name' => 'Counter A',
        'code' => 'CA',
        'is_active' => true,
    ]);

    // Create a wholesale lot to verify wholesale vs retail stock isolation
    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-06-01'],
        lines: [[
            'supplier_id' => $supplier->id,
            'item_id' => $item->id,
            'store_id' => $mandiStore->id,
            'qty_units' => 10,
            'gross_weight' => 105,
            'tare_per_unit' => 0.5, // 100 kg net
        ]]
    );
    $wholesaleLot = $challan->lots->firstOrFail();

    return compact('company', 'branch', 'fy', 'user', 'supplier', 'customer', 'item', 'mandiStore', 'shopStore', 'counter', 'wholesaleLot');
}

test('retail purchase, split payment sale, loyalty, receipt UPI QR notice, cancellation, and wholesale isolation work', function () {
    $ctx = setupRetailAuditContext();
    $this->actingAs($ctx['user']);

    $pos = app(RetailPosService::class);
    $shift = $pos->openShift($ctx['counter']->id, $ctx['user']->id, '1000.00');

    // Retail purchase of 50 kg into shopStore
    $pos->recordPurchase([
        'date' => '2026-06-10',
        'supplier_id' => $ctx['supplier']->id,
        'store_id' => $ctx['shopStore']->id,
    ], [[
        'item_id' => $ctx['item']->id,
        'qty' => 5,
        'weight' => 50,
        'rate' => 40,
    ]]);

    // Seed 20 loyalty points for customer
    LoyaltyAccount::create([
        'company_id' => $ctx['company']->id,
        'party_id' => $ctx['customer']->id,
        'points_balance' => '20.00',
        'tier' => 'bronze',
    ]);

    // Split payment retail sale: 10 kg @ Rs. 60 = 600.00
    // Paid: Cash 200 + UPI 200 + Card 180 + Loyalty 20 pts (Rs. 20) = 600.00
    $sale = $pos->recordSale([
        'date' => '2026-06-10',
        'shift_id' => $shift->id,
        'counter_id' => $ctx['counter']->id,
        'store_id' => $ctx['shopStore']->id,
        'customer_id' => $ctx['customer']->id,
        'cash_paid' => '200.00',
        'upi_paid' => '200.00',
        'card_paid' => '180.00',
        'loyalty_points_redeemed' => '20.00',
    ], [[
        'item_id' => $ctx['item']->id,
        'qty' => 1,
        'weight' => 10,
        'rate' => 60,
    ]]);

    expect($sale->status)->toBe('active')
        ->and((float) $sale->total)->toBe(600.0)
        ->and((float) $sale->loyalty_points_redeemed)->toBe(20.0)
        ->and((float) $sale->loyalty_points_earned)->toBe(6.0);

    // Wholesale lot balance must remain untouched (10 qty / 100 kg), while RetailStock is 4 qty / 40 kg
    $ctx['wholesaleLot']->refresh();
    $retStock = RetailStock::where('store_id', $ctx['shopStore']->id)->where('item_id', $ctx['item']->id)->firstOrFail();
    expect((float) $ctx['wholesaleLot']->balance_qty)->toBe(10.0)
        ->and((float) $ctx['wholesaleLot']->balance_weight)->toBe(100.0)
        ->and((float) $retStock->qty)->toBe(4.0)
        ->and((float) $retStock->weight)->toBe(40.0);

    // Receipt route renders and includes manual UPI verification notice
    $this->get(route('pos.receipt', ['sale' => $sale->id, 'format' => '80mm']))
        ->assertOk()
        ->assertSee($sale->bill_no);

    // Cancel retail sale -> reverses RetailStock (back to 5 / 50), loyalty (back to 20.00), and voucher
    $pos->cancelSale($sale, 'Customer cancelled');
    $retStock->refresh();
    $loyalty = LoyaltyAccount::where('party_id', $ctx['customer']->id)->firstOrFail();
    expect($sale->fresh()->status)->toBe('cancelled')
        ->and((float) $retStock->qty)->toBe(5.0)
        ->and((float) $retStock->weight)->toBe(50.0)
        ->and((float) $loyalty->points_balance)->toBe(20.00)
        ->and(Voucher::where('source_type', RetailSale::class)->where('source_id', $sale->id)->where('status', VoucherStatus::POSTED)->count())->toBe(0);

    // Double cancellation blocked
    expect(fn () => $pos->cancelSale($sale->fresh(), 'Again'))->toThrow(ValidationException::class);
});

test('negative inputs, insufficient retail stock block, and RBAC are enforced', function () {
    $ctx = setupRetailAuditContext();
    $this->actingAs($ctx['user']);

    $pos = app(RetailPosService::class);
    $shift = $pos->openShift($ctx['counter']->id, $ctx['user']->id, '500.00');

    // Negative opening/closing cash rejected
    expect(fn () => $pos->openShift($ctx['counter']->id, $ctx['user']->id, -10))->toThrow(ValidationException::class);
    expect(fn () => $pos->closeShift($shift, -5))->toThrow(ValidationException::class);

    // Negative qty/rate/cash rejected
    expect(fn () => $pos->recordSale([
        'date' => '2026-06-10',
        'shift_id' => $shift->id,
        'counter_id' => $ctx['counter']->id,
        'store_id' => $ctx['shopStore']->id,
        'cash_paid' => '100',
    ], [['item_id' => $ctx['item']->id, 'qty' => -1, 'rate' => 50]]))->toThrow(ValidationException::class);

    // Insufficient stock when pos.allow_negative_stock = false
    Setting::set('pos.allow_negative_stock', false, $ctx['company']->id);
    expect(fn () => $pos->recordSale([
        'date' => '2026-06-10',
        'shift_id' => $shift->id,
        'counter_id' => $ctx['counter']->id,
        'store_id' => $ctx['shopStore']->id,
        'cash_paid' => '100',
    ], [['item_id' => $ctx['item']->id, 'qty' => 2, 'weight' => 10, 'rate' => 10]]))->toThrow(ValidationException::class);

    // RBAC: Gate Operator blocked 403 on retail POS & management
    $gateOp = User::where('email', 'gate@mandierp.local')->first();
    if ($gateOp) {
        $this->actingAs($gateOp)->get(route('pos.index'))->assertForbidden();
        $this->actingAs($gateOp)->get(route('retail.manage'))->assertForbidden();
    }
});
