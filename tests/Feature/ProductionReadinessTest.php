<?php

use App\Models\User;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed([
        RolePermissionSeeder::class,
        MandiFoundationSeeder::class,
        ChartOfAccountsSeeder::class,
    ]);
});

test('health endpoint returns ok json with version, db, and disk_free_mb', function () {
    $this->getJson('/health')
        ->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('db', 'connected')
        ->assertJsonStructure(['status', 'version', 'db', 'disk_free_mb', 'last_backup_status', 'timestamp']);
});

test('security headers and changelog page with version footer work', function () {
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    $res = $this->actingAs($owner)->get('/dashboard');
    $res->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertSee('v' . config('mandi.version', '1.0.0'));

    $this->actingAs($owner)
        ->get(route('changelog'))
        ->assertOk()
        ->assertSee('Changelog');
});
