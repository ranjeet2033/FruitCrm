<?php

namespace Database\Factories;

use App\Enums\SalesmanType;
use App\Models\Company;
use App\Models\Salesman;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Salesman>
 */
class SalesmanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'type' => SalesmanType::SALESMAN,
            'name' => fake()->name(),
            'mobile' => fake()->numerify('98########'),
            'commission_percent' => '1.00',
            'is_active' => true,
        ];
    }
}
