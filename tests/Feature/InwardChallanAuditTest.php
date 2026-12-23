<?php

use App\Enums\ChallanStatus;
use App\Enums\FreightPaidBy;
use App\Enums\LotStatus;
use App\Enums\PartyType;
use App\Enums\PurchaseMode;
use App\Enums\VoucherStatus;
use App\Livewire\Inward\ChallanEntry;
use App\Livewire\Inward\ChallanRegister;
use App\Models\Branch;
use App\Models\Challan;
use App\Models\Company;
use App\Models\CrateStock;
use App\Models\CrateTransaction;
use App\Models\CrateType;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\ItemGrade;
use App\Models\Lot;
use App\Models\Party;
use App\Models\StockLedger;
use App\Models\Store;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Voucher;
use App\Services\ChallanService;
use App\Services\PartyService;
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

function setupInwardAuditContext(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $user = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $partyService = app(PartyService::class);
    $supplierA = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'Audit Kisan A',
        'mobile' => '9811111101',
    ]);
    $supplierB = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'Audit Kisan B',
        'mobile' => '9811111102',
    ]);

    $item = Item::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Audit Apple',
        'code' => 'AUD_APL',
        'default_tare_kg' => '1.500',
        'is_active' => true,
    ]);

    $gradeA = ItemGrade::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'item_id' => $item->id,
        'name' => 'Grade A',
    ]);

    $vehicle = Vehicle::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'number' => 'MP09AUD101',
        'type' => 'Pickup',
        'driver_name' => 'Mohan Driver',
        'driver_mobile' => '9822009900',
        'default_freight' => '800.00',
        'is_active' => true,
    ]);

    $crateType = CrateType::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Own Plastic Crate 20kg',
        'size' => '20kg',
        'value_amount' => '250.00',
        'is_own' => true,
        'is_active' => true,
    ]);

    $store = Store::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Audit Godown',
        'type' => 'godown',
        'is_active' => true,
    ]);

    return compact('company', 'branch', 'fy', 'user', 'supplierA', 'supplierB', 'item', 'gradeA', 'vehicle', 'crateType', 'store');
}

test('draft challan can be edited, confirmed, edited again with crate reversal, and cancelled cleanly', function () {
    $ctx = setupInwardAuditContext();
    $this->actingAs($ctx['user']);

    $service = app(ChallanService::class);

    // 1. Save as DRAFT (no lots, no stock, no vouchers, no crate transactions)
    $draft = $service->saveChallan(
        header: ['date' => '2026-06-05', 'vehicle_id' => $ctx['vehicle']->id],
        lines: [[
            'supplier_id' => $ctx['supplierA']->id,
            'item_id' => $ctx['item']->id,
            'grade_id' => $ctx['gradeA']->id,
            'store_id' => $ctx['store']->id,
            'qty_units' => 10,
            'gross_weight' => 215,
            'tare_per_unit' => 1.5,
        ]],
        crateEntries: [[
            'crate_type_id' => $ctx['crateType']->id,
            'supplier_id' => $ctx['supplierA']->id,
            'qty_received' => 10,
        ]],
        confirm: false
    );

    expect($draft->status)->toBe(ChallanStatus::DRAFT)
        ->and(Lot::where('challan_id', $draft->id)->count())->toBe(0)
        ->and(CrateTransaction::where('ref_type', Challan::class)->where('ref_id', $draft->id)->count())->toBe(0);

    // 2. Confirm the draft with 20 crates received
    $confirmed = $service->saveChallan(
        header: [
            'date' => '2026-06-05',
            'vehicle_id' => $ctx['vehicle']->id,
            'freight_amount' => '1000.00',
            'freight_paid_by' => FreightPaidBy::SUPPLIER->value,
            'freight_paid_cash' => '400.00',
        ],
        lines: [[
            'supplier_id' => $ctx['supplierA']->id,
            'item_id' => $ctx['item']->id,
            'grade_id' => $ctx['gradeA']->id,
            'store_id' => $ctx['store']->id,
            'purchase_mode' => PurchaseMode::OUTRIGHT->value,
            'qty_units' => 20,
            'gross_weight' => 430,
            'tare_per_unit' => 1.5,
            'rate' => 50,
            'advance_given' => 500,
        ]],
        crateEntries: [[
            'crate_type_id' => $ctx['crateType']->id,
            'supplier_id' => $ctx['supplierA']->id,
            'qty_received' => 20,
        ]],
        confirm: true,
        existing: $draft
    );

    expect($confirmed->status)->toBe(ChallanStatus::CONFIRMED)
        ->and((float) $confirmed->total_net_weight)->toBe(400.0);

    $crateStock = CrateStock::where('crate_type_id', $ctx['crateType']->id)->firstOrFail();
    expect((float) $crateStock->in_godown_qty)->toBe(20.0)
        ->and((float) $crateStock->with_parties_qty)->toBe(-20.0);

    // 3. Edit confirmed challan to 12 crates (must reverse 20 and record 12, not 32!)
    $edited = $service->saveChallan(
        header: ['date' => '2026-06-05', 'vehicle_id' => $ctx['vehicle']->id],
        lines: [[
            'supplier_id' => $ctx['supplierA']->id,
            'item_id' => $ctx['item']->id,
            'grade_id' => $ctx['gradeA']->id,
            'store_id' => $ctx['store']->id,
            'qty_units' => 12,
            'gross_weight' => 258,
            'tare_per_unit' => 1.5,
        ]],
        crateEntries: [[
            'crate_type_id' => $ctx['crateType']->id,
            'supplier_id' => $ctx['supplierA']->id,
            'qty_received' => 12,
        ]],
        confirm: true,
        existing: $confirmed
    );

    $crateStock->refresh();
    expect((float) $crateStock->in_godown_qty)->toBe(12.0)
        ->and((float) $crateStock->with_parties_qty)->toBe(-12.0)
        ->and(StockLedger::where('item_id', $ctx['item']->id)->where('is_reversed', false)->whereNull('reversed_of_id')->sum('weight_in'))->toEqual(240.0);

    // 4. Cancel the challan via ChallanRegister
    Livewire::test(ChallanRegister::class)
        ->call('cancelChallan', $edited->id)
        ->assertHasNoErrors();

    $edited->refresh();
    $crateStock->refresh();
    expect($edited->status)->toBe(ChallanStatus::CANCELLED)
        ->and((float) $crateStock->in_godown_qty)->toBe(0.0)
        ->and((float) $crateStock->with_parties_qty)->toBe(0.0)
        ->and(CrateTransaction::where('ref_type', Challan::class)->where('ref_id', $edited->id)->count())->toBe(0)
        ->and(Voucher::where('source_type', Challan::class)->where('source_id', $edited->id)->where('status', VoucherStatus::POSTED)->count())->toBe(0)
        ->and(Lot::where('challan_id', $edited->id)->firstOrFail()->status)->toBe(LotStatus::CLOSED)
        ->and((float) Lot::where('challan_id', $edited->id)->firstOrFail()->balance_weight)->toBe(0.0);

    // 5. Editing a cancelled challan must be rejected
    expect(fn () => $service->saveChallan(
        header: ['date' => '2026-06-05'],
        lines: [[
            'supplier_id' => $ctx['supplierA']->id,
            'item_id' => $ctx['item']->id,
            'qty_units' => 5,
            'gross_weight' => 100,
        ]],
        confirm: true,
        existing: $edited
    ))->toThrow(ValidationException::class);
});

test('invalid weights, negative quantities, zero lines, and duplicate challan numbers are rejected', function () {
    $ctx = setupInwardAuditContext();
    $this->actingAs($ctx['user']);

    $service = app(ChallanService::class);

    // Negative qty
    expect(fn () => $service->saveChallan(
        header: ['date' => '2026-06-06'],
        lines: [[
            'supplier_id' => $ctx['supplierA']->id,
            'item_id' => $ctx['item']->id,
            'qty_units' => -5,
            'gross_weight' => 100,
        ]]
    ))->toThrow(ValidationException::class);

    // Tare > Gross
    expect(fn () => $service->saveChallan(
        header: ['date' => '2026-06-06'],
        lines: [[
            'supplier_id' => $ctx['supplierA']->id,
            'item_id' => $ctx['item']->id,
            'qty_units' => 5,
            'gross_weight' => 10,
            'tare_weight' => 25,
        ]]
    ))->toThrow(ValidationException::class);

    // Zero line (both qty and gross = 0)
    expect(fn () => $service->saveChallan(
        header: ['date' => '2026-06-06'],
        lines: [[
            'supplier_id' => $ctx['supplierA']->id,
            'item_id' => $ctx['item']->id,
            'qty_units' => 0,
            'gross_weight' => 0,
        ]]
    ))->toThrow(ValidationException::class);

    // Negative freight
    expect(fn () => $service->saveChallan(
        header: ['date' => '2026-06-06', 'freight_amount' => -100],
        lines: [[
            'supplier_id' => $ctx['supplierA']->id,
            'item_id' => $ctx['item']->id,
            'qty_units' => 5,
            'gross_weight' => 100,
        ]]
    ))->toThrow(ValidationException::class);

    // Duplicate explicit challan_no
    $first = $service->saveChallan(
        header: ['date' => '2026-06-06', 'challan_no' => 'CH-DUP-001'],
        lines: [[
            'supplier_id' => $ctx['supplierA']->id,
            'item_id' => $ctx['item']->id,
            'qty_units' => 5,
            'gross_weight' => 100,
        ]]
    );
    expect($first->challan_no)->toBe('CH-DUP-001');

    expect(fn () => $service->saveChallan(
        header: ['date' => '2026-06-06', 'challan_no' => 'CH-DUP-001'],
        lines: [[
            'supplier_id' => $ctx['supplierA']->id,
            'item_id' => $ctx['item']->id,
            'qty_units' => 5,
            'gross_weight' => 100,
        ]]
    ))->toThrow(ValidationException::class);
});

test('sequential challan numbering, scale weight application, vehicle mobile validation, and RBAC work', function () {
    $ctx = setupInwardAuditContext();
    $this->actingAs($ctx['user']);

    $service = app(ChallanService::class);
    $c1 = $service->saveChallan(
        header: ['date' => '2026-06-07'],
        lines: [['supplier_id' => $ctx['supplierA']->id, 'item_id' => $ctx['item']->id, 'qty_units' => 2, 'gross_weight' => 40]]
    );
    $c2 = $service->saveChallan(
        header: ['date' => '2026-06-07'],
        lines: [['supplier_id' => $ctx['supplierB']->id, 'item_id' => $ctx['item']->id, 'qty_units' => 3, 'gross_weight' => 60]]
    );
    expect($c1->challan_no)->not->toBe($c2->challan_no);

    // Livewire scale weight apply + invalid vehicle mobile check
    Livewire::test(ChallanEntry::class)
        ->call('openVehicleModal')
        ->set('newVehicleNumber', 'MP09BAD1')
        ->set('newVehicleMobile', 'abc-invalid')
        ->call('createVehicle')
        ->assertHasErrors(['newVehicleMobile'])
        ->set('scaleWeight', '125.500')
        ->set('lines.0.qty_units', '5')
        ->set('lines.0.tare_per_unit', '1.500')
        ->call('applyScaleWeight')
        ->assertSet('lines.0.gross_weight', '125.500')
        ->assertSet('lines.0.net_weight', '118.000');

    // Read-only / Sale Operator without challans.add is blocked 403
    $saleOp = User::where('email', 'sale@mandierp.local')->first();
    if ($saleOp) {
        $this->actingAs($saleOp)
            ->get(route('inward.challans.create'))
            ->assertForbidden();
    }
});
