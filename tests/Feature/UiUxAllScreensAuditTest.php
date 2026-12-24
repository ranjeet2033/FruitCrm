<?php

use App\Livewire\Masters\SimpleMasterPage;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;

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

test('all Livewire page routes, dynamic master screens, and utility pages render 200 OK in EN and HI without raw translation keys', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $this->actingAs($owner);

    $urls = [
        '/dashboard',
        '/masters/parties',
        '/masters/items',
        '/masters/vehicles',
        '/masters/salesmen',
        '/masters/charge-masters',
        '/masters/rate-lists',
        '/masters/import',
        '/inward/challans',
        '/inward/challans/create',
        '/sales',
        '/sales/pos',
        '/collection/receipt',
        '/collection/agent',
        '/collection/dashboard',
        '/pos',
        '/retail/manage',
        '/patti',
        '/patti/adjustments',
        '/patti/vehicle-profit',
        '/stock/lots',
        '/stock/transfers',
        '/stock/adjustments',
        '/stock/reports',
        '/crates',
        '/crates/reports',
        '/accounts/vouchers',
        '/accounts/ledger',
        '/accounts/day-book',
        '/accounts/statements',
        '/accounts/day-close',
        '/accounts/year-end',
        '/accounts/cheques-bank',
        '/accounts/supplier-finance',
        '/billing',
        '/expenses',
        '/staff',
        '/compliance',
        '/reports',
        '/messaging',
        '/settings',
        '/settings/company',
        '/settings/branches',
        '/settings/financial-years',
        '/settings/date-locks',
        '/settings/number-series',
        '/settings/users',
        '/settings/roles',
        '/settings/print-designer',
        '/settings/audit-logs',
        '/settings/login-histories',
        '/help',
        '/changelog',
        '/pwa',
    ];

    $ref = new ReflectionMethod(SimpleMasterPage::class, 'registry');
    $ref->setAccessible(true);
    $registry = $ref->invoke(new SimpleMasterPage);

    foreach (array_keys($registry) as $masterType) {
        if (in_array($masterType, ['account-groups', 'accounts'], true)) {
            $urls[] = '/accounts/' . $masterType;
        } else {
            $urls[] = '/masters/' . $masterType;
        }
    }

    $urls = array_values(array_unique($urls));

    foreach (['en', 'hi', 'ur'] as $locale) {
        app()->setLocale($locale);
        session(['locale' => $locale]);

        foreach ($urls as $url) {
            $res = $this->get($url);
            expect($res->status())->toBe(200, "Failed URL {$url} in locale {$locale}");

            $html = $res->getContent();
            // Ensure no raw untranslated key prefixes leak into visible UI
            expect($html)->not->toMatch('/>\s*(?:app|m\d+(?:_m\d+)?)\.[a-z0-9_]+\s*</i');
        }
    }

    expect(count($urls))->toBeGreaterThanOrEqual(60);
});
