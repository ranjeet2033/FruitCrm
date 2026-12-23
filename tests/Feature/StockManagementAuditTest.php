<?php

use App\Enums\LotStatus;
use App\Enums\PartyType;
use App\Enums\PurchaseMode;
use App\Enums\StockAdjustmentType;
use App\Enums\StockTransferType;
use App\Livewire\Pages\LotManagementPage;
use App\Livewire\Pages\StockAdjustmentPage;
use App\Livewire\Pages\StockReportsPage;
use App\Livewire\Pages\StockTransferPage;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Party;
use App\Models\StockLedger;
use App\Models\Store;
use App\Models\User;
use App\Services\ChallanService;
use App\Services\PartyService;
use App\Services\SaleService;
use App\Services\StockReportService;
use App\Services\StockService;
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

function setupStockAuditContext(): array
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
        'name' => 'Stock Audit Kisan',
        'mobile' => '9833333301',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Stock Audit Buyer',
        'mobile' => '9833333302',
    ]);

    $item = Item::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Audit Mango',
        'code' => 'AUD_MNG',
        'default_tare_kg' => '1.000',
        'is_active' => true,
    ]);

    $mandiStore = Store::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Main Mandi Floor',
        'type' => 'mandi',
        'is_active' => true,
    ]);

    $coldStore = Store::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Cold Storage Unit 1',
        'type' => 'godown',
        'is_active' => true,
    ]);

    return compact('company', 'branch', 'fy', 'user', 'supplier', 'customer', 'item', 'mandiStore', 'coldStore');
}

test('FIFO allocation, partial/complete lot sales, and sale cancellation reversal reconcile stock ledger', function () {
    $ctx = setupStockAuditContext();
    $this->actingAs($ctx['user']);

    $challanService = app(ChallanService::class);
    $saleService = app(SaleService::class);

    // Older lot (2026-06-01) and newer lot (2026-06-03)
    $c1 = $challanService->saveChallan(
        header: ['date' => '2026-06-01'],
        lines: [[
            'supplier_id' => $ctx['supplier']->id,
            'item_id' => $ctx['item']->id,
            'store_id' => $ctx['mandiStore']->id,
            'purchase_mode' => PurchaseMode::OUTRIGHT->value,
            'qty_units' => 10,
            'gross_weight' => 110,
            'tare_per_unit' => 1.0,
            'rate' => 40,
        ]]
    );
    $lot1 = $c1->lots->firstOrFail();

    $c2 = $challanService->saveChallan(
        header: ['date' => '2026-06-03'],
        lines: [[
            'supplier_id' => $ctx['supplier']->id,
            'item_id' => $ctx['item']->id,
            'store_id' => $ctx['mandiStore']->id,
            'purchase_mode' => PurchaseMode::COMMISSION->value,
            'qty_units' => 5,
            'gross_weight' => 55,
            'tare_per_unit' => 1.0,
        ]]
    );
    $lot2 = $c2->lots->firstOrFail();

    // FIFO selects oldest lot ($lot1)
    expect($saleService->oldestOpenLotForItem($ctx['item']->id)?->id)->toBe($lot1->id);

    // Partial sale on lot1 (4 qty, 40.000 kg)
    $sale1 = $saleService->saveSale(
        header: ['date' => '2026-06-04', 'customer_id' => $ctx['customer']->id],
        lines: [[
            'lot_id' => $lot1->id,
            'item_id' => $ctx['item']->id,
            'qty' => 4,
            'weight' => 40,
            'rate' => 60,
        ]]
    );

    $lot1->refresh();
    expect((float) $lot1->balance_qty)->toBe(6.0)
        ->and((float) $lot1->balance_weight)->toBe(60.0)
        ->and($lot1->status)->toBe(LotStatus::OPEN);

    // Complete remaining lot1 (6 qty, 60.000 kg) -> lot1 closes, FIFO now picks lot2
    $sale2 = $saleService->saveSale(
        header: ['date' => '2026-06-04', 'customer_id' => $ctx['customer']->id],
        lines: [[
            'lot_id' => $lot1->id,
            'item_id' => $ctx['item']->id,
            'qty' => 6,
            'weight' => 60,
            'rate' => 60,
        ]]
    );

    $lot1->refresh();
    expect((float) $lot1->balance_qty)->toBe(0.0)
        ->and($lot1->status)->toBe(LotStatus::CLOSED)
        ->and($saleService->oldestOpenLotForItem($ctx['item']->id)?->id)->toBe($lot2->id);

    // Cancel sale2 -> lot1 reopens with 6 qty / 60 kg
    $saleService->cancelSale($sale2, 'Audit cancellation');
    $lot1->refresh();
    expect((float) $lot1->balance_qty)->toBe(6.0)
        ->and((float) $lot1->balance_weight)->toBe(60.0)
        ->and($lot1->status)->toBe(LotStatus::OPEN);

    // Reconcile StockLedger net sum == sum of Lot balances
    $ledgerNetQty = StockLedger::query()->where('item_id', $ctx['item']->id)->selectRaw('SUM(qty_in - qty_out) as net_q, SUM(weight_in - weight_out) as net_w')->first();
    expect((float) $ledgerNetQty->net_q)->toBe(11.0)
        ->and((float) $ledgerNetQty->net_w)->toBe(110.0);
});

test('cold storage transfer, same-store/cross-company blocks, negative/zero blocks, and oversell guard work', function () {
    $ctx = setupStockAuditContext();
    $this->actingAs($ctx['user']);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-06-05'],
        lines: [[
            'supplier_id' => $ctx['supplier']->id,
            'item_id' => $ctx['item']->id,
            'store_id' => $ctx['mandiStore']->id,
            'qty_units' => 10,
            'gross_weight' => 110,
            'tare_per_unit' => 1.0,
        ]]
    );
    $lot = $challan->lots->firstOrFail();

    $stockService = app(StockService::class);

    // Negative & zero blocked
    expect(fn () => $stockService->out($lot, -2, 10))->toThrow(ValidationException::class);
    expect(fn () => $stockService->out($lot, 0, 0))->toThrow(ValidationException::class);
    expect(fn () => $stockService->adjust($lot, StockAdjustmentType::DAMAGE, -1, 0, 'bad'))->toThrow(ValidationException::class);

    // Same-store transfer blocked
    expect(fn () => $stockService->transfer(
        lot: $lot,
        type: StockTransferType::STORE_TO_STORE,
        qty: 10,
        weight: 100,
        toStoreId: $ctx['mandiStore']->id,
        date: '2026-06-05'
    ))->toThrow(ValidationException::class);

    // Cross-company store transfer blocked
    $otherCompany = Company::create(['name' => 'Other Co', 'code' => 'OTH', 'is_active' => true]);
    $otherStore = Store::withoutGlobalScope('company')->create([
        'company_id' => $otherCompany->id,
        'name' => 'Other Store',
        'type' => 'godown',
        'is_active' => true,
    ]);
    expect(fn () => $stockService->transfer(
        lot: $lot,
        type: StockTransferType::STORE_TO_STORE,
        qty: 10,
        weight: 100,
        toStoreId: $otherStore->id,
        date: '2026-06-05'
    ))->toThrow(ValidationException::class);

    // Valid transfer to Cold Storage
    $transfer = $stockService->transfer(
        lot: $lot,
        type: StockTransferType::STORE_TO_STORE,
        qty: 10,
        weight: 100,
        toStoreId: $ctx['coldStore']->id,
        date: '2026-06-05'
    );
    $lot->refresh();
    expect($lot->store_id)->toBe($ctx['coldStore']->id)
        ->and($transfer->to_store_id)->toBe($ctx['coldStore']->id);

    // Concurrent-style depletion: first out 7 qty succeeds, second out 5 qty (oversell) fails
    $stockService->out($lot, 7, 70, date: '2026-06-05');
    expect(fn () => $stockService->out($lot, 5, 50, date: '2026-06-05'))
        ->toThrow(ValidationException::class);
});

test('supplier-wise, item-wise, lot-wise stock reports and Livewire RBAC work', function () {
    $ctx = setupStockAuditContext();
    $this->actingAs($ctx['user']);

    app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-06-06'],
        lines: [[
            'supplier_id' => $ctx['supplier']->id,
            'item_id' => $ctx['item']->id,
            'store_id' => $ctx['mandiStore']->id,
            'qty_units' => 8,
            'gross_weight' => 88,
            'tare_per_unit' => 1.0,
        ]]
    );

    $reportSvc = app(StockReportService::class);
    $supStock = $reportSvc->supplierWiseStock()->firstWhere('supplier_id', $ctx['supplier']->id);
    $itemStock = $reportSvc->itemWiseStock()->firstWhere('item_id', $ctx['item']->id);
    $lotStock = $reportSvc->lotWiseStock(null, $ctx['item']->id);

    expect($supStock)->not->toBeNull()
        ->and((float) $supStock->total_qty)->toBe(8.0)
        ->and((float) $supStock->total_weight)->toBe(80.0)
        ->and((float) $itemStock->total_qty)->toBe(8.0)
        ->and($lotStock)->toHaveCount(1);

    Livewire::test(StockReportsPage::class)
        ->set('activeTab', 'supplier_wise')
        ->assertSee('Stock Audit Kisan')
        ->call('exportCsv')
        ->assertFileDownloaded();

    // Unauthorized user (Gate Operator has inward.view/stock.view? Check Sale Operator cannot adjust/transfer)
    $saleOp = User::where('email', 'sale@mandierp.local')->first();
    if ($saleOp && ! $saleOp->can('stock.manage')) {
        $this->actingAs($saleOp);
        $lot = $lotStock->first();

        Livewire::test(StockTransferPage::class)
            ->set('lotId', $lot->id)
            ->set('toStoreId', $ctx['coldStore']->id)
            ->set('qty', '1')
            ->set('weight', '10')
            ->call('submitTransfer')
            ->assertForbidden();

        Livewire::test(StockAdjustmentPage::class)
            ->set('lotId', $lot->id)
            ->set('qty', '1')
            ->set('weight', '10')
            ->set('reason', 'test')
            ->call('submitAdjustment')
            ->assertForbidden();
    }
});
