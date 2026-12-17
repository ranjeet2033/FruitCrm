<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'group_id' => ItemGroup::factory(),
            'base_unit_id' => Unit::factory(),
            'name' => fake()->word(),
            'name_hindi' => null,
            'code' => strtoupper(fake()->unique()->lexify('ITM????')),
            'hsn_code' => '0701',
            'gst_percent' => '0.00',
            'default_commission_percent' => '6.00',
            'default_commission_per_crate' => '0.00',
            'default_pack_kg' => '25.000',
            'default_tare_kg' => '1.000',
            'mandi_fee_applicable' => true,
            'is_fruit' => false,
            'is_active' => true,
        ];
    }
}
