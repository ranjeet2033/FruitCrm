<?php

declare(strict_types=1);

use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guest can view register page and create a new account when company exists', function (): void {
    $this->seed(RolePermissionSeeder::class);

    $company = Company::query()->create([
        'name' => 'Test Mandi Co',
        'code' => 'TMC',
        'currency' => 'INR',
        'is_active' => true,
    ]);

    Branch::query()->create([
        'company_id' => $company->id,
        'name' => 'Main Branch',
        'code' => 'MAIN',
        'is_default' => true,
        'is_active' => true,
    ]);

    FinancialYear::query()->create([
        'company_id' => $company->id,
        'name' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_current' => true,
        'status' => 'open',
        'is_closed' => false,
        'is_locked' => false,
    ]);

    User::query()->create([
        'company_id' => $company->id,
        'name' => 'Existing Owner',
        'email' => 'existing-owner@mandierp.local',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);

    $this->get('/register')->assertOk()->assertSee('Create Account');

    $this->post('/register', [
        'name' => 'Suresh Kumar',
        'email' => 'suresh@mandierp.local',
        'mobile' => '9876543210',
        'language' => 'en',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ])->assertRedirect(route('dashboard'));

    $user = User::query()->where('email', 'suresh@mandierp.local')->first();
    expect($user)->not->toBeNull();
    expect($user->company_id)->toBe($company->id);
    expect($user->hasRole('Sale Operator'))->toBeTrue();
    $this->assertAuthenticatedAs($user);
})->skip('Public /register route is commented out for private ERP use.');
