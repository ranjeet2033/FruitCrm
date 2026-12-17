<?php

namespace Database\Factories;

use App\Enums\LotStatus;
use App\Enums\PurchaseMode;
use App\Models\Challan;
use App\Models\ChallanLine;
use App\Models\Company;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Party;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lot>
 */
class LotFactory extends Factory
{
    protected $model = Lot::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'lot_no' => 'LOT-' . str_pad((string) $this->faker->unique()->numberBetween(1, 99999), 4, '0', STR_PAD_LEFT),
            'challan_id' => Challan::factory(),
            'challan_line_id' => ChallanLine::factory(),
            'supplier_id' => Party::factory(),
            'item_id' => Item::factory(),
            'in_qty' => '10.000',
            'in_weight' => '200.000',
            'sold_qty' => '0.000',
            'sold_weight' => '0.000',
            'wastage_qty' => '0.000',
            'wastage_weight' => '0.000',
            'balance_qty' => '10.000',
            'balance_weight' => '200.000',
            'purchase_mode' => PurchaseMode::COMMISSION,
            'cost_rate' => '0.00',
            'cost_amount' => '0.00',
            'status' => LotStatus::OPEN,
            'lot_date' => now()->toDateString(),
        ];
    }
}
