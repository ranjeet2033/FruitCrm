<?php

namespace Database\Factories;

use App\Enums\SettingGroup;
use App\Models\Company;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Setting>
 */
class SettingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'branch_id' => null,
            'key' => 'general.' . fake()->unique()->word(),
            'value' => 'default',
            'group' => SettingGroup::GENERAL,
            'label' => fake()->words(3, true),
        ];
    }
}
