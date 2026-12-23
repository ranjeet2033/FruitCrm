<?php

namespace App\Services;

use App\Enums\CrateTransactionType;
use App\Models\Challan;
use App\Models\CrateChargeRule;
use App\Models\CrateStock;
use App\Models\CrateTransaction;
use App\Models\CrateType;
use App\Models\Party;
use App\Models\Sale;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CrateService extends BaseService
{
    /**
     * Record crates received from supplier/vehicle on an inward challan.
     *
     * @param  iterable<int, \App\Models\ChallanCrateEntry>  $crateEntries
     */
    public function receiveFromSupplier(Challan $challan, iterable $crateEntries = []): void
    {
        $this->transaction(function () use ($challan, $crateEntries): void {
            $this->reverseChallanCrates($challan);

            foreach ($crateEntries as $entry) {
                if ((float) $entry->qty_received <= 0) {
                    continue;
                }

                $this->recordTransaction([
                    'company_id' => $challan->company_id,
                    'branch_id' => $challan->branch_id,
                    'date' => $challan->date,
                    'party_id' => $entry->supplier_id,
                    'party_type' => 'supplier',
                    'crate_type_id' => $entry->crate_type_id,
                    'transaction_type' => CrateTransactionType::RECEIVE,
                    'received' => $entry->qty_received,
                    'vehicle_no' => $challan->vehicle?->number,
                    'ref_type' => Challan::class,
                    'ref_id' => $challan->id,
                    'remarks' => "Inward Challan {$challan->challan_no}",
                ]);
            }
        });
    }

    /**
     * Reverse crate transactions and own crate stock balances linked to an inward challan.
     */
    public function reverseChallanCrates(Challan $challan): void
    {
        $this->transaction(function () use ($challan): void {
            $existingTx = CrateTransaction::withoutGlobalScope('company')
                ->where('ref_type', Challan::class)
                ->where('ref_id', $challan->id)
                ->lockForUpdate()
                ->get();

            foreach ($existingTx as $tx) {
                $crateType = CrateType::withoutGlobalScope('company')->find($tx->crate_type_id);
                if ($crateType && $crateType->is_own && $tx->transaction_type === CrateTransactionType::RECEIVE) {
                    $stock = CrateStock::withoutGlobalScope('company')
                        ->where('company_id', $tx->company_id)
                        ->where('crate_type_id', $tx->crate_type_id)
                        ->lockForUpdate()
                        ->first();

                    if ($stock) {
                        $received = number_format((float) $tx->received, 3, '.', '');
                        $stock->update([
                            'in_godown_qty' => bcsub((string) $stock->in_godown_qty, $received, 3),
                            'with_parties_qty' => bcadd((string) $stock->with_parties_qty, $received, 3),
                        ]);
                    }
                }

                $tx->delete();
            }
        });
    }

    /**
     * Record crates issued to customer on a sale bill.
     *
     * @param  iterable<int, \App\Models\SaleCrateIssue>  $crateIssues
     */
    public function issueToCustomer(Sale $sale, iterable $crateIssues = []): void
    {
        $this->transaction(function () use ($sale, $crateIssues): void {
            $this->reverseSaleCrates($sale);

            foreach ($crateIssues as $issue) {
                if ((float) $issue->qty <= 0) {
                    continue;
                }

                $this->recordTransaction([
                    'company_id' => $sale->company_id,
                    'branch_id' => $sale->branch_id,
                    'date' => $sale->date,
                    'party_id' => $sale->customer_id,
                    'party_type' => 'customer',
                    'crate_type_id' => $issue->crate_type_id,
                    'transaction_type' => CrateTransactionType::ISSUE,
                    'issued' => $issue->qty,
                    'ref_type' => Sale::class,
                    'ref_id' => $sale->id,
                    'remarks' => "Sale Bill {$sale->bill_no}",
                ]);
            }
        });
    }

    /**
     * Reverse crate transactions and own crate stock balances linked to a sale bill.
     */
    public function reverseSaleCrates(Sale $sale): void
    {
        $this->transaction(function () use ($sale): void {
            $existingTx = CrateTransaction::withoutGlobalScope('company')
                ->where('ref_type', Sale::class)
                ->where('ref_id', $sale->id)
                ->lockForUpdate()
                ->get();

            foreach ($existingTx as $tx) {
                $crateType = CrateType::withoutGlobalScope('company')->find($tx->crate_type_id);
                if ($crateType && $crateType->is_own && $tx->transaction_type === CrateTransactionType::ISSUE) {
                    $stock = CrateStock::withoutGlobalScope('company')
                        ->where('company_id', $tx->company_id)
                        ->where('crate_type_id', $tx->crate_type_id)
                        ->lockForUpdate()
                        ->first();

                    if ($stock) {
                        $issued = number_format((float) $tx->issued, 3, '.', '');
                        $stock->update([
                            'in_godown_qty' => bcadd((string) $stock->in_godown_qty, $issued, 3),
                            'with_parties_qty' => bcsub((string) $stock->with_parties_qty, $issued, 3),
                        ]);
                    }
                }

                $tx->delete();
            }
        });
    }

    /**
     * Record a crate transaction (Quick In/Out, Issue, Receive, Return, Loss) and update own crate_stocks.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordTransaction(array $data): CrateTransaction
    {
        $companyId = (int) ($data['company_id'] ?? TenantContext::companyId());
        $branchId = isset($data['branch_id']) ? (int) $data['branch_id'] : TenantContext::branchId();

        return $this->transaction(function () use ($data, $companyId, $branchId): CrateTransaction {
            $date = $data['date'] ?? now()->toDateString();
            $fy = $this->assertPeriodOpen($date, $companyId, $branchId);
            $dateStr = $this->parseDate($date)->toDateString();

            $type = ($data['transaction_type'] ?? null) instanceof CrateTransactionType
                ? $data['transaction_type']
                : CrateTransactionType::from((string) ($data['transaction_type'] ?? 'issue'));

            $rawIssued = (float) ($data['issued'] ?? 0);
            $rawReceived = (float) ($data['received'] ?? 0);
            if ($rawIssued < 0 || $rawReceived < 0 || ($rawIssued <= 0 && $rawReceived <= 0)) {
                throw ValidationException::withMessages(['qty' => __('m10.invalid_crate_qty')]);
            }

            $issued = number_format($rawIssued, 3, '.', '');
            $received = number_format($rawReceived, 3, '.', '');

            $tx = CrateTransaction::withoutGlobalScope('company')->create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'financial_year_id' => $fy->id,
                'date' => $dateStr,
                'party_id' => ! empty($data['party_id']) ? (int) $data['party_id'] : null,
                'party_type' => (string) ($data['party_type'] ?? 'customer'),
                'crate_type_id' => (int) $data['crate_type_id'],
                'transaction_type' => $type,
                'issued' => $issued,
                'received' => $received,
                'unit_value' => number_format((float) ($data['unit_value'] ?? 0), 2, '.', ''),
                'charge_amount' => number_format((float) ($data['charge_amount'] ?? 0), 2, '.', ''),
                'is_lost_charged' => ! empty($data['is_lost_charged']),
                'vehicle_no' => $data['vehicle_no'] ?? null,
                'ref_type' => $data['ref_type'] ?? null,
                'ref_id' => $data['ref_id'] ?? null,
                'remarks' => $data['remarks'] ?? null,
            ]);

            $this->syncOwnCrateStock($companyId, $branchId, (int) $data['crate_type_id'], $type, $issued, $received);

            return $tx;
        });
    }

    public function returnToSupplier(
        int $supplierId,
        int $crateTypeId,
        float|int|string $qty,
        ?string $vehicleNo = null,
        ?string $date = null,
        ?string $remarks = null
    ): CrateTransaction {
        return $this->recordTransaction([
            'date' => $date ?? now()->toDateString(),
            'party_id' => $supplierId,
            'party_type' => 'supplier',
            'crate_type_id' => $crateTypeId,
            'transaction_type' => CrateTransactionType::RETURN_TO_SUPPLIER,
            'issued' => $qty,
            'vehicle_no' => $vehicleNo,
            'remarks' => $remarks ?: ('Returned to supplier' . ($vehicleNo ? " ({$vehicleNo})" : '')),
        ]);
    }

    public function recordOwnCrateStock(
        int $crateTypeId,
        float|int|string $qty,
        string $mode = 'purchase',
        ?string $date = null,
        ?string $remarks = null
    ): CrateTransaction {
        $type = $mode === 'loss' ? CrateTransactionType::OWN_LOSS : CrateTransactionType::OWN_PURCHASE;

        return $this->recordTransaction([
            'date' => $date ?? now()->toDateString(),
            'party_id' => null,
            'party_type' => 'own',
            'crate_type_id' => $crateTypeId,
            'transaction_type' => $type,
            'issued' => $type === CrateTransactionType::OWN_LOSS ? $qty : 0,
            'received' => $type === CrateTransactionType::OWN_PURCHASE ? $qty : 0,
            'remarks' => $remarks ?: $type->label(),
        ]);
    }

    /**
     * Charge lost/unreturned crate value to a party, post accounting voucher, and settle crate balance.
     */
    public function chargeLostCrates(
        int $partyId,
        int $crateTypeId,
        float|int|string $qty,
        ?string $date = null,
        ?string $remarks = null
    ): CrateTransaction {
        if ((float) $qty <= 0) {
            throw ValidationException::withMessages(['qty' => __('m10.invalid_crate_qty')]);
        }

        return $this->transaction(function () use ($partyId, $crateTypeId, $qty, $date, $remarks): CrateTransaction {
            $party = Party::query()->findOrFail($partyId);
            $crateType = CrateType::query()->findOrFail($crateTypeId);
            $txDate = $date ?? now()->toDateString();

            $rule = CrateChargeRule::query()
                ->where('is_active', true)
                ->where(fn ($q) => $q->where('crate_type_id', $crateTypeId)->orWhereNull('crate_type_id'))
                ->orderByDesc('crate_type_id')
                ->first();

            $unitValue = ($rule && (float) $rule->lost_charge_per_crate > 0)
                ? (string) $rule->lost_charge_per_crate
                : (string) $crateType->value_amount;

            if (bccomp($unitValue, '0.00', 2) <= 0) {
                throw ValidationException::withMessages(['crate_type_id' => __('m10.crate_value_missing')]);
            }

            $qtyDec = number_format((float) $qty, 3, '.', '');
            $chargeAmount = bcmul($qtyDec, number_format((float) $unitValue, 2, '.', ''), 2);

            $tx = $this->recordTransaction([
                'date' => $txDate,
                'party_id' => $partyId,
                'party_type' => $party->type->value === 'supplier' ? 'supplier' : 'customer',
                'crate_type_id' => $crateTypeId,
                'transaction_type' => CrateTransactionType::LOST_CHARGE,
                'received' => $qtyDec, // Settles the party's unreturned crate balance
                'unit_value' => $unitValue,
                'charge_amount' => $chargeAmount,
                'is_lost_charged' => true,
                'remarks' => $remarks ?: "Lost crate charge ({$qtyDec} x {$crateType->name})",
            ]);

            app(PostingService::class)->postCrateLostCharge($tx);

            return $tx;
        });
    }

    protected function syncOwnCrateStock(
        int $companyId,
        ?int $branchId,
        int $crateTypeId,
        CrateTransactionType $type,
        string $issued,
        string $received
    ): void {
        $crateType = CrateType::withoutGlobalScope('company')->find($crateTypeId);
        if (! $crateType || ! $crateType->is_own) {
            return;
        }

        $stock = CrateStock::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->where('crate_type_id', $crateTypeId)
            ->lockForUpdate()
            ->first();

        if (! $stock) {
            $stock = CrateStock::withoutGlobalScope('company')->create([
                'company_id' => $companyId,
                'crate_type_id' => $crateTypeId,
                'branch_id' => $branchId,
                'total_own_qty' => '0.000',
                'in_godown_qty' => '0.000',
                'with_parties_qty' => '0.000',
                'lost_damaged_qty' => '0.000',
            ]);
        }

        $allowNegative = (bool) $this->getSetting('crates.allow_negative', true, $companyId, $branchId);
        if (! $allowNegative && in_array($type, [CrateTransactionType::ISSUE, CrateTransactionType::OWN_LOSS], true)) {
            $projected = bcsub((string) $stock->in_godown_qty, $issued, 3);
            if (bccomp($projected, '0.000', 3) < 0) {
                throw ValidationException::withMessages([
                    'qty' => __('m10.negative_crate_stock_blocked', ['available' => number_format((float) $stock->in_godown_qty, 0)]),
                ]);
            }
        }

        match ($type) {
            CrateTransactionType::OWN_PURCHASE => $stock->update([
                'total_own_qty' => bcadd((string) $stock->total_own_qty, $received, 3),
                'in_godown_qty' => bcadd((string) $stock->in_godown_qty, $received, 3),
            ]),
            CrateTransactionType::OWN_LOSS => $stock->update([
                'in_godown_qty' => bcsub((string) $stock->in_godown_qty, $issued, 3),
                'lost_damaged_qty' => bcadd((string) $stock->lost_damaged_qty, $issued, 3),
            ]),
            CrateTransactionType::ISSUE => $stock->update([
                'in_godown_qty' => bcsub((string) $stock->in_godown_qty, $issued, 3),
                'with_parties_qty' => bcadd((string) $stock->with_parties_qty, $issued, 3),
            ]),
            CrateTransactionType::RECEIVE => $stock->update([
                'in_godown_qty' => bcadd((string) $stock->in_godown_qty, $received, 3),
                'with_parties_qty' => bcsub((string) $stock->with_parties_qty, $received, 3),
            ]),
            CrateTransactionType::LOST_CHARGE => $stock->update([
                'with_parties_qty' => bcsub((string) $stock->with_parties_qty, $received, 3),
                'lost_damaged_qty' => bcadd((string) $stock->lost_damaged_qty, $received, 3),
            ]),
            default => null,
        };
    }

    /**
     * Positive = party holds crates from mandi; negative = mandi holds supplier crates.
     */
    public function getPartyCrateBalance(int $partyId, ?int $companyId = null): float
    {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();

        $totals = CrateTransaction::withoutGlobalScope('company')
            ->where('company_id', $resolvedCompanyId)
            ->where('party_id', $partyId)
            ->selectRaw('COALESCE(SUM(issued), 0) as total_issued, COALESCE(SUM(received), 0) as total_received')
            ->first();

        return (float) bcsub(
            number_format((float) ($totals?->total_issued ?? 0), 3, '.', ''),
            number_format((float) ($totals?->total_received ?? 0), 3, '.', ''),
            3
        );
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getPartyCrateLedger(int $partyId, ?string $fromDate = null, ?string $toDate = null): Collection
    {
        $rows = CrateTransaction::query()
            ->with('crateType')
            ->where('party_id', $partyId)
            ->when($fromDate, fn ($q) => $q->whereDate('date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('date', '<=', $toDate))
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $running = '0.000';

        return $rows->map(function (CrateTransaction $tx) use (&$running): array {
            $running = bcadd($running, bcsub((string) $tx->issued, (string) $tx->received, 3), 3);

            return [
                'id' => $tx->id,
                'date' => $tx->date,
                'crate_type' => $tx->crateType?->name ?? '-',
                'type' => $tx->transaction_type?->label() ?? '-',
                'issued' => $tx->issued,
                'received' => $tx->received,
                'balance' => $running,
                'charge_amount' => $tx->charge_amount,
                'remarks' => $tx->remarks,
            ];
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getPartyBalancesWithAgeing(?string $partyType = null): Collection
    {
        $rows = CrateTransaction::query()
            ->join('parties', 'parties.id', '=', 'crate_transactions.party_id')
            ->whereNotNull('crate_transactions.party_id')
            ->when($partyType, fn ($q) => $q->where('crate_transactions.party_type', $partyType))
            ->selectRaw('crate_transactions.party_id, parties.name as party_name, parties.code as party_code, parties.mobile as party_mobile, SUM(crate_transactions.issued) as total_issued, SUM(crate_transactions.received) as total_received, MIN(CASE WHEN crate_transactions.issued > 0 THEN crate_transactions.date END) as oldest_issue_date')
            ->groupBy('crate_transactions.party_id', 'parties.name', 'parties.code', 'parties.mobile')
            ->get();

        return $rows->map(function ($r): array {
            $bal = bcsub(
                number_format((float) $r->total_issued, 3, '.', ''),
                number_format((float) $r->total_received, 3, '.', ''),
                3
            );
            $ageDays = $r->oldest_issue_date
                ? max(0, (int) Carbon::parse($r->oldest_issue_date)->startOfDay()->diffInDays(now()->startOfDay(), false))
                : 0;

            return [
                'party_id' => (int) $r->party_id,
                'party_name' => $r->party_name,
                'party_code' => $r->party_code,
                'party_mobile' => $r->party_mobile,
                'issued' => $r->total_issued,
                'received' => $r->total_received,
                'balance' => (float) $bal,
                'age_days' => $ageDays,
            ];
        })->filter(fn (array $r): bool => abs($r['balance']) > 0.0001)->values();
    }

    public function getWhatsAppShareLink(int $partyId): string
    {
        $party = Party::query()->findOrFail($partyId);
        $balance = $this->getPartyCrateBalance($partyId);
        $mobile = preg_replace('/\D+/', '', (string) ($party->whatsapp_no ?: $party->mobile));
        $msg = "Namaste {$party->name}, your current Crate Balance is " . number_format($balance, 0) . ' crates.';

        return 'https://wa.me/' . $mobile . '?text=' . rawurlencode($msg);
    }
}
