<?php

namespace App\Services;

use App\Models\Item;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;

class MasterDataService extends BaseService
{
    public function toggleActive(Model $record, ?bool $active = null): Model
    {
        return $this->transaction(function () use ($record, $active): Model {
            $nextState = $active ?? ! (bool) $record->getAttribute('is_active');
            $record->update(['is_active' => $nextState]);

            return $record;
        });
    }

    public function generateNextItemCode(?int $companyId = null): string
    {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        if (! $resolvedCompanyId) {
            return 'ITM-0001';
        }

        $codes = Item::withoutGlobalScope('company')
            ->withTrashed()
            ->where('company_id', $resolvedCompanyId)
            ->where('code', 'like', 'ITM-%')
            ->pluck('code');

        $max = 0;
        foreach ($codes as $code) {
            if (preg_match('/-(\d+)$/', (string) $code, $matches) === 1) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return partyCode('ITM', $max + 1);
    }
}
