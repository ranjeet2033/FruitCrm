<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => 'Branch ' . fake()->word(),
            'name_hi' => null,
            'code' => strtoupper(fake()->unique()->lexify('BR???')),
            'phone' => fake()->numerify('98########'),
            'address' => fake()->streetAddress(),
            'is_main' => false,
            'is_default' => false,
            'is_active' => true,
        ];
    }
}
