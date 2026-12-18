<?php

namespace App\Services;

use App\Enums\ChargeAppliesTo;
use App\Enums\ChargeBasis;
use App\Models\ChargeMaster;
use Illuminate\Support\Collection;

class ChargeService extends BaseService
{
    public function calculate(
        ChargeBasis|string $basis,
        float|int|string $rate,
        float|int|string $qty = 0,
        float|int|string $weight = 0,
        float|int|string $amount = 0
    ): string {
        $resolved = $basis instanceof ChargeBasis ? $basis : ChargeBasis::from($basis);
        $r = number_format((float) $rate, 2, '.', '');
        $q = number_format((float) $qty, 3, '.', '');
        $w = number_format((float) $weight, 3, '.', '');
        $a = number_format((float) $amount, 2, '.', '');

        return match ($resolved) {
            ChargeBasis::PER_CRATE => bcmul($q, $r, 2),
            ChargeBasis::PER_KG => bcmul($w, $r, 2),
            ChargeBasis::PERCENT_OF_AMOUNT => bcmul($a, bcdiv($r, '100', 6), 2),
            ChargeBasis::FIXED => $r,
        };
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function computeDefaultCharges(
        ChargeAppliesTo $appliesTo,
        float|int|string $qty = 0,
        float|int|string $weight = 0,
        float|int|string $amount = 0
    ): Collection {
        $masters = ChargeMaster::query()
            ->where('is_active', true)
            ->whereIn('applies_to', [$appliesTo->value, ChargeAppliesTo::BOTH->value])
            ->where('default_on', true)
            ->orderBy('id')
            ->get();

        return $masters->map(fn (ChargeMaster $cm): array => [
            'charge_id' => $cm->id,
            'name' => $cm->localizedName(),
            'basis' => $cm->basis->value,
            'rate' => (string) $cm->value,
            'amount' => $this->calculate($cm->basis, $cm->value, $qty, $weight, $amount),
        ]);
    }
}
