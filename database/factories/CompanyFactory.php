<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'name_hi' => null,
            'owner_name' => fake()->name(),
            'code' => strtoupper(fake()->unique()->lexify('CMP???')),
            'gstin' => null,
            'pan' => null,
            'mandi_licence_no' => 'MP-' . fake()->numerify('####'),
            'mandi_licence_expiry' => now()->addYear()->toDateString(),
            'phone' => fake()->numerify('98########'),
            'mobile' => fake()->numerify('98########'),
            'email' => fake()->companyEmail(),
            'address' => fake()->address(),
            'city' => 'Indore',
            'state' => 'Madhya Pradesh',
            'pincode' => '452001',
            'currency' => 'INR',
            'default_commission_rate' => '6.00',
            'default_mandi_fee_rate' => '1.50',
            'is_active' => true,
        ];
    }
}
