<?php

use App\Enums\ChallanStatus;
use App\Enums\FreightPaidBy;
use App\Enums\LotStatus;
use App\Enums\PartyType;
use App\Enums\PurchaseMode;
use App\Enums\VoucherStatus;
use App\Exceptions\PeriodLockedException;
use App\Livewire\Inward\ChallanEntry;
use App\Livewire\Inward\ChallanRegister;
use App\Models\Account;
use App\Models\Challan;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CrateType;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Party;
use App\Models\Store;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Voucher;
use App\Services\AccountService;
use App\Services\ChallanService;
use App\Services\DateLockService;
use App\Services\PartyService;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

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

function setupM04Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $user = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $partyService = app(PartyService::class);
    $suppliers = [];
    for ($i = 1; $i <= 3; $i++) {
        $suppliers[] = $partyService->createParty([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'type' => PartyType::SUPPLIER,
            'name' => "Kisan Supplier {$i}",
            'mobile' => '98000000' . $i . $i,
        ]);
    }

    $items = [];
    for ($i = 1; $i <= 5; $i++) {
        $items[] = Item::query()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'name' => "Sabzi Item {$i}",
            'name_hindi' => "सब्जी {$i}",
            'code' => "ITM{$i}",
            'default_tare_kg' => '1.500',
            'is_active' => true,
        ]);
    }

    $vehicle = Vehicle::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'number' => 'MP09AB1234',
        'type' => 'Pickup',
        'driver_name' => 'Raju Driver',
        'driver_mobile' => '9822001122',
        'default_freight' => '1200.00',
        'is_active' => true,
    ]);

    $crateType = CrateType::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Plastic Crate 20kg',
        'size' => '20kg',
        'value_amount' => '250.00',
        'is_own' => true,
        'is_active' => true,
    ]);

    $store = Store::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Main Mandi Shed',
        'type' => 'mandi',
        'is_active' => true,
    ]);

    return compact('user', 'suppliers', 'items', 'vehicle', 'crateType', 'store', 'company', 'branch', 'fy');
}

test('net weight calculation computes gross minus tare per crate and supports manual tare', function () {
    $service = app(ChallanService::class);

    // 20 crates * 1.500 kg tare = 30.000 kg tare; 430.000 - 30.000 = 400.000 kg net
    $auto = $service->calculateLineWeights(20, 430, 1.5, null, 25);
    expect($auto['tare_weight'])->toBe('30.000')
        ->and($auto['net_weight'])->toBe('400.000')
        ->and($auto['amount'])->toBe('10000.00');

    // Manual tare override: 25.500 kg -> 430.000 - 25.500 = 404.500 kg
    $manual = $service->calculateLineWeights(20, 430, 1.5, 25.5, 10);
    expect($manual['tare_weight'])->toBe('25.500')
        ->and($manual['net_weight'])->toBe('404.500')
        ->and($manual['amount'])->toBe('4045.00');
});

test('confirming challan creates lots, stock and crate logs, and posts outright purchase, advance, and cash freight vouchers', function () {
    $ctx = setupM04Context();
    $this->actingAs($ctx['user']);

    $challan = app(ChallanService::class)->saveChallan(
        header: [
            'date' => '2026-05-10',
            'time' => '06:30',
            'vehicle_id' => $ctx['vehicle']->id,
            'driver_name' => 'Raju Driver',
            'source_place' => 'Dewas',
            'freight_amount' => '1500.00',
            'freight_paid_by' => FreightPaidBy::SUPPLIER->value,
            'freight_paid_cash' => '500.00',
        ],
        lines: [
            [
                'supplier_id' => $ctx['suppliers'][0]->id,
                'item_id' => $ctx['items'][0]->id,
                'store_id' => $ctx['store']->id,
                'purchase_mode' => PurchaseMode::COMMISSION->value,
                'qty_units' => 10,
                'gross_weight' => 215,
                'tare_per_unit' => 1.5,
                'advance_given' => 1000,
            ],
            [
                'supplier_id' => $ctx['suppliers'][0]->id,
                'item_id' => $ctx['items'][1]->id,
                'store_id' => $ctx['store']->id,
                'purchase_mode' => PurchaseMode::OUTRIGHT->value,
                'qty_units' => 10,
                'gross_weight' => 215,
                'tare_per_unit' => 1.5,
                'rate' => 30, // 200 kg * 30 = 6000.00
            ],
            [
                'supplier_id' => $ctx['suppliers'][1]->id,
                'item_id' => $ctx['items'][2]->id,
                'store_id' => $ctx['store']->id,
                'purchase_mode' => PurchaseMode::COMMISSION->value,
                'qty_units' => 5,
                'gross_weight' => 107.5,
                'tare_per_unit' => 1.5,
            ],
            [
                'supplier_id' => $ctx['suppliers'][1]->id,
                'item_id' => $ctx['items'][3]->id,
                'store_id' => $ctx['store']->id,
                'purchase_mode' => PurchaseMode::OWN->value,
                'qty_units' => 8,
                'gross_weight' => 172,
                'tare_per_unit' => 1.5,
            ],
            [
                'supplier_id' => $ctx['suppliers'][2]->id,
                'item_id' => $ctx['items'][4]->id,
                'store_id' => $ctx['store']->id,
                'purchase_mode' => PurchaseMode::COMMISSION->value,
                'qty_units' => 12,
                'gross_weight' => 258,
                'tare_per_unit' => 1.5,
            ],
        ],
        crateEntries: [
            [
                'crate_type_id' => $ctx['crateType']->id,
                'supplier_id' => $ctx['suppliers'][0]->id,
                'qty_received' => 20,
            ],
        ],
        confirm: true
    );

    expect($challan->status)->toBe(ChallanStatus::CONFIRMED)
        ->and($challan->challan_no)->toStartWith('CH-')
        ->and($challan->lines)->toHaveCount(5)
        ->and($challan->lots)->toHaveCount(5)
        ->and((float) $challan->total_crates)->toBe(45.0)
        ->and((float) $challan->total_net_weight)->toBe(900.0);

    // Outright lot valued at cost; commission lot has cost 0
    $outrightLot = $challan->lots->firstWhere('purchase_mode', PurchaseMode::OUTRIGHT);
    $commissionLot = $challan->lots->firstWhere('purchase_mode', PurchaseMode::COMMISSION);
    expect($outrightLot)->not->toBeNull()
        ->and($outrightLot->status)->toBe(LotStatus::OPEN)
        ->and((float) $outrightLot->cost_amount)->toBe(6000.0)
        ->and((float) $commissionLot->cost_amount)->toBe(0.0);

    // 3 vouchers posted: outright purchase (6000), supplier advance (1000), cash freight (500)
    $vouchers = Voucher::query()
        ->where('source_type', Challan::class)
        ->where('source_id', $challan->id)
        ->where('status', VoucherStatus::POSTED)
        ->get();
    expect($vouchers)->toHaveCount(3);

    // Supplier 1 creditor ledger should be credited by 6000.00
    $supplierCreditor = Account::query()
        ->where('party_id', $ctx['suppliers'][0]->id)
        ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Creditors'))
        ->firstOrFail();
    $bal = app(AccountService::class)->getAccountBalance($supplierCreditor);
    expect($bal['closing_amount'])->toBe('6000.00');

    // StockService & CrateService recorded ledger/transactions
    expect(Activity::query()->where('event', 'stock_in')->count())->toBe(5)
        ->and(\App\Models\CrateTransaction::query()->where('ref_type', Challan::class)->where('ref_id', $challan->id)->count())->toBe(1);
});

test('cannot edit or delete challan whose lots are partly sold', function () {
    $ctx = setupM04Context();
    $this->actingAs($ctx['user']);

    $challanService = app(ChallanService::class);
    $challan = $challanService->saveChallan(
        header: ['date' => '2026-05-12', 'vehicle_id' => $ctx['vehicle']->id],
        lines: [[
            'supplier_id' => $ctx['suppliers'][0]->id,
            'item_id' => $ctx['items'][0]->id,
            'qty_units' => 10,
            'gross_weight' => 215,
            'tare_per_unit' => 1.5,
        ]],
        confirm: true
    );

    // Simulate a sale on the lot
    $lot = $challan->lots->firstOrFail();
    $lot->update([
        'sold_qty' => '2.000',
        'sold_weight' => '40.000',
        'balance_qty' => '8.000',
        'balance_weight' => '160.000',
    ]);

    expect(fn () => $challanService->saveChallan(
        header: ['date' => '2026-05-12', 'vehicle_id' => $ctx['vehicle']->id],
        lines: [[
            'supplier_id' => $ctx['suppliers'][0]->id,
            'item_id' => $ctx['items'][0]->id,
            'qty_units' => 12,
            'gross_weight' => 250,
            'tare_per_unit' => 1.5,
        ]],
        confirm: true,
        existing: $challan
    ))->toThrow(ValidationException::class);

    expect(fn () => $challanService->deleteChallan($challan))
        ->toThrow(ValidationException::class);
});

test('locked date rejects challan save', function () {
    $ctx = setupM04Context();
    $this->actingAs($ctx['user']);

    \App\Models\DateLock::withoutGlobalScope('company')->create([
        'company_id' => $ctx['company']->id,
        'locked_till_date' => '2026-05-15',
    ]);

    expect(fn () => app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-05-14', 'vehicle_id' => $ctx['vehicle']->id],
        lines: [[
            'supplier_id' => $ctx['suppliers'][0]->id,
            'item_id' => $ctx['items'][0]->id,
            'qty_units' => 5,
            'gross_weight' => 100,
            'tare_per_unit' => 1.5,
        ]],
        confirm: true
    ))->toThrow(PeriodLockedException::class);
});

test('livewire challan entry, register, and A5 / 80mm gate pass print with QR work end to end', function () {
    $ctx = setupM04Context();
    $this->actingAs($ctx['user']);

    $component = Livewire::test(ChallanEntry::class)
        ->call('openVehicleModal')
        ->set('newVehicleNumber', 'MH12XY9988')
        ->set('newVehicleDriver', 'Suresh Driver')
        ->call('createVehicle')
        ->set('date', '2026-05-18')
        ->set('sourcePlace', 'Indore')
        ->set('lines.0.supplier_id', $ctx['suppliers'][0]->id)
        ->set('lines.0.item_id', $ctx['items'][0]->id)
        ->set('lines.0.qty_units', '10')
        ->set('lines.0.gross_weight', '215')
        ->call('save', true)
        ->assertHasNoErrors();

    $challan = Challan::query()->latest('id')->firstOrFail();
    expect($challan->vehicle->number)->toBe('MH12XY9988')
        ->and((float) $challan->total_net_weight)->toBe(200.0);

    // Register page loads and shows the challan
    Livewire::test(ChallanRegister::class)
        ->set('fromDate', '2026-05-01')
        ->set('toDate', '2026-05-31')
        ->assertSee($challan->challan_no)
        ->assertSee('MH12XY9988');

    // A5 & 80mm Gate Pass print routes render with QR SVG containing challan_no
    $this->get(route('inward.challans.print', ['challan' => $challan, 'format' => 'a5']))
        ->assertOk()
        ->assertSee($challan->challan_no)
        ->assertSee('<svg', false)
        ->assertSee('A5 portrait', false);

    $this->get(route('inward.challans.print', ['challan' => $challan, 'format' => '80mm']))
        ->assertOk()
        ->assertSee($challan->challan_no)
        ->assertSee('<svg', false)
        ->assertSee('80mm auto', false);
});
