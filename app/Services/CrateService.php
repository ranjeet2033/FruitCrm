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

    /**
     * Stub for M09 Crates module: record crates issued to customer on a sale bill.
     *
     * @param  iterable<int, \App\Models\SaleCrateIssue>  $crateIssues
     */
    public function issueToCustomer(\App\Models\Sale $sale, iterable $crateIssues = []): void
    {
        $summary = [];
        foreach ($crateIssues as $issue) {
            if ((float) $issue->qty <= 0) {
                continue;
            }
            $summary[] = [
                'crate_type_id' => $issue->crate_type_id,
                'qty' => $issue->qty,
            ];
        }

        if ($summary === []) {
            return;
        }

        $this->logActivity($sale, 'Crates issued on sale ' . $sale->bill_no, [
            'bill_no' => $sale->bill_no,
            'customer_id' => $sale->customer_id,
            'entries' => $summary,
        ], 'crates_issued');
    }
}
