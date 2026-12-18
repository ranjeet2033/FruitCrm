<?php

namespace Database\Factories;

use App\Enums\PaymentMode;
use App\Enums\SaleStatus;
use App\Models\Company;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    protected $model = Sale::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'bill_no' => 'SL-' . str_pad((string) $this->faker->unique()->numberBetween(1, 99999), 4, '0', STR_PAD_LEFT),
            'date' => now()->toDateString(),
            'time' => now()->format('H:i:s'),
            'sub_total' => '0.00',
            'extra_charges' => '0.00',
            'discount' => '0.00',
            'round_off' => '0.00',
            'total' => '0.00',
            'paid_amount' => '0.00',
            'payment_mode' => PaymentMode::CASH,
            'status' => SaleStatus::ACTIVE,
            'is_auction' => false,
        ];
    }
}
