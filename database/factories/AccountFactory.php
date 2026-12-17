<?php

namespace Database\Factories;

use App\Enums\DrCr;
use App\Models\Account;
use App\Models\AccountGroup;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'group_id' => AccountGroup::factory(),
            'name' => fake()->unique()->words(3, true),
            'opening_balance' => '0.00',
            'dr_cr' => DrCr::DR,
            'is_system' => false,
            'is_bank' => false,
            'is_cash' => false,
            'is_active' => true,
        ];
    }
}
