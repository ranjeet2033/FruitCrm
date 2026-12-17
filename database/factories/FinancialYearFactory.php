<?php

namespace Database\Factories;

use App\Enums\FinancialYearStatus;
use App\Models\Company;
use App\Models\FinancialYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinancialYear>
 */
class FinancialYearFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => '2026-27',
            'start_date' => '2026-04-01',
            'end_date' => '2027-03-31',
            'status' => FinancialYearStatus::OPEN,
            'is_current' => true,
            'is_closed' => false,
            'is_locked' => false,
        ];
    }
}
