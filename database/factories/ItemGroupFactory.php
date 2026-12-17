<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\ItemGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemGroup>
 */
class ItemGroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => fake()->unique()->word(),
            'name_hindi' => null,
            'is_active' => true,
        ];
    }
}
