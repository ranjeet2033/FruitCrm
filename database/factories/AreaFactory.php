<?php

namespace Database\Factories;

use App\Models\Area;
use App\Models\Company;
use App\Models\MandiRoute;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Area>
 */
class AreaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'route_id' => MandiRoute::factory(),
            'name' => fake()->unique()->city(),
            'collection_day' => 'Monday',
            'is_active' => true,
        ];
    }
}
