<?php

declare(strict_types=1);

use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('munim role can access all permitted screens and is blocked from restricted screens', function (): void {
    $this->seed(RolePermissionSeeder::class);

    $company = Company::query()->create([
        'name' => 'Test Mandi Co',
        'code' => 'TMC',
        'currency' => 'INR',
        'is_active' => true,
    ]);

    $branch = Branch::query()->create([
        'company_id' => $company->id,
        'name' => 'Main Branch',
        'code' => 'MAIN',
        'is_default' => true,
        'is_active' => true,
    ]);

    $fy = FinancialYear::query()->create([
        'company_id' => $company->id,
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_current' => true,
        'status' => 'open',
        'is_closed' => false,
        'is_locked' => false,
    ]);

    $munim = User::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'default_branch_id' => $branch->id,
        'name' => 'Mahesh Munim',
        'email' => 'munim-test@mandierp.local',
        'password' => bcrypt('password'),
        'language' => 'en',
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $munim->syncRoles(['Munim']);

    $session = [
        'current_company_id' => $company->id,
        'current_branch_id' => $branch->id,
        'current_financial_year_id' => $fy->id,
    ];

    $allowedRoutes = [
        '/dashboard',
        '/masters/parties',
        '/masters/items',
        '/inward/challans',
        '/inward/challans/create',
        '/sales',
        '/sales/pos',
        '/pos',
        '/retail/manage',
        '/billing',
        '/patti',
        '/patti/adjustments',
        '/patti/vehicle-profit',
        '/collection/receipt',
        '/collection/dashboard',
        '/collection/agent',
        '/stock/lots',
        '/stock/transfers',
        '/stock/adjustments',
        '/stock/reports',
        '/crates',
        '/crates/reports',
        '/reports',
    ];

    foreach ($allowedRoutes as $uri) {
        $this->actingAs($munim)
            ->withSession($session)
            ->get($uri)
            ->assertOk();
    }

    $restrictedRoutes = [
        '/accounts/vouchers',
        '/accounts/day-close',
        '/accounts/year-end',
        '/expenses',
        '/staff',
        '/settings',
        '/settings/users',
        '/settings/roles',
        '/settings/audit-logs',
        '/settings/login-histories',
        '/compliance',
        '/messaging',
    ];

    foreach ($restrictedRoutes as $uri) {
        $res = $this->actingAs($munim)
            ->withSession($session)
            ->get($uri);
        expect($res->status())->toBe(403, "Expected 403 for {$uri}");
    }
});
