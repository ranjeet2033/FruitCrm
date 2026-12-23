<?php

use App\Enums\ChargeBasis;
use App\Enums\PartyType;
use App\Enums\PattiStatus;
use App\Enums\PaymentMode;
use App\Enums\PurchaseMode;
use App\Enums\VoucherStatus;
use App\Livewire\Pages\PattiManagerPage;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\Patti;
use App\Models\Store;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AccountService;
use App\Services\ChallanService;
use App\Services\PartyService;
use App\Services\PattiService;
use App\Services\SaleService;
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

function setupPattiAuditContext(): array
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
        'name' => 'Patti Audit Kisan',
        'mobile' => '9877777701',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Patti Audit Buyer',
        'mobile' => '9877777702',
    ]);

    $item = Item::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Patti Orange',
        'code' => 'PAT_ORG',
        'default_tare_kg' => '1.000',
        'is_active' => true,
    ]);

    $store = Store::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Patti Shed',
        'type' => 'mandi',
        'is_active' => true,
    ]);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-06-01'],
        lines: [[
            'supplier_id' => $supplier->id,
            'item_id' => $item->id,
            'store_id' => $store->id,
            'purchase_mode' => PurchaseMode::COMMISSION->value,
            'qty_units' => 10,
            'gross_weight' => 210,
            'tare_per_unit' => 1.0, // 200 kg net
        ]]
    );
    $lot = $challan->lots->firstOrFail();

    app(SaleService::class)->saveSale(
        header: ['date' => '2026-06-05', 'customer_id' => $customer->id],
        lines: [[
            'lot_id' => $lot->id,
            'item_id' => $item->id,
            'qty' => 10,
            'weight' => 200,
            'rate' => 50, // 10,000.00 gross
        ]]
    );

    return compact('company', 'branch', 'fy', 'user', 'supplier', 'customer', 'item', 'store', 'lot');
}

test('manual patti calculation, double-settlement block, partial payment, cancellation reversal, and re-settlement work', function () {
    $ctx = setupPattiAuditContext();
    $this->actingAs($ctx['user']);

    $pattiService = app(PattiService::class);

    // Manual calculation:
    // Gross = 200 * 50 = 10000.00
    // Commission (6%) = 600.00
    // Mandi Fee (1%) = 100.00
    // Hammali (Rs 5/crate * 10) = 50.00
    // Freight (fixed) = 300.00
    // Advance adjusted = 500.00, Other deductions = 150.00
    // Net Payable = 10000 - 600 - 100 - 50 - 300 - 500 - 150 = 8300.00
    $patti = $pattiService->generateDraft([
        'supplier_id' => $ctx['supplier']->id,
        'from_date' => '2026-06-01',
        'to_date' => '2026-06-10',
        'patti_date' => '2026-06-10',
        'advance_adjusted' => '500.00',
        'other_deductions' => '150.00',
        'charges' => [
            ['name' => 'Commission', 'basis' => ChargeBasis::PERCENT_OF_AMOUNT->value, 'rate' => 6, 'is_commission' => true],
            ['name' => 'Mandi Fee', 'basis' => ChargeBasis::PERCENT_OF_AMOUNT->value, 'rate' => 1, 'is_commission' => false],
            ['name' => 'Hammali', 'basis' => ChargeBasis::PER_CRATE->value, 'rate' => 5, 'is_commission' => false],
            ['name' => 'Freight', 'basis' => ChargeBasis::FIXED->value, 'rate' => 300, 'is_commission' => false],
        ],
    ]);

    expect($patti->gross_amount)->toBe('10000.00')
        ->and($patti->total_commission)->toBe('600.00')
        ->and($patti->total_charges)->toBe('450.00')
        ->and($patti->net_payable)->toBe('8300.00')
        ->and($patti->status)->toBe(PattiStatus::DRAFT);

    // Double-settlement of the same sale line must be blocked!
    expect(fn () => $pattiService->generateDraft([
        'supplier_id' => $ctx['supplier']->id,
        'from_date' => '2026-06-01',
        'to_date' => '2026-06-10',
        'patti_date' => '2026-06-10',
    ]))->toThrow(ValidationException::class);

    // Finalise & partial payment (3300.00)
    $patti = $pattiService->finalise($patti);
    expect($patti->status)->toBe(PattiStatus::FINAL);

    $pattiService->recordPayment($patti, [
        'date' => '2026-06-10',
        'mode' => PaymentMode::CASH->value,
        'amount' => '3300.00',
    ]);
    $patti->refresh();
    expect($patti->paid_amount)->toBe('3300.00')
        ->and($patti->status)->toBe(PattiStatus::FINAL);

    // Cancel via PattiManagerPage -> reverses Patti & Payment vouchers, restores supplier ledger to 0.00
    Livewire::test(PattiManagerPage::class)
        ->call('cancelPatti', $patti->id)
        ->assertHasNoErrors();

    $patti->refresh();
    expect($patti->status)->toBe(PattiStatus::CANCELLED)
        ->and(Voucher::where('source_type', Patti::class)->where('source_id', $patti->id)->where('status', VoucherStatus::POSTED)->count())->toBe(0);

    $supplierCreditor = Account::where('party_id', $ctx['supplier']->id)->whereHas('group', fn ($q) => $q->where('name', 'Sundry Creditors'))->firstOrFail();
    expect(app(AccountService::class)->getAccountBalance($supplierCreditor)['closing_amount'])->toBe('0.00');

    // Paying a cancelled patti is blocked
    expect(fn () => $pattiService->recordPayment($patti, ['date' => '2026-06-10', 'amount' => '100']))
        ->toThrow(ValidationException::class);

    // After cancellation, the sale line is eligible for settlement again!
    $newPatti = $pattiService->generateDraft([
        'supplier_id' => $ctx['supplier']->id,
        'from_date' => '2026-06-01',
        'to_date' => '2026-06-10',
        'patti_date' => '2026-06-10',
    ]);
    expect($newPatti->lines)->toHaveCount(1);
});

test('negative deductions, duplicate patti_no, and RBAC are enforced', function () {
    $ctx = setupPattiAuditContext();
    $this->actingAs($ctx['user']);

    $pattiService = app(PattiService::class);

    expect(fn () => $pattiService->generateDraft([
        'supplier_id' => $ctx['supplier']->id,
        'advance_adjusted' => '-100',
    ]))->toThrow(ValidationException::class);

    $pattiService->generateDraft([
        'supplier_id' => $ctx['supplier']->id,
        'patti_no' => 'PT-DUP-001',
        'patti_date' => '2026-06-10',
    ]);
    expect(fn () => $pattiService->generateDraft([
        'supplier_id' => $ctx['supplier']->id,
        'patti_no' => 'PT-DUP-001',
        'patti_date' => '2026-06-10',
    ]))->toThrow(ValidationException::class);

    $gateOp = User::where('email', 'gate@mandierp.local')->first();
    if ($gateOp) {
        $this->actingAs($gateOp)->get(route('patti.manager'))->assertForbidden();
    }
});
