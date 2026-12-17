<?php

namespace Database\Factories;

use App\Enums\VoucherStatus;
use App\Enums\VoucherType;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Voucher>
 */
class VoucherFactory extends Factory
{
    public function definition(): array
    {
        $amount = number_format(fake()->randomFloat(2, 100, 25000), 2, '.', '');

        return [
            'company_id' => Company::factory(),
            'financial_year_id' => FinancialYear::factory(),
            'voucher_no' => strtoupper(fake()->unique()->bothify('JV-####')),
            'type' => VoucherType::JOURNAL,
            'date' => now()->toDateString(),
            'narration' => fake()->sentence(),
            'total_debit' => $amount,
            'total_credit' => $amount,
            'status' => VoucherStatus::POSTED,
        ];
    }
}
