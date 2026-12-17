<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\CrateType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CrateType>
 */
class CrateTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => 'Plastic Crate 20kg',
            'size' => '20kg',
            'value_amount' => '250.00',
            'is_own' => true,
            'is_active' => true,
        ];
    }
}
