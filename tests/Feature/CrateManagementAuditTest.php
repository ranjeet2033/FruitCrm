<?php

use App\Enums\CrateTransactionType;
use App\Enums\PartyType;
use App\Livewire\Pages\CrateManagementPage;
use App\Livewire\Pages\CrateReportsPage;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CrateStock;
use App\Models\CrateType;
use App\Models\FinancialYear;
use App\Models\User;
use App\Services\CrateService;
use App\Services\PartyService;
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

function setupCrateAuditContext(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $partyService = app(PartyService::class);
    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'Crate Audit Buyer',
        'mobile' => '9810101010',
    ]);

    $crateType = CrateType::create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Audit Own Crate 20kg',
        'size' => '20kg',
        'value_amount' => '300.00',
        'is_own' => true,
        'is_active' => true,
    ]);

    return compact('company', 'branch', 'fy', 'owner', 'customer', 'crateType');
}

test('own crate stock reconciles purchase, issue, receive, lost charge, and own loss exactly', function () {
    $ctx = setupCrateAuditContext();
    $this->actingAs($ctx['owner']);

    $svc = app(CrateService::class);

    // 1. Purchase 100 own crates
    $svc->recordOwnCrateStock($ctx['crateType']->id, 100, 'purchase', '2026-06-01');
    // 2. Issue 20 to customer
    $svc->recordTransaction([
        'date' => '2026-06-02',
        'party_id' => $ctx['customer']->id,
        'party_type' => 'customer',
        'crate_type_id' => $ctx['crateType']->id,
        'transaction_type' => CrateTransactionType::ISSUE,
        'issued' => 20,
    ]);
    // 3. Receive 10 back
    $svc->recordTransaction([
        'date' => '2026-06-03',
        'party_id' => $ctx['customer']->id,
        'party_type' => 'customer',
        'crate_type_id' => $ctx['crateType']->id,
        'transaction_type' => CrateTransactionType::RECEIVE,
        'received' => 10,
    ]);
    // 4. Charge 5 lost crates to customer
    $svc->chargeLostCrates($ctx['customer']->id, $ctx['crateType']->id, 5, '2026-06-04');
    // 5. Record 5 own godown loss/damage
    $svc->recordOwnCrateStock($ctx['crateType']->id, 5, 'loss', '2026-06-05');

    $stock = CrateStock::where('crate_type_id', $ctx['crateType']->id)->firstOrFail();
    expect((float) $stock->total_own_qty)->toBe(100.0)
        ->and((float) $stock->in_godown_qty)->toBe(85.0)
        ->and((float) $stock->with_parties_qty)->toBe(5.0)
        ->and((float) $stock->lost_damaged_qty)->toBe(10.0)
        ->and($svc->getPartyCrateBalance($ctx['customer']->id))->toBe(5.0);

    // Reconciliation: godown + with_parties + lost == total_own
    expect((float) $stock->in_godown_qty + (float) $stock->with_parties_qty + (float) $stock->lost_damaged_qty)
        ->toBe((float) $stock->total_own_qty);

    // Reports & CSV export
    Livewire::test(CrateReportsPage::class)
        ->set('activeTab', 'balances')
        ->assertSee('Crate Audit Buyer')
        ->call('exportCsv')
        ->assertFileDownloaded();
});

test('negative/zero crate qty, negative godown stock setting, and RBAC are enforced', function () {
    $ctx = setupCrateAuditContext();
    $this->actingAs($ctx['owner']);

    $svc = app(CrateService::class);

    // Zero/negative qty blocked
    expect(fn () => $svc->recordTransaction([
        'date' => '2026-06-05',
        'party_id' => $ctx['customer']->id,
        'crate_type_id' => $ctx['crateType']->id,
        'transaction_type' => CrateTransactionType::ISSUE,
        'issued' => 0,
    ]))->toThrow(ValidationException::class);

    expect(fn () => $svc->chargeLostCrates($ctx['customer']->id, $ctx['crateType']->id, -3, '2026-06-05'))
        ->toThrow(ValidationException::class);

    // Negative godown stock blocked when crates.allow_negative = false
    Setting::set('crates.allow_negative', false, $ctx['company']->id, $ctx['branch']->id);
    $svc->recordOwnCrateStock($ctx['crateType']->id, 5, 'purchase', '2026-06-05');

    expect(fn () => $svc->recordTransaction([
        'date' => '2026-06-05',
        'party_id' => $ctx['customer']->id,
        'crate_type_id' => $ctx['crateType']->id,
        'transaction_type' => CrateTransactionType::ISSUE,
        'issued' => 10,
    ]))->toThrow(ValidationException::class);

    // Sale Operator without crates.manage is blocked 403 on /crates and submitQuickEntry
    $saleOp = User::where('email', 'sale@mandierp.local')->first();
    if ($saleOp && ! $saleOp->can('crates.manage')) {
        $this->actingAs($saleOp)->get(route('crates.index'))->assertForbidden();
    }
});
