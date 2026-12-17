<?php

use App\Enums\FinancialYearStatus;
use App\Exceptions\PeriodLockedException;
use App\Models\Branch;
use App\Models\Company;
use App\Models\DateLock;
use App\Models\FinancialYear;
use App\Models\User;
use App\Services\BaseService;
use App\Support\TenantContext;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    TenantContext::reset();
    $this->seed([
        RolePermissionSeeder::class,
        MandiFoundationSeeder::class,
    ]);
});

afterEach(function () {
    TenantContext::reset();
});

test('login page loads and super admin can access dashboard and filament admin panel', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Mandi ERP');

    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    $this->actingAs($owner)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Shree Ganesh Fruit')
        ->assertSee('2026-27');

    $this->actingAs($owner)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Mandi ERP');
});

test('language switcher updates user locale and renders Hindi and English labels', function () {
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    $this->actingAs($owner)
        ->get('/locale/hi')
        ->assertRedirect();

    expect($owner->fresh()->preferredLocale())->toBe('hi');

    $this->actingAs($owner->fresh())
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('मंडी ईआरपी')
        ->assertSee('किसान पट्टी');

    $this->actingAs($owner->fresh())
        ->get('/locale/en')
        ->assertRedirect();

    expect($owner->fresh()->preferredLocale())->toBe('en');

    $this->actingAs($owner->fresh())
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Supplier Patti');
});

test('sidebar hides unauthorized modules and module route enforces permission', function () {
    $munim = User::where('email', 'munim@mandierp.local')->firstOrFail();

    $response = $this->actingAs($munim)->get('/dashboard');
    $response->assertOk()
        ->assertSee('/inward/challans')
        ->assertSee('/modules/sales')
        ->assertDontSee('/modules/accounts')
        ->assertDontSee('/modules/settings');

    $this->actingAs($munim)
        ->get('/modules/inward')
        ->assertOk();

    $this->actingAs($munim)
        ->get('/modules/settings')
        ->assertForbidden();

    $this->actingAs($munim)
        ->get('/admin')
        ->assertForbidden();
});

test('belongs to company trait scopes queries and fills audit fields', function () {
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();
    $companyA = Company::where('code', 'SGFC')->firstOrFail();

    $companyB = Company::create([
        'name' => 'Second Mandi Co',
        'code' => 'SMC',
        'default_commission_rate' => '5.00',
        'default_mandi_fee_rate' => '1.00',
    ]);

    Branch::withoutGlobalScope('company')->create([
        'company_id' => $companyB->id,
        'name' => 'Company B Branch',
        'code' => 'B1',
        'is_main' => true,
        'is_active' => true,
    ]);

    $this->actingAs($owner);
    TenantContext::setCompanyId($companyA->id);

    $autoCreatedBranch = Branch::create([
        'name' => 'Auto Scoped Yard',
        'code' => 'YARD2',
        'is_main' => false,
        'is_active' => true,
    ]);

    expect($autoCreatedBranch->company_id)->toBe($companyA->id)
        ->and($autoCreatedBranch->created_by)->toBe($owner->id)
        ->and($autoCreatedBranch->updated_by)->toBe($owner->id);

    $scopedNames = Branch::query()->pluck('name')->all();
    expect($scopedNames)->toContain('Main Mandi Shop #12', 'Auto Scoped Yard')
        ->not->toContain('Company B Branch');
});

test('base service enforces closed financial year, locked dates, and transaction rollback', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $openFy = FinancialYear::withoutGlobalScope('company')
        ->where('company_id', $company->id)
        ->where('status', FinancialYearStatus::OPEN)
        ->firstOrFail();

    DateLock::withoutGlobalScope('company')->create([
        'company_id' => $company->id,
        'financial_year_id' => $openFy->id,
        'lock_date' => '2026-06-15',
        'is_locked' => true,
        'reason' => 'Audit freeze',
    ]);

    $probeService = new class extends BaseService
    {
        public function checkDate(string $date, int $companyId): FinancialYear
        {
            return $this->assertPeriodOpen($date, $companyId);
        }

        public function failInsideTransaction(int $companyId): void
        {
            $this->transaction(function () use ($companyId): void {
                Branch::withoutGlobalScope('company')->create([
                    'company_id' => $companyId,
                    'name' => 'Rolled Back Branch',
                    'code' => 'RBACK',
                    'is_main' => false,
                    'is_active' => true,
                ]);

                throw new RuntimeException('Simulated failure');
            });
        }
    };

    expect(fn () => $probeService->checkDate('2025-10-10', $company->id))
        ->toThrow(PeriodLockedException::class);

    expect(fn () => $probeService->checkDate('15-06-2026', $company->id))
        ->toThrow(PeriodLockedException::class);

    expect($probeService->checkDate('16-06-2026', $company->id)->id)
        ->toBe($openFy->id);

    expect(fn () => $probeService->failInsideTransaction($company->id))
        ->toThrow(RuntimeException::class);

    expect(Branch::withoutGlobalScope('company')->where('code', 'RBACK')->exists())->toBeFalse();
});
