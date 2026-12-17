<?php

namespace Database\Factories;

use App\Enums\DrCr;
use App\Enums\PartyType;
use App\Enums\RiskRating;
use App\Models\Company;
use App\Models\Party;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Party>
 */
class PartyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'type' => PartyType::CUSTOMER,
            'code' => strtoupper(fake()->unique()->bothify('PTY-####')),
            'name' => fake()->name(),
            'name_hindi' => null,
            'shop_name' => fake()->company(),
            'mobile' => fake()->numerify('98########'),
            'village_city' => fake()->city(),
            'opening_balance' => '0.00',
            'dr_cr' => DrCr::DR,
            'credit_limit' => '100000.00',
            'credit_days' => 15,
            'collection_cycle_days' => 7,
            'risk_rating' => RiskRating::A,
            'is_active' => true,
            'is_blocked' => false,
        ];
    }
}
