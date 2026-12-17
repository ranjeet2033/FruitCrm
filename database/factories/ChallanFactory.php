<?php

namespace Database\Factories;

use App\Enums\ChallanStatus;
use App\Enums\FreightPaidBy;
use App\Models\Challan;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Challan>
 */
class ChallanFactory extends Factory
{
    protected $model = Challan::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'challan_no' => 'CH-' . str_pad((string) $this->faker->unique()->numberBetween(1, 99999), 4, '0', STR_PAD_LEFT),
            'date' => now()->toDateString(),
            'time' => now()->format('H:i:s'),
            'driver_name' => $this->faker->name(),
            'source_place' => $this->faker->city(),
            'freight_amount' => '0.00',
            'freight_paid_by' => FreightPaidBy::TO_PAY,
            'freight_paid_cash' => '0.00',
            'total_crates' => '0.000',
            'total_net_weight' => '0.000',
            'status' => ChallanStatus::DRAFT,
        ];
    }
}
