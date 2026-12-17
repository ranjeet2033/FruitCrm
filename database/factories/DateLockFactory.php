<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\DateLock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DateLock>
 */
class DateLockFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'branch_id' => null,
            'lock_date' => now()->toDateString(),
            'locked_till_date' => now()->toDateString(),
            'is_locked' => true,
            'reason' => 'Locked by administrator',
        ];
    }
}
