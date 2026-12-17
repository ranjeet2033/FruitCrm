<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'number' => strtoupper(fake()->unique()->bothify('MP09??####')),
            'type' => 'Pickup',
            'driver_name' => fake()->name(),
            'driver_mobile' => fake()->numerify('98########'),
            'default_freight' => '1200.00',
            'is_active' => true,
        ];
    }
}
