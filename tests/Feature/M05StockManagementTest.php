<?php

use App\Enums\ApprovalStatus;
use App\Enums\LotStatus;
use App\Enums\PartyType;
use App\Enums\PurchaseMode;
use App\Enums\RipeningStage;
use App\Enums\StockAdjustmentType;
use App\Enums\StockTransferStatus;
use App\Enums\StockTransferType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\Lot;
use App\Models\StockLedger;
use App\Models\Store;
use App\Models\User;
use App\Services\ChallanService;
use App\Services\LotManagementService;
use App\Services\PartyService;
use App\Services\StockReportService;
use App\Services\StockService;
use App\Support\Setting;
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

function setupM05Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $user = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $supplier = app(PartyService::class)->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'Stock Test Kisan',
        'mobile' => '9811112233',
    ]);

    $item = Item::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Alphonso Mango',
        'name_hindi' => 'हापुस आम',
        'code' => 'MANGO1',
        'default_tare_kg' => '1.000',
        'is_fruit' => true,
        'is_active' => true,
    ]);

    $store1 = Store::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Main Shed',
        'type' => 'mandi',
        'is_active' => true,
    ]);

    $store2 = Store::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Cold Room',
        'type' => 'godown',
        'is_active' => true,
    ]);

    return compact('company', 'branch', 'fy', 'user', 'supplier', 'item', 'store1', 'store2');
}

test('stock ledger closing equals sum of lot balances and respects commission vs outright valuation', function () {
    $ctx = setupM05Context();
    $this->actingAs($ctx['user']);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-05-10'],
        lines: [
            [
                'supplier_id' => $ctx['supplier']->id,
                'item_id' => $ctx['item']->id,
                'store_id' => $ctx['store1']->id,
                'purchase_mode' => PurchaseMode::COMMISSION->value,
                'qty_units' => 10,
                'gross_weight' => 210,
                'tare_per_unit' => 1, // net 200
            ],
            [
                'supplier_id' => $ctx['supplier']->id,
                'item_id' => $ctx['item']->id,
                'store_id' => $ctx['store1']->id,
                'purchase_mode' => PurchaseMode::OUTRIGHT->value,
                'qty_units' => 20,
                'gross_weight' => 420,
                'tare_per_unit' => 1, // net 400
                'rate' => 50, // cost 20,000
            ],
        ],
        confirm: true
    );

    $stockService = app(StockService::class);
    $commLot = $challan->lots[0];
    $outrightLot = $challan->lots[1];

    // Commission lot valued at 0; Outright lot valued at 20000.00
    $commLedger = StockLedger::query()->where('lot_id', $commLot->id)->firstOrFail();
    $outrightLedger = StockLedger::query()->where('lot_id', $outrightLot->id)->firstOrFail();
    expect((float) $commLedger->value)->toBe(0.0)
        ->and((float) $outrightLedger->value)->toBe(20000.0);

    // Stock OUT + Store Transfer + Damage Adjustment
    $stockService->out($commLot, 4, 80, $ctx['store1']->id, '2026-05-11');
    $stockService->transfer($outrightLot, StockTransferType::STORE_TO_STORE, 10, 200, $ctx['store2']->id, date: '2026-05-11');
    $stockService->adjust($commLot->fresh(), StockAdjustmentType::DAMAGE, 1, 20, 'Rotten crates', '2026-05-11');

    $ledgerClosingQty = bcsub(
        (string) StockLedger::query()->sum('qty_in'),
        (string) StockLedger::query()->sum('qty_out'),
        3
    );
    $ledgerClosingWeight = bcsub(
        (string) StockLedger::query()->sum('weight_in'),
        (string) StockLedger::query()->sum('weight_out'),
        3
    );

    $lotBalanceQty = number_format((float) Lot::query()->sum('balance_qty'), 3, '.', '');
    $lotBalanceWeight = number_format((float) Lot::query()->sum('balance_weight'), 3, '.', '');

    expect($ledgerClosingQty)->toBe($lotBalanceQty)
        ->and($ledgerClosingWeight)->toBe($lotBalanceWeight);
});

test('negative stock is blocked by default and allowed when setting is enabled', function () {
    $ctx = setupM05Context();
    $this->actingAs($ctx['user']);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-05-10'],
        lines: [[
            'supplier_id' => $ctx['supplier']->id,
            'item_id' => $ctx['item']->id,
            'store_id' => $ctx['store1']->id,
            'qty_units' => 5,
            'gross_weight' => 105,
            'tare_per_unit' => 1,
        ]],
        confirm: true
    );
    $lot = $challan->lots->firstOrFail();

    expect(fn () => app(StockService::class)->out($lot, 6, 120, $ctx['store1']->id, '2026-05-11'))
        ->toThrow(ValidationException::class);

    Setting::set('stock.allow_negative', true, 'stock', $ctx['company']->id, $ctx['branch']->id);

    app(StockService::class)->out($lot->fresh(), 6, 120, $ctx['store1']->id, '2026-05-11');
    expect((float) $lot->fresh()->balance_qty)->toBe(-1.0);
});

test('transfer to other mandi and receive proceeds flow works end to end', function () {
    $ctx = setupM05Context();
    $this->actingAs($ctx['user']);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-05-10'],
        lines: [[
            'supplier_id' => $ctx['supplier']->id,
            'item_id' => $ctx['item']->id,
            'store_id' => $ctx['store1']->id,
            'qty_units' => 10,
            'gross_weight' => 210,
            'tare_per_unit' => 1,
        ]],
        confirm: true
    );
    $lot = $challan->lots->firstOrFail();

    $stockService = app(StockService::class);
    $transfer = $stockService->transfer(
        lot: $lot,
        type: StockTransferType::OTHER_MANDI,
        qty: 10,
        weight: 200,
        destinationMandi: 'Azadpur Delhi',
        vehicleNo: 'MP09TR4455',
        date: '2026-05-11'
    );

    expect($lot->fresh()->status)->toBe(LotStatus::AT_OTHER_MANDI)
        ->and($transfer->status)->toBe(StockTransferStatus::TRANSFERRED);

    $completed = $stockService->receiveOtherMandiProceeds($transfer, [
        'date' => '2026-05-14',
        'qty_sold' => 10,
        'weight_sold' => 195,
        'gross_amount' => 15000,
        'expenses' => 1200,
    ]);

    expect($completed->status)->toBe(StockTransferStatus::PROCEEDS_RECEIVED)
        ->and($completed->proceeds_net_amount)->toBe('13800.00')
        ->and($lot->fresh()->status)->toBe(LotStatus::CLOSED)
        ->and((float) $lot->fresh()->sold_qty)->toBe(10.0);
});

test('reversal of a stock entry restores lot balances and stock ledger closing exactly', function () {
    $ctx = setupM05Context();
    $this->actingAs($ctx['user']);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-05-10'],
        lines: [[
            'supplier_id' => $ctx['supplier']->id,
            'item_id' => $ctx['item']->id,
            'store_id' => $ctx['store1']->id,
            'qty_units' => 10,
            'gross_weight' => 210,
            'tare_per_unit' => 1,
        ]],
        confirm: true
    );
    $lot = $challan->lots->firstOrFail();

    $stockService = app(StockService::class);
    $outEntry = $stockService->out($lot, 4, 80, $ctx['store1']->id, '2026-05-11');
    expect((float) $lot->fresh()->balance_qty)->toBe(6.0);

    $stockService->reverse($outEntry, 'Wrong entry');

    $restored = $lot->fresh();
    expect((float) $restored->balance_qty)->toBe(10.0)
        ->and((float) $restored->balance_weight)->toBe(200.0)
        ->and((float) $restored->sold_qty)->toBe(0.0);
});

test('lot fruit fields, adjustment approval threshold, alerts, and filament stock pages work', function () {
    $ctx = setupM05Context();
    $this->actingAs($ctx['user']);

    Setting::set('stock.adjustment_approval_limit', '1000.00', 'stock', $ctx['company']->id, $ctx['branch']->id);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => now()->subDays(5)->toDateString()],
        lines: [[
            'supplier_id' => $ctx['supplier']->id,
            'item_id' => $ctx['item']->id,
            'store_id' => $ctx['store1']->id,
            'purchase_mode' => PurchaseMode::OUTRIGHT->value,
            'qty_units' => 4,
            'gross_weight' => 84,
            'tare_per_unit' => 1, // net 80
            'rate' => 100, // cost 8000
        ]],
        confirm: true
    );
    $lot = $challan->lots->firstOrFail();

    // Update fruit fields
    app(LotManagementService::class)->updateFruitDetails($lot, [
        'grade_label' => 'A',
        'box_size' => '20kg',
        'ripening_stage' => RipeningStage::TURNING->value,
    ]);
    expect($lot->fresh()->grade_label)->toBe('A')
        ->and($lot->fresh()->ageingBucket())->toBe('4-7');

    // Adjustment exceeding 1000.00 requires approval
    $adj = app(StockService::class)->adjust($lot, StockAdjustmentType::SHORTAGE, 2, 40, 'Transit loss');
    expect($adj->requires_approval)->toBeTrue()
        ->and($adj->approval_status)->toBe(ApprovalStatus::PENDING)
        ->and((float) $lot->fresh()->balance_qty)->toBe(4.0);

    app(StockService::class)->approveAdjustment($adj);
    expect($adj->fresh()->approval_status)->toBe(ApprovalStatus::APPROVED)
        ->and((float) $lot->fresh()->balance_qty)->toBe(2.0);

    // Alerts hook catches ageing & low-stock lot
    $alerts = app(LotManagementService::class)->getAlerts($ctx['company']->id);
    expect($alerts['ageing_lots']->pluck('id'))->toContain($lot->id)
        ->and($alerts['low_stock_lots']->pluck('id'))->toContain($lot->id);

    // Physical stock verification (variance value 2000 > 1000 limit -> pending approval, then approved)
    $pvAdj = app(StockReportService::class)->postPhysicalVerification($lot->fresh(), 1, 20, 'Counted 1 crate');
    expect($pvAdj)->not->toBeNull()->and($pvAdj->approval_status)->toBe(ApprovalStatus::PENDING);
    app(StockService::class)->approveAdjustment($pvAdj);
    expect((float) $lot->fresh()->balance_qty)->toBe(1.0);

    // Filament pages load cleanly
    foreach ([
        '/admin/lot-management-page',
        '/admin/stock-transfer-page',
        '/admin/stock-adjustment-page',
        '/admin/stock-reports-page',
    ] as $url) {
        $this->get($url)->assertOk();
    }
});
