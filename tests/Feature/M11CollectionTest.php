<?php

use App\Enums\ApprovalStatus;
use App\Enums\PartyType;
use App\Enums\PurchaseMode;
use App\Enums\ReceiptMode;
use App\Enums\RiskRating;
use App\Livewire\Collection\CollectionAgentMobilePage;
use App\Livewire\Collection\FastReceiptPage;
use App\Models\Account;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\Store;
use App\Models\User;
use App\Services\AccountService;
use App\Services\ChallanService;
use App\Services\CollectionService;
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

function setupM11Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $area1 = Area::query()->create(['company_id' => $company->id, 'branch_id' => $branch->id, 'name' => 'Zone A', 'is_active' => true]);
    $area2 = Area::query()->create(['company_id' => $company->id, 'branch_id' => $branch->id, 'name' => 'Zone B', 'is_active' => true]);

    $partyService = app(PartyService::class);
    $supplier = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'M11 Kisan',
        'mobile' => '9855001100',
    ]);
    $cust1 = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Zone A Buyer',
        'mobile' => '9855002200',
        'area_id' => $area1->id,
        'collection_cycle_days' => 7,
    ]);
    $cust2 = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Zone B Buyer',
        'mobile' => '9855003300',
        'area_id' => $area2->id,
        'collection_cycle_days' => 7,
    ]);

    $item = Item::query()->create(['company_id' => $company->id, 'branch_id' => $branch->id, 'name' => 'Potato', 'code' => 'POT1', 'is_active' => true]);
    $store = Store::query()->create(['company_id' => $company->id, 'branch_id' => $branch->id, 'name' => 'Main Shed', 'type' => 'mandi', 'is_active' => true]);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-04-05'],
        lines: [[
            'supplier_id' => $supplier->id,
            'item_id' => $item->id,
            'store_id' => $store->id,
            'purchase_mode' => PurchaseMode::COMMISSION->value,
            'qty_units' => 100,
            'gross_weight' => 2000,
        ]],
        confirm: true
    );

    return compact('company', 'branch', 'fy', 'owner', 'area1', 'area2', 'supplier', 'cust1', 'cust2', 'item') + [
        'lot' => $challan->lots->firstOrFail(),
    ];
}

test('rs 10000 receipt against 3 bills allocates oldest first and ledger matches', function () {
    $ctx = setupM11Context();
    $this->actingAs($ctx['owner']);
    $saleSvc = app(SaleService::class);

    $b1 = $saleSvc->saveSale(
        ['date' => '2026-05-01', 'customer_id' => $ctx['cust1']->id, 'payment_mode' => 'credit'],
        [['lot_id' => $ctx['lot']->id, 'item_id' => $ctx['item']->id, 'qty' => 10, 'weight' => 200, 'rate' => 20]] // 4,000
    );
    $b2 = $saleSvc->saveSale(
        ['date' => '2026-05-05', 'customer_id' => $ctx['cust1']->id, 'payment_mode' => 'credit'],
        [['lot_id' => $ctx['lot']->id, 'item_id' => $ctx['item']->id, 'qty' => 10, 'weight' => 225, 'rate' => 20]] // 4,500
    );
    $b3 = $saleSvc->saveSale(
        ['date' => '2026-05-10', 'customer_id' => $ctx['cust1']->id, 'payment_mode' => 'credit'],
        [['lot_id' => $ctx['lot']->id, 'item_id' => $ctx['item']->id, 'qty' => 10, 'weight' => 175, 'rate' => 20]] // 3,500
    );

    $receipt = app(CollectionService::class)->createReceipt([
        'date' => '2026-05-15',
        'party_id' => $ctx['cust1']->id,
        'mode' => ReceiptMode::CASH->value,
        'amount' => '10000.00',
    ]);

    expect($b1->fresh()->paid_amount)->toBe('4000.00')
        ->and($b2->fresh()->paid_amount)->toBe('4500.00')
        ->and($b3->fresh()->paid_amount)->toBe('1500.00')
        ->and($receipt->allocations)->toHaveCount(3);

    // Ledger balance = 12,000 - 10,000 = 2,000.00 Dr
    $debtor = Account::query()
        ->where('party_id', $ctx['cust1']->id)
        ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Debtors'))
        ->firstOrFail();
    expect(app(AccountService::class)->getAccountBalance($debtor)['closing_amount'])->toBe('2000.00');
});

test('absent customers list is accurate for N days', function () {
    $ctx = setupM11Context();
    $this->actingAs($ctx['owner']);
    $saleSvc = app(SaleService::class);

    $saleSvc->saveSale(
        ['date' => '2026-05-01', 'customer_id' => $ctx['cust1']->id, 'payment_mode' => 'credit'],
        [['lot_id' => $ctx['lot']->id, 'item_id' => $ctx['item']->id, 'qty' => 2, 'weight' => 40, 'rate' => 20]]
    );
    $saleSvc->saveSale(
        ['date' => '2026-05-18', 'customer_id' => $ctx['cust2']->id, 'payment_mode' => 'credit'],
        [['lot_id' => $ctx['lot']->id, 'item_id' => $ctx['item']->id, 'qty' => 2, 'weight' => 40, 'rate' => 20]]
    );

    // As of 2026-05-20 with N=7 days: cust1 (19 days absent) is absent, cust2 (2 days ago) is NOT absent
    $absent = app(CollectionService::class)->absentCustomers(7, \Carbon\Carbon::parse('2026-05-20'));
    $ids = $absent->pluck('party_id')->all();

    expect($ids)->toContain($ctx['cust1']->id)
        ->and($ids)->not->toContain($ctx['cust2']->id);
});

test('overdue customer is blocked at sale entry unless owner overrides with reason', function () {
    $ctx = setupM11Context();
    $this->actingAs($ctx['owner']);
    $saleSvc = app(SaleService::class);

    Setting::set('sales.overdue_block_days', 10, 'sales', $ctx['company']->id, $ctx['branch']->id);

    $saleSvc->saveSale(
        ['date' => '2026-04-10', 'customer_id' => $ctx['cust1']->id, 'payment_mode' => 'credit'],
        [['lot_id' => $ctx['lot']->id, 'item_id' => $ctx['item']->id, 'qty' => 2, 'weight' => 40, 'rate' => 20]]
    );

    expect(fn () => $saleSvc->saveSale(
        ['date' => '2026-05-15', 'customer_id' => $ctx['cust1']->id, 'payment_mode' => 'credit'],
        [['lot_id' => $ctx['lot']->id, 'item_id' => $ctx['item']->id, 'qty' => 2, 'weight' => 40, 'rate' => 20]]
    ))->toThrow(ValidationException::class);

    // Owner override succeeds
    $overrideSale = $saleSvc->saveSale(
        [
            'date' => '2026-05-15',
            'customer_id' => $ctx['cust1']->id,
            'payment_mode' => 'credit',
            'owner_override_reason' => 'Promised payment tomorrow',
        ],
        [['lot_id' => $ctx['lot']->id, 'item_id' => $ctx['item']->id, 'qty' => 2, 'weight' => 40, 'rate' => 20]]
    );

    expect($overrideSale->total)->toBe('800.00');
});

test('collection agent sees only assigned areas, bad debt write-off posts, and ui screens load', function () {
    $ctx = setupM11Context();

    $agent = User::factory()->create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $agent->assignRole('Collection Agent');
    $agent->assignedAreas()->attach($ctx['area1']->id, ['company_id' => $ctx['company']->id]);

    $this->actingAs($agent);
    $assigned = app(CollectionService::class)->agentCustomers($agent->id);
    expect($assigned->pluck('id')->all())->toBe([$ctx['cust1']->id]);

    Livewire::test(CollectionAgentMobilePage::class)
        ->assertSee('Zone A Buyer')
        ->assertDontSee('Zone B Buyer');

    // Owner approves bad debt write-off & checks screens
    $this->actingAs($ctx['owner']);
    $wo = app(CollectionService::class)->requestBadDebtWriteOff($ctx['cust1']->id, 500, 'Unrecoverable', '2026-05-20');
    app(CollectionService::class)->approveBadDebtWriteOff($wo);
    expect($wo->fresh()->approval_status)->toBe(ApprovalStatus::APPROVED);

    $badDebtAcc = Account::query()->where('code', 'BAD_DEBTS')->firstOrFail();
    expect(app(AccountService::class)->getAccountBalance($badDebtAcc)['closing_amount'])->toBe('500.00');

    Livewire::test(FastReceiptPage::class)->assertOk();
    $this->get('/admin/ugrahi-dashboard-page')->assertOk();
});
