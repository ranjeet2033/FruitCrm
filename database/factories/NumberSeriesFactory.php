<?php

namespace Database\Factories;

use App\Enums\DocumentType;
use App\Models\Company;
use App\Models\NumberSeries;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NumberSeries>
 */
class NumberSeriesFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'branch_id' => null,
            'doc_type' => DocumentType::SALE,
            'prefix' => 'SL-',
            'next_no' => 1,
            'padding' => 4,
            'reset_yearly' => true,
            'is_active' => true,
        ];
    }
}
