<?php

namespace Database\Factories;

use App\Enums\ChargeAppliesTo;
use App\Enums\ChargeBasis;
use App\Models\ChargeMaster;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChargeMaster>
 */
class ChargeMasterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => fake()->unique()->word(),
            'applies_to' => ChargeAppliesTo::BOTH,
            'basis' => ChargeBasis::FIXED,
            'value' => '10.00',
            'default_on' => false,
            'is_active' => true,
        ];
    }
}
