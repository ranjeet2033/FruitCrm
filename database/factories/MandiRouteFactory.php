<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\MandiRoute;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MandiRoute>
 */
class MandiRouteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => 'Route ' . fake()->unique()->word(),
            'is_active' => true,
        ];
    }
}
