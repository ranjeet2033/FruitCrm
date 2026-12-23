<?php

use App\Enums\AdjustmentMode;
use App\Enums\AdjustmentType;
use App\Enums\PartyType;
use App\Livewire\Pages\AdjustmentRulesPage;
use App\Livewire\Pages\VehicleProfitReportPage;
use App\Models\AdjustmentRule;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\SaleLineSupplierView;
use App\Models\Store;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\AdjustmentService;
use App\Services\ChallanService;
use App\Services\PartyService;
use App\Services\PattiService;
use App\Services\SaleService;
use App\Support\Setting;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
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

function setupAdjustmentAuditContext(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $partyService = app(PartyService::class);
    $supplier = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'Adj Audit Kisan',
        'mobile' => '9888888801',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Adj Audit Buyer',
        'mobile' => '9888888802',
    ]);

    $item = Item::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Adj Pomegranate',
        'code' => 'ADJ_POM',
        'default_tare_kg' => '1.000',
        'is_active' => true,
    ]);

    $store = Store::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Adj Shed',
        'type' => 'mandi',
        'is_active' => true,
    ]);

    $vehicle = Vehicle::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'number' => 'MP09ADJ77',
        'type' => 'Truck',
        'default_freight' => '1500.00',
        'is_active' => true,
    ]);

    return compact('company', 'branch', 'fy', 'owner', 'supplier', 'customer', 'item', 'store', 'vehicle');
}

test('rule priorities, supplier/item specificity, manual calculation, original preservation, and vehicle profit work', function () {
    $ctx = setupAdjustmentAuditContext();
    $this->actingAs($ctx['owner']);

    // Global weight rule (-1 kg/crate) vs Supplier+Item specific weight rule (-0.5 kg/crate)
    $globalRule = AdjustmentRule::create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'type' => AdjustmentType::WEIGHT,
        'mode' => AdjustmentMode::FIXED_PER_CRATE,
        'value' => '-1.000',
        'priority' => 1,
        'is_active' => true,
    ]);
    $specificRule = AdjustmentRule::create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'supplier_id' => $ctx['supplier']->id,
        'item_id' => $ctx['item']->id,
        'type' => AdjustmentType::WEIGHT,
        'mode' => AdjustmentMode::FIXED_PER_CRATE,
        'value' => '-0.500',
        'priority' => 50,
        'is_active' => true,
    ]);
    $rateRule = AdjustmentRule::create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch']->id,
        'supplier_id' => $ctx['supplier']->id,
        'type' => AdjustmentType::RATE,
        'mode' => AdjustmentMode::FIXED_PER_KG,
        'value' => '-2.00',
        'priority' => 10,
        'is_active' => true,
    ]);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-06-05', 'vehicle_id' => $ctx['vehicle']->id, 'freight_amount' => '1500.00'],
        lines: [[
            'supplier_id' => $ctx['supplier']->id,
            'item_id' => $ctx['item']->id,
            'store_id' => $ctx['store']->id,
            'qty_units' => 10,
            'gross_weight' => 210,
            'tare_per_unit' => 1.0, // 200 kg net
        ]]
    );
    $lot = $challan->lots->firstOrFail();

    // Sale 1 (Active): 10 crates, 200 kg @ Rs. 50 = 10,000.00 actual
    // Specific weight rule: 200 - (10 * 0.5) = 195.000 kg
    // Rate rule: 50 - 2 = 48.00
    // Supplier amount = 195 * 48 = 9,360.00; Margin = 10,000 - 9,360 = 640.00
    $sale1 = app(SaleService::class)->saveSale(
        header: ['date' => '2026-06-06', 'customer_id' => $ctx['customer']->id],
        lines: [['lot_id' => $lot->id, 'item_id' => $ctx['item']->id, 'qty' => 8, 'weight' => 160, 'rate' => 50]]
    );

    // Sale 2 (Cancelled) must be excluded from vehicle profit report
    $sale2 = app(SaleService::class)->saveSale(
        header: ['date' => '2026-06-06', 'customer_id' => $ctx['customer']->id],
        lines: [['lot_id' => $lot->id, 'item_id' => $ctx['item']->id, 'qty' => 2, 'weight' => 40, 'rate' => 50]]
    );
    app(SaleService::class)->cancelSale($sale2, 'Cancel check');

    $sLine1 = $sale1->lines->firstOrFail();
    $view = SaleLineSupplierView::where('sale_line_id', $sLine1->id)->firstOrFail();

    // Original SaleLine values preserved: 8 qty, 160 kg, Rs 50, Rs 8000
    // Supplier view: weight = 160 - (8 * 0.5) = 156.000 kg, rate = 48.00, amount = 156 * 48 = 7488.00
    expect((float) $sLine1->weight)->toBe(160.0)
        ->and((float) $sLine1->rate)->toBe(50.0)
        ->and($view->actual_amount)->toBe('8000.00')
        ->and($view->weight_rule_id)->toBe($specificRule->id)
        ->and($view->rate_rule_id)->toBe($rateRule->id)
        ->and($view->supplier_weight)->toBe('156.000')
        ->and($view->supplier_rate)->toBe('48.00')
        ->and($view->supplier_amount)->toBe('7488.00');

    // Vehicle profit report excludes cancelled sale2 -> margin = 8000 - 7488 = 512.00
    $vp = app(PattiService::class)->vehicleProfitReport('2026-06-01', '2026-06-30')
        ->firstWhere('challan_no', $challan->challan_no);
    expect($vp)->not->toBeNull()
        ->and($vp['actual_sale'])->toBe('8000.00')
        ->and($vp['supplier_amount'])->toBe('7488.00')
        ->and($vp['margin'])->toBe('512.00')
        ->and($vp['freight'])->toBe('1500.00');
});

test('password lock and AdjustmentRulePolicy restrict mutations to Owner and block unauthorized roles', function () {
    $ctx = setupAdjustmentAuditContext();

    // Password lock blocks createRule until unlocked
    Setting::set('adjustments.require_password', true, $ctx['company']->id);
    $this->actingAs($ctx['owner']);
    Livewire::test(AdjustmentRulesPage::class)
        ->assertSet('unlocked', false)
        ->set('type', 'weight')
        ->set('mode', 'fixed_per_kg')
        ->set('value', '-1')
        ->call('createRule')
        ->assertForbidden();

    // Unlocking with owner password works
    Livewire::test(AdjustmentRulesPage::class)
        ->set('passwordInput', 'password')
        ->call('verifyPassword')
        ->assertSet('unlocked', true)
        ->set('type', 'weight')
        ->set('mode', 'fixed_per_kg')
        ->set('value', '-1')
        ->call('createRule')
        ->assertHasNoErrors();

    Setting::set('adjustments.require_password', false, $ctx['company']->id);

    // Munim cannot mutate AdjustmentRules (AdjustmentRulePolicy is Owner-only)
    $munim = User::where('email', 'munim@mandierp.local')->first();
    if ($munim) {
        $this->actingAs($munim);
        Livewire::test(AdjustmentRulesPage::class)
            ->set('type', 'weight')
            ->set('mode', 'fixed_per_kg')
            ->set('value', '-1')
            ->call('createRule')
            ->assertForbidden();
    }

    // Accountant & Sale Operator are blocked 403 from both routes
    foreach (['accountant@mandierp.local', 'sale@mandierp.local'] as $email) {
        $u = User::where('email', $email)->first();
        if ($u) {
            $this->actingAs($u)->get('/patti/adjustments')->assertForbidden();
            $this->actingAs($u)->get('/patti/vehicle-profit')->assertForbidden();
        }
    }
});
