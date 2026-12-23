<?php

use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Enums\PurchaseMode;
use App\Enums\SaleStatus;
use App\Enums\VoucherStatus;
use App\Livewire\Sales\QuickSaleEntry;
use App\Livewire\Sales\SaleRegister;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CrateStock;
use App\Models\CrateTransaction;
use App\Models\CrateType;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Sale;
use App\Models\SaleLine;
use App\Models\Store;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AccountService;
use App\Services\ChallanService;
use App\Services\CrateService;
use App\Services\PartyService;
use App\Services\SaleService;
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

function setupWholesaleAuditContext(): array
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
        'name' => 'WS Audit Kisan',
        'mobile' => '9844444401',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'WS Audit Buyer',
        'mobile' => '9844444402',
        'credit_limit' => '50000.00',
    ]);

    $item = Item::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'WS Grapes',
        'code' => 'WS_GRP',
        'default_pack_kg' => '10.000',
        'default_tare_kg' => '0.500',
        'is_active' => true,
    ]);

    $store = Store::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'WS Main Shed',
        'type' => 'mandi',
        'is_active' => true,
    ]);

    $crateType = CrateType::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'WS Own Crate',
        'size' => '20kg',
        'value_amount' => '200.00',
        'is_own' => true,
        'is_active' => true,
    ]);

    // Seed initial own crate stock so godown has 50 crates
    app(CrateService::class)->recordTransaction([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'date' => '2026-06-01',
        'crate_type_id' => $crateType->id,
        'transaction_type' => \App\Enums\CrateTransactionType::OWN_PURCHASE,
        'received' => 50,
    ]);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-06-01'],
        lines: [[
            'supplier_id' => $supplier->id,
            'item_id' => $item->id,
            'store_id' => $store->id,
            'purchase_mode' => PurchaseMode::COMMISSION->value,
            'qty_units' => 20,
            'gross_weight' => 210,
            'tare_per_unit' => 0.5, // 200 kg net
        ]]
    );

    $lot = $challan->lots->firstOrFail();

    return compact('company', 'branch', 'fy', 'user', 'supplier', 'customer', 'item', 'store', 'crateType', 'lot');
}

test('walk-in cash sale, mixed partial payment, crate issue/cancellation reversal, and supplier settlement eligibility work', function () {
    $ctx = setupWholesaleAuditContext();
    $this->actingAs($ctx['user']);

    $saleService = app(SaleService::class);

    // 1. Walk-in Cash Sale (2 qty, 20 kg @ Rs. 50 = 1000)
    $walkIn = $saleService->saveSale(
        header: [
            'date' => '2026-06-10',
            'walk_in_name' => 'Ramesh Walk-in',
            'payment_mode' => PaymentMode::CASH->value,
        ],
        lines: [[
            'lot_id' => $ctx['lot']->id,
            'item_id' => $ctx['item']->id,
            'qty' => 2,
            'weight' => 20,
            'rate' => 50,
        ]]
    );

    expect($walkIn->status)->toBe(SaleStatus::ACTIVE)
        ->and($walkIn->walk_in_name)->toBe('Ramesh Walk-in')
        ->and((float) $walkIn->total)->toBe(1000.0)
        ->and((float) $walkIn->paid_amount)->toBe(1000.0);

    // 2. Credit + Partial Mixed Payment + 5 Crates Issued
    $creditSale = $saleService->saveSale(
        header: [
            'date' => '2026-06-10',
            'customer_id' => $ctx['customer']->id,
            'payment_mode' => PaymentMode::MIXED->value,
            'discount' => '50.00',
        ],
        lines: [[
            'lot_id' => $ctx['lot']->id,
            'item_id' => $ctx['item']->id,
            'qty' => 5,
            'weight' => 50,
            'rate' => 60, // 3000 - 50 = 2950
        ]],
        payments: [
            ['mode' => 'cash', 'amount' => '500.00'],
            ['mode' => 'upi', 'amount' => '450.00', 'ref_no' => 'UPI-991'],
        ],
        crateIssues: [
            ['crate_type_id' => $ctx['crateType']->id, 'qty' => 5],
        ]
    );

    expect((float) $creditSale->total)->toBe(2950.0)
        ->and((float) $creditSale->paid_amount)->toBe(950.0);

    $crateStock = CrateStock::where('crate_type_id', $ctx['crateType']->id)->firstOrFail();
    expect((float) $crateStock->in_godown_qty)->toBe(45.0)
        ->and((float) $crateStock->with_parties_qty)->toBe(5.0)
        ->and(app(CrateService::class)->getPartyCrateBalance($ctx['customer']->id))->toBe(5.0);

    // Supplier settlement eligibility: both active sales (qty 2 + 5 = 7) appear in active SaleLine for supplier
    expect(SaleLine::where('lot_id', $ctx['lot']->id)->where('supplier_id', $ctx['supplier']->id)->whereHas('sale', fn ($q) => $q->where('status', SaleStatus::ACTIVE))->count())->toBe(2);

    // 3. Cancel creditSale -> reverses lot stock, vouchers, AND crate stock/ledger!
    $saleService->cancelSale($creditSale, 'Audit cancel');

    $crateStock->refresh();
    $ctx['lot']->refresh();
    expect((float) $crateStock->in_godown_qty)->toBe(50.0)
        ->and((float) $crateStock->with_parties_qty)->toBe(0.0)
        ->and(app(CrateService::class)->getPartyCrateBalance($ctx['customer']->id))->toBe(0.0)
        ->and((float) $ctx['lot']->balance_qty)->toBe(18.0)
        ->and(Voucher::where('source_type', Sale::class)->where('source_id', $creditSale->id)->where('status', VoucherStatus::POSTED)->count())->toBe(0)
        ->and(SaleLine::where('lot_id', $ctx['lot']->id)->where('supplier_id', $ctx['supplier']->id)->whereHas('sale', fn ($q) => $q->where('status', SaleStatus::ACTIVE))->count())->toBe(1);

    // 4. Editing a cancelled sale is blocked
    expect(fn () => $saleService->saveSale(
        header: ['date' => '2026-06-10', 'customer_id' => $ctx['customer']->id],
        lines: [['lot_id' => $ctx['lot']->id, 'item_id' => $ctx['item']->id, 'qty' => 1, 'weight' => 10, 'rate' => 50]],
        existing: $creditSale->fresh()
    ))->toThrow(ValidationException::class);
});

test('overdue restriction, invalid rates, negative amounts, duplicate bill_no, and RBAC work', function () {
    $ctx = setupWholesaleAuditContext();
    $this->actingAs($ctx['user']);

    $saleService = app(SaleService::class);

    // Invalid rate (0 on active sale) & negative discount
    expect(fn () => $saleService->saveSale(
        header: ['date' => '2026-06-10', 'customer_id' => $ctx['customer']->id],
        lines: [['lot_id' => $ctx['lot']->id, 'item_id' => $ctx['item']->id, 'qty' => 1, 'weight' => 10, 'rate' => 0]]
    ))->toThrow(ValidationException::class);

    expect(fn () => $saleService->saveSale(
        header: ['date' => '2026-06-10', 'customer_id' => $ctx['customer']->id, 'discount' => '-10'],
        lines: [['lot_id' => $ctx['lot']->id, 'item_id' => $ctx['item']->id, 'qty' => 1, 'weight' => 10, 'rate' => 50]]
    ))->toThrow(ValidationException::class);

    // Duplicate explicit bill_no (cash so it doesn't trigger overdue)
    $saleService->saveSale(
        header: ['date' => '2026-06-10', 'bill_no' => 'SL-DUP-01', 'customer_id' => $ctx['customer']->id, 'payment_mode' => 'cash'],
        lines: [['lot_id' => $ctx['lot']->id, 'item_id' => $ctx['item']->id, 'qty' => 1, 'weight' => 10, 'rate' => 50]]
    );
    expect(fn () => $saleService->saveSale(
        header: ['date' => '2026-06-10', 'bill_no' => 'SL-DUP-01', 'customer_id' => $ctx['customer']->id],
        lines: [['lot_id' => $ctx['lot']->id, 'item_id' => $ctx['item']->id, 'qty' => 1, 'weight' => 10, 'rate' => 50]]
    ))->toThrow(ValidationException::class);

    // Overdue restriction: unpaid sale older than 7 days blocks non-override sale
    Setting::set('sales.overdue_block_days', 7, $ctx['company']->id, $ctx['branch']->id);
    $saleService->saveSale(
        header: ['date' => now()->subDays(10)->toDateString(), 'customer_id' => $ctx['customer']->id, 'payment_mode' => 'credit'],
        lines: [['lot_id' => $ctx['lot']->id, 'item_id' => $ctx['item']->id, 'qty' => 1, 'weight' => 10, 'rate' => 50]]
    );

    expect(fn () => $saleService->saveSale(
        header: ['date' => now()->toDateString(), 'customer_id' => $ctx['customer']->id, 'payment_mode' => 'credit'],
        lines: [['lot_id' => $ctx['lot']->id, 'item_id' => $ctx['item']->id, 'qty' => 1, 'weight' => 10, 'rate' => 50]]
    ))->toThrow(ValidationException::class);

    // Owner override succeeds
    $overridden = $saleService->saveSale(
        header: [
            'date' => now()->toDateString(),
            'customer_id' => $ctx['customer']->id,
            'payment_mode' => 'credit',
            'owner_override_reason' => 'Approved by Mandi Owner',
        ],
        lines: [['lot_id' => $ctx['lot']->id, 'item_id' => $ctx['item']->id, 'qty' => 1, 'weight' => 10, 'rate' => 50]]
    );
    expect($overridden->status)->toBe(SaleStatus::ACTIVE);

    // RBAC: Gate Operator without sales.add is blocked 403
    $gateOp = User::where('email', 'gate@mandierp.local')->first();
    if ($gateOp) {
        $this->actingAs($gateOp)
            ->get(route('sales.pos'))
            ->assertForbidden();
    }
});
