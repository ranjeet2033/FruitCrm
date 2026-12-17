<?php

namespace Database\Factories;

use App\Enums\UnitType;
use App\Models\Company;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => 'Kilogram',
            'short_name' => strtoupper(fake()->unique()->lexify('U??')),
            'type' => UnitType::WEIGHT,
            'kg_conversion' => '1.000',
            'is_active' => true,
        ];
    }
}
