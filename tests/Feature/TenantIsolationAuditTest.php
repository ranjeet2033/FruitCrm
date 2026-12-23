<?php

use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Enums\PurchaseMode;
use App\Enums\StoreType;
use App\Livewire\Pages\RetailManagementPage;
use App\Livewire\Pos\RetailPosPage;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\LoginHistory;
use App\Models\Party;
use App\Models\Patti;
use App\Models\PayrollRun;
use App\Models\PosCounter;
use App\Models\PosShift;
use App\Models\RetailSale;
use App\Models\Store;
use App\Models\Unit;
use App\Models\User;
use App\Reports\ReportRegistry;
use App\Services\ChallanService;
use App\Services\CollectionService;
use App\Services\PartyService;
use App\Services\RetailPosService;
use App\Services\SaleService;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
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

function seedCompanyGraph(string $code, string $name, string $emailPrefix): array
{
    $company = Company::create([
        'name' => $name,
        'code' => $code,
        'state' => 'Delhi',
        'is_active' => true,
    ]);
    $b1 = Branch::create(['company_id' => $company->id, 'name' => "{$code} Branch 1", 'code' => "{$code}B1", 'is_default' => true, 'is_active' => true]);
    $b2 = Branch::create(['company_id' => $company->id, 'name' => "{$code} Branch 2", 'code' => "{$code}B2", 'is_active' => true]);
    $fy = FinancialYear::create([
        'company_id' => $company->id,
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_current' => true,
    ]);

    $owner = User::factory()->create([
        'company_id' => $company->id,
        'branch_id' => $b1->id,
        'default_branch_id' => $b1->id,
        'email' => "{$emailPrefix}@mandierp.test",
        'mobile' => '9876543210', // intentionally identical across companies
        'password' => bcrypt('Secret-' . $code),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $owner->assignRole('Owner');

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($b1->id);
    TenantContext::setFinancialYearId($fy->id);

    // Seed Chart of Accounts & Number Series for this company
    (new ChartOfAccountsSeeder)->run();
    foreach (['challan' => 'CH-', 'sale' => 'SL-', 'receipt' => 'RC-', 'voucher' => 'JV-', 'patti' => 'PT-', 'retail_sale' => 'POS-'] as $docType => $prefix) {
        \App\Models\NumberSeries::create([
            'company_id' => $company->id,
            'branch_id' => $b1->id,
            'financial_year_id' => $fy->id,
            'doc_type' => $docType,
            'prefix' => $prefix,
            'next_no' => 1,
            'padding' => 4,
            'is_active' => true,
        ]);
    }

    $store = Store::create(['company_id' => $company->id, 'branch_id' => $b1->id, 'name' => "{$code} Store", 'type' => StoreType::MANDI, 'is_active' => true]);
    $shop = Store::create(['company_id' => $company->id, 'branch_id' => $b1->id, 'name' => "{$code} Shop", 'type' => StoreType::SHOP, 'is_active' => true]);
    $group = ItemGroup::create(['company_id' => $company->id, 'name' => "{$code} Group", 'is_active' => true]);
    $unit = Unit::create(['company_id' => $company->id, 'name' => 'Kg', 'short_name' => 'kg', 'type' => 'weight', 'conversion_to_kg' => 1]);
    $item = Item::create(['company_id' => $company->id, 'name' => "{$code} Apple", 'code' => "{$code}APL", 'group_id' => $group->id, 'base_unit_id' => $unit->id, 'is_active' => true]);

    $partyService = app(PartyService::class);
    $supplier = $partyService->createParty(['company_id' => $company->id, 'branch_id' => $b1->id, 'type' => PartyType::SUPPLIER, 'name' => "{$code} Supplier", 'mobile' => '9811111111']);
    $customer = $partyService->createParty(['company_id' => $company->id, 'branch_id' => $b1->id, 'type' => PartyType::CUSTOMER, 'name' => "{$code} Customer", 'mobile' => '9822222222']);

    $challan = app(ChallanService::class)->saveChallan([
        'company_id' => $company->id,
        'branch_id' => $b1->id,
        'date' => now()->toDateString(),
    ], [[
        'supplier_id' => $supplier->id,
        'item_id' => $item->id,
        'store_id' => $store->id,
        'purchase_mode' => PurchaseMode::COMMISSION->value,
        'qty_units' => 10,
        'gross_weight' => 200,
        'tare_weight' => 0,
    ]]);
    $lot = $challan->lines->first()->lot;

    $sale = app(SaleService::class)->saveSale([
        'date' => now()->toDateString(),
        'customer_id' => $customer->id,
        'payment_mode' => PaymentMode::CREDIT,
    ], [[
        'lot_id' => $lot->id,
        'item_id' => $item->id,
        'qty' => 2,
        'weight' => 20,
        'rate' => 100,
    ]]);

    $receipt = app(CollectionService::class)->createReceipt([
        'company_id' => $company->id,
        'branch_id' => $b1->id,
        'date' => now()->toDateString(),
        'party_id' => $customer->id,
        'amount' => 500,
        'mode' => 'cash',
    ]);

    $patti = Patti::create([
        'company_id' => $company->id,
        'branch_id' => $b1->id,
        'financial_year_id' => $fy->id,
        'patti_no' => "{$code}-PT-1",
        'patti_date' => now()->toDateString(),
        'supplier_id' => $supplier->id,
        'from_date' => now()->startOfMonth()->toDateString(),
        'to_date' => now()->toDateString(),
        'gross_amount' => 2000,
        'net_payable' => 1900,
    ]);

    $emp = Employee::create(['company_id' => $company->id, 'branch_id' => $b1->id, 'name' => "{$code} Staff", 'emp_code' => "{$code}E1", 'basic_salary' => 12000, 'is_active' => true]);
    $payroll = PayrollRun::create(['company_id' => $company->id, 'branch_id' => $b1->id, 'employee_id' => $emp->id, 'month' => 12, 'year' => 2026, 'total_days' => 26, 'present_days' => 26, 'gross_salary' => 12000, 'net_salary' => 12000, 'status' => 'final']);

    $counter = PosCounter::create(['company_id' => $company->id, 'branch_id' => $b1->id, 'store_id' => $shop->id, 'name' => "{$code} C1", 'code' => "{$code}C1", 'is_active' => true]);
    $shift = PosShift::create(['company_id' => $company->id, 'branch_id' => $b1->id, 'counter_id' => $counter->id, 'cashier_id' => $owner->id, 'opened_at' => now(), 'opening_cash' => 500, 'status' => 'open']);
    $retailSale = app(RetailPosService::class)->recordSale([
        'company_id' => $company->id,
        'branch_id' => $b1->id,
        'counter_id' => $counter->id,
        'shift_id' => $shift->id,
        'store_id' => $shop->id,
        'date' => now()->toDateString(),
        'status' => 'held',
    ], [['item_id' => $item->id, 'qty' => 1, 'weight' => 1, 'rate' => 50]]);

    LoginHistory::withoutGlobalScope('company')->create([
        'company_id' => $company->id,
        'user_id' => $owner->id,
        'email' => $owner->email,
        'event' => \App\Enums\LoginEventType::cases()[0]->value,
        'ip_address' => '127.0.0.1',
        'occurred_at' => now(),
    ]);

    DB::table('activity_log')->insert([
        'company_id' => $company->id,
        'log_name' => 'audit',
        'event' => 'created',
        'description' => "{$code}_SECRET_AUDIT_EVENT",
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return compact('company', 'b1', 'b2', 'fy', 'owner', 'supplier', 'customer', 'challan', 'lot', 'sale', 'receipt', 'patti', 'payroll', 'retailSale');
}

test('two companies and four branches are strictly isolated across URLs, Livewire, reports, prints, and context switching', function () {
    $a = seedCompanyGraph('COMPA', 'Company Alpha', 'alpha');
    $b = seedCompanyGraph('COMPB', 'Company Beta', 'beta');

    // Switch active context to Company A
    TenantContext::setCompanyId($a['company']->id);
    TenantContext::setBranchId($a['b1']->id);
    TenantContext::setFinancialYearId($a['fy']->id);
    $this->actingAs($a['owner']);

    // Direct URLs & print routes for Company B resources must be 403 or 404
    expect($this->get(route('inward.challans.print', ['challan' => $b['challan']->id]))->status())->toBeIn([403, 404]);
    expect($this->get(route('sales.print', ['sale' => $b['sale']->id]))->status())->toBeIn([403, 404]);
    expect($this->get(route('patti.print', ['patti' => $b['patti']->id]))->status())->toBeIn([403, 404]);
    expect($this->get(route('billing.statement', ['customer' => $b['customer']->id, 'format' => 'pdf']))->status())->toBeIn([403, 404]);
    expect($this->get(route('crates.statement.pdf', ['party' => $b['customer']->id]))->status())->toBeIn([403, 404]);
    expect($this->get(route('payroll.payslip.pdf', ['payroll' => $b['payroll']->id]))->status())->toBeIn([403, 404]);
    expect($this->get(route('pos.receipt', ['sale' => $b['retailSale']->id]))->status())->toBeIn([403, 404]);

    // Livewire RetailManagementPage & RetailPosPage cross-company IDOR blocked
    Livewire::test(RetailManagementPage::class)
        ->call('markDelivery', $b['retailSale']->id, 'delivered')
        ->assertDispatched('mandi-toast');
    expect($b['retailSale']->fresh()->delivery_status)->not->toBe('delivered');

    Livewire::test(RetailPosPage::class)
        ->call('recallHeld', $b['retailSale']->id)
        ->assertSet('heldSaleId', null);

    // Context switching to Company B's branch or FY must fail (403/422)
    expect($this->post(route('context.branch'), ['branch_id' => $b['b1']->id])->status())->toBeIn([403, 422, 302]);
    expect((int) session('active_branch_id'))->not->toBe($b['b1']->id);

    // Branch-restricted user in A-Branch-1 cannot switch to A-Branch-2
    $branchUser = User::factory()->create([
        'company_id' => $a['company']->id,
        'branch_id' => $a['b1']->id,
        'default_branch_id' => $a['b1']->id,
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $branchUser->assignRole('Sale Operator');
    $this->actingAs($branchUser);
    $this->post(route('context.branch'), ['branch_id' => $a['b2']->id])
        ->assertSessionHasErrors();
    expect((int) session('active_branch_id'))->not->toBe($a['b2']->id);

    // Reports & activity_log isolation
    $this->actingAs($a['owner']);
    $from = now()->startOfMonth()->toDateString();
    $to = now()->toDateString();
    $actRows = ReportRegistry::find('admin_user_activity')->exportRows(['from_date' => $from, 'to_date' => $to]);
    $descriptions = array_column($actRows, 'description');
    expect($descriptions)->toContain('COMPA_SECRET_AUDIT_EVENT')
        ->and($descriptions)->not->toContain('COMPB_SECRET_AUDIT_EVENT');
});

test('duplicate mobile numbers across companies authenticate cleanly via tenant-aware API login', function () {
    $a = seedCompanyGraph('COMPA', 'Company Alpha', 'alpha');
    $b = seedCompanyGraph('COMPB', 'Company Beta', 'beta');

    // Unique passwords per company resolve cleanly even without company_code
    $resB = $this->postJson('/api/v1/auth/login', [
        'mobile' => '9876543210',
        'password' => 'Secret-COMPB',
    ])->assertOk();
    expect($resB->json('user.company_id'))->toBe($b['company']->id);

    // Explicit company_code resolves directly
    $resA = $this->postJson('/api/v1/auth/login', [
        'mobile' => '9876543210',
        'password' => 'Secret-COMPA',
        'company_code' => 'COMPA',
    ])->assertOk();
    expect($resA->json('user.company_id'))->toBe($a['company']->id);

    // If two companies share identical mobile AND identical password, ambiguous login without company_code returns 422
    $b['owner']->update(['password' => bcrypt('Secret-COMPA')]);
    $this->postJson('/api/v1/auth/login', [
        'mobile' => '9876543210',
        'password' => 'Secret-COMPA',
    ])->assertUnprocessable();
});
