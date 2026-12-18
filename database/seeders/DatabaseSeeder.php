<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            MandiFoundationSeeder::class,
            M03MasterDataSeeder::class,
            ChartOfAccountsSeeder::class,
            PrintFormatSeeder::class,
        ]);
    }
}
