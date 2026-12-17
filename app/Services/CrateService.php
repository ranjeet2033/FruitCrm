<?php

namespace App\Services;

use App\Models\Challan;
use App\Models\ChallanCrateEntry;

class CrateService extends BaseService
{
    /**
     * Stub for M09 Crates module: record crates received from supplier/vehicle on inward challan.
     *
     * @param  iterable<int, ChallanCrateEntry>  $crateEntries
     */
    public function receiveFromSupplier(Challan $challan, iterable $crateEntries = []): void
    {
        $summary = [];
        foreach ($crateEntries as $entry) {
            if ((float) $entry->qty_received <= 0) {
                continue;
            }
            $summary[] = [
                'crate_type_id' => $entry->crate_type_id,
                'supplier_id' => $entry->supplier_id,
                'qty_received' => $entry->qty_received,
            ];
        }

        if ($summary === []) {
            return;
        }

        $this->logActivity($challan, 'Crates received on challan ' . $challan->challan_no, [
            'challan_no' => $challan->challan_no,
            'entries' => $summary,
        ], 'crates_received');
    }
}
