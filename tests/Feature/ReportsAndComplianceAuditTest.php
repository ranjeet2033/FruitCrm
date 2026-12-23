<?php

use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Enums\PurchaseMode;
use App\Enums\StoreType;
use App\Livewire\Pages\GstAndMandiCompliancePage;
use App\Livewire\Pages\ReportCentrePage;
use App\Models\Branch;
use App\Models\Company;
use App\Models\EinvoiceEwayLog;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Party;
use App\Models\Store;
use App\Models\TdsSection;
use App\Models\Unit;
use App\Models\User;
use App\Reports\ReportRegistry;
use App\Services\ChallanService;
use App\Services\PartyService;
use App\Services\PattiService;
use App\Services\SaleService;
use App\Services\TaxService;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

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

function setupStep20Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $company->update(['state' => 'Delhi', 'gstin' => '07AAACS1234A1Z5', 'default_mandi_fee_rate' => 1.00]);
    $branch1 = Branch::where('company_id', $company->id)->firstOrFail();
    $branch2 = Branch::create([
        'company_id' => $company->id,
        'name' => 'Branch Two',
        'code' => 'BR2',
        'is_active' => true,
    ]);
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch1->id);
    TenantContext::setFinancialYearId($fy->id);

    $store = Store::firstOrCreate(
        ['company_id' => $company->id, 'name' => 'Step20 Mandi Store'],
        ['branch_id' => $branch1->id, 'type' => StoreType::MANDI, 'is_active' => true]
    );

    $group = ItemGroup::create(['company_id' => $company->id, 'name' => 'Fruits', 'is_active' => true]);
    $unit = Unit::create(['company_id' => $company->id, 'name' => 'Kilogram', 'short_name' => 'kg', 'type' => 'weight', 'conversion_to_kg' => 1]);
    $item = Item::create([
        'company_id' => $company->id,
        'name' => 'Apple',
        'code' => 'APL20',
        'hsn_code' => '0808',
        'group_id' => $group->id,
        'base_unit_id' => $unit->id,
        'gst_percent' => 5.00,
        'taxability' => 'taxable',
        'mandi_fee_applicable' => true,
        'is_active' => true,
    ]);

    $partyService = app(PartyService::class);
    $supplier = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch1->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'Kinnaur Grower',
        'mobile' => '9811220011',
        'state' => 'Delhi',
    ]);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch1->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Metro Fruit Mart',
        'mobile' => '9811220022',
        'state' => 'Delhi',
        'gstin' => '07AAACB9999B1Z2',
    ]);

    return compact('company', 'branch1', 'branch2', 'fy', 'owner', 'store', 'item', 'supplier', 'customer');
}

test('FakeGspClient prefixes synthetic identifiers and blocks production issuance when live GSP is not configured', function () {
    $ctx = setupStep20Context();
    $this->actingAs($ctx['owner']);

    $challan = app(ChallanService::class)->saveChallan([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch1']->id,
        'date' => now()->toDateString(),
    ], [[
        'supplier_id' => $ctx['supplier']->id,
        'item_id' => $ctx['item']->id,
        'store_id' => $ctx['store']->id,
        'purchase_mode' => PurchaseMode::COMMISSION->value,
        'qty_units' => 10,
        'gross_weight' => 100,
        'tare_weight' => 0,
    ]]);

    $sale = app(SaleService::class)->saveSale([
        'date' => now()->toDateString(),
        'customer_id' => $ctx['customer']->id,
        'payment_mode' => PaymentMode::CREDIT,
    ], [[
        'lot_id' => $challan->lines->first()->lot->id,
        'item_id' => $ctx['item']->id,
        'qty' => 2,
        'weight' => 20,
        'rate' => 100,
    ]]);

    $taxService = app(TaxService::class);
    expect($taxService->isLiveGspConfigured($ctx['company']->id))->toBeFalse();

    $einvoiceLog = $taxService->generateEinvoice($sale);
    expect($einvoiceLog->status)->toBe('success')
        ->and($einvoiceLog->provider)->toBe('sandbox')
        ->and($einvoiceLog->irn)->toStartWith('SANDBOX-IRN-')
        ->and($einvoiceLog->ack_no)->toStartWith('SANDBOX-ACK-')
        ->and($einvoiceLog->response_payload['is_sandbox'] ?? false)->toBeTrue()
        ->and($einvoiceLog->response_payload['configuration_required'] ?? false)->toBeTrue();

    $ewayLog = $taxService->generateEwayBill($sale);
    expect($ewayLog->status)->toBe('success')
        ->and($ewayLog->eway_bill_no)->toStartWith('SANDBOX-EWB-')
        ->and($ewayLog->response_payload['is_sandbox'] ?? false)->toBeTrue();

    // Production environment must refuse synthetic IRN/EWB when live GSP is not configured
    $originalEnv = app()->environment();
    app()->detectEnvironment(fn () => 'production');
    try {
        $prodEinvoice = $taxService->generateEinvoice($sale);
        $prodEway = $taxService->generateEwayBill($sale);

        expect($prodEinvoice->status)->toBe('failed')
            ->and($prodEinvoice->irn)->toBeNull()
            ->and($prodEinvoice->error_message)->toContain('Configuration Required')
            ->and($prodEway->status)->toBe('failed')
            ->and($prodEway->eway_bill_no)->toBeNull();
    } finally {
        app()->detectEnvironment(fn () => $originalEnv);
    }
});

test('compliance page enforces write permissions and prevents cross-company log retry and TDS IDOR', function () {
    $ctx = setupStep20Context();

    $viewOnlyUser = User::factory()->create([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch1']->id,
        'is_active' => true,
    ]);
    $viewOnlyUser->givePermissionTo(Permission::findOrCreate('gst_compliance.view', 'web'));

    $this->actingAs($viewOnlyUser);
    Livewire::test(GstAndMandiCompliancePage::class)
        ->set('tdsCode', '194C')
        ->set('tdsName', 'Contract')
        ->call('saveTdsSection')
        ->assertForbidden();

    // Cross-company isolation
    $otherCompany = Company::create([
        'name' => 'Other Mandi Co',
        'code' => 'OMC20',
        'state' => 'Maharashtra',
        'is_active' => true,
    ]);
    $otherLog = EinvoiceEwayLog::withoutGlobalScope('company')->create([
        'company_id' => $otherCompany->id,
        'doc_type' => 'einvoice',
        'source_type' => \App\Models\Sale::class,
        'source_id' => 999,
        'doc_no' => 'OMC-001',
        'provider' => 'sandbox',
        'status' => 'failed',
        'attempts' => 1,
    ]);
    $otherTdsSec = TdsSection::withoutGlobalScope('company')->create([
        'company_id' => $otherCompany->id,
        'code' => '194J',
        'name' => 'Other Co TDS',
        'rate_percent' => 10.00,
        'threshold_amount' => 0.00,
        'is_active' => true,
    ]);

    $this->actingAs($ctx['owner']);
    Livewire::test(GstAndMandiCompliancePage::class)
        ->call('retryLog', $otherLog->id)
        ->assertDispatched('mandi-toast');
    expect($otherLog->fresh()->attempts)->toBe(1)
        ->and($otherLog->fresh()->status)->toBe('failed');

    expect(fn () => app(TaxService::class)->deductTds(
        $otherTdsSec->id,
        $ctx['supplier']->id,
        now()->toDateString(),
        10000,
        null,
        null,
        $ctx['company']->id,
        $ctx['branch1']->id,
    ))->toThrow(ModelNotFoundException::class);
});

test('reports isolate activity logs by company, support branch filters, exclude cancelled records, and allow Super Admin', function () {
    $ctx = setupStep20Context();

    // Create sales in Branch 1 and Branch 2
    $challan1 = app(ChallanService::class)->saveChallan([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch1']->id,
        'date' => now()->toDateString(),
    ], [[
        'supplier_id' => $ctx['supplier']->id,
        'item_id' => $ctx['item']->id,
        'store_id' => $ctx['store']->id,
        'purchase_mode' => PurchaseMode::COMMISSION->value,
        'qty_units' => 10,
        'gross_weight' => 100,
        'tare_weight' => 0,
    ]]);
    $lot = $challan1->lines->first()->lot;

    TenantContext::setBranchId($ctx['branch1']->id);
    app(SaleService::class)->saveSale([
        'date' => now()->toDateString(),
        'branch_id' => $ctx['branch1']->id,
        'bill_no' => 'SL-B1-0001',
        'customer_id' => $ctx['customer']->id,
        'payment_mode' => PaymentMode::CREDIT,
    ], [[
        'lot_id' => $lot->id,
        'item_id' => $ctx['item']->id,
        'qty' => 1,
        'weight' => 10,
        'rate' => 100,
    ]]);

    foreach (['sale' => 'B2SL-', 'voucher' => 'B2JV-'] as $docType => $prefix) {
        \App\Models\NumberSeries::create([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch2']->id,
            'financial_year_id' => $ctx['fy']->id,
            'doc_type' => $docType,
            'prefix' => $prefix,
            'next_number' => 1,
            'padding' => 4,
            'is_active' => true,
        ]);
    }

    TenantContext::setBranchId($ctx['branch2']->id);
    app(SaleService::class)->saveSale([
        'date' => now()->toDateString(),
        'branch_id' => $ctx['branch2']->id,
        'bill_no' => 'SL-B2-0001',
        'customer_id' => $ctx['customer']->id,
        'payment_mode' => PaymentMode::CREDIT,
    ], [[
        'lot_id' => $lot->id,
        'item_id' => $ctx['item']->id,
        'qty' => 2,
        'weight' => 20,
        'rate' => 100,
    ]]);
    TenantContext::setBranchId($ctx['branch1']->id);

    $this->actingAs($ctx['owner']);
    $from = now()->startOfMonth()->toDateString();
    $to = now()->toDateString();

    $daily = ReportRegistry::find('sales_daily_register');
    $allTotals = $daily->totals(['from_date' => $from, 'to_date' => $to]);
    $b1Totals = $daily->totals(['from_date' => $from, 'to_date' => $to, 'branch_id' => $ctx['branch1']->id]);
    $b2Totals = $daily->totals(['from_date' => $from, 'to_date' => $to, 'branch_id' => $ctx['branch2']->id]);

    // 1000+5%GST=1050 in B1, 2000+5%GST=2100 in B2
    expect($b1Totals['total'])->toBe('1050.00')
        ->and($b2Totals['total'])->toBe('2100.00')
        ->and($allTotals['total'])->toBe('3150.00');

    // Verify branch filter in export controller
    $this->get(route('reports.export', [
        'key' => 'sales_daily_register',
        'format' => 'csv',
        'from_date' => $from,
        'to_date' => $to,
        'branch_id' => $ctx['branch1']->id,
    ]))->assertOk();

    // Cancelled challan must be excluded from inward_challan_register totals
    $cancelledChallan = app(ChallanService::class)->saveChallan([
        'company_id' => $ctx['company']->id,
        'branch_id' => $ctx['branch1']->id,
        'date' => now()->toDateString(),
        'freight_amount' => 500,
    ], [[
        'supplier_id' => $ctx['supplier']->id,
        'item_id' => $ctx['item']->id,
        'store_id' => $ctx['store']->id,
        'purchase_mode' => PurchaseMode::COMMISSION->value,
        'qty_units' => 1,
        'gross_weight' => 10,
        'tare_weight' => 0,
    ]]);
    app(ChallanService::class)->cancelChallan($cancelledChallan, 'Test cancel');

    $inwardReg = ReportRegistry::find('inward_challan_register');
    expect($inwardReg->totals(['from_date' => $from, 'to_date' => $to])['freight_amount'])->toBe('0.00');

    // Cross-company activity_log isolation in admin_user_activity
    $otherCompany = Company::create(['name' => 'Other Co 2', 'code' => 'OC20', 'state' => 'Delhi', 'is_active' => true]);
    DB::table('activity_log')->insert([
        'company_id' => $otherCompany->id,
        'log_name' => 'secret',
        'event' => 'updated',
        'description' => 'OTHER_COMPANY_SECRET_ACTIVITY',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $actRows = ReportRegistry::find('admin_user_activity')->exportRows(['from_date' => $from, 'to_date' => $to]);
    $descriptions = array_column($actRows, 'description');
    expect($descriptions)->not->toContain('OTHER_COMPANY_SECRET_ACTIVITY');

    // Super Admin can view PROFIT reports
    $superAdmin = User::where('email', 'superadmin@mandierp.local')->first();
    if ($superAdmin) {
        expect(ReportRegistry::find('profit_daily')->canView($superAdmin))->toBeTrue();
    }
});
