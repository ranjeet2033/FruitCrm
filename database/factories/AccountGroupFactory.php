<?php

namespace Database\Factories;

use App\Enums\AccountNature;
use App\Models\AccountGroup;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountGroup>
 */
class AccountGroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => fake()->unique()->words(2, true),
            'nature' => AccountNature::ASSET,
            'is_system' => false,
            'is_active' => true,
        ];
    }
}
