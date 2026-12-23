<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\DocumentType;
use App\Enums\FollowupStatus;
use App\Enums\PartyType;
use App\Enums\ReceiptMode;
use App\Enums\RiskRating;
use App\Enums\SaleStatus;
use App\Models\BadDebtWriteOff;
use App\Models\CollectionTarget;
use App\Models\Followup;
use App\Models\Party;
use App\Models\Receipt;
use App\Models\ReceiptAllocation;
use App\Models\Sale;
use App\Models\UgrahiSchedule;
use App\Support\NumberSeries;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CollectionService extends BaseService
{
    /**
     * Outstanding bills for a customer ordered oldest first.
     *
     * @return Collection<int, Sale>
     */
    public function getOutstandingBills(int $partyId): Collection
    {
        return Sale::query()
            ->where('customer_id', $partyId)
            ->where('status', SaleStatus::ACTIVE)
            ->whereColumn('total', '>', 'paid_amount')
            ->orderBy('date')
            ->orderBy('id')
            ->get();
    }

    /**
     * Compute oldest-first bill-wise allocation for a given receipt amount.
     *
     * @return list<array{sale_id: ?int, bill_no: string, bill_date: string, pending: string, allocated: string}>
     */
    public function autoAllocate(int $partyId, float|int|string $amount): array
    {
        $remaining = number_format((float) $amount, 2, '.', '');
        $allocations = [];

        foreach ($this->getOutstandingBills($partyId) as $bill) {
            $pending = bcsub((string) $bill->total, (string) $bill->paid_amount, 2);
            if (bccomp($pending, '0.00', 2) <= 0) {
                continue;
            }

            $alloc = bccomp($remaining, $pending, 2) >= 0 ? $pending : $remaining;
            if (bccomp($alloc, '0.00', 2) <= 0) {
                $alloc = '0.00';
            }

            $allocations[] = [
                'sale_id' => $bill->id,
                'bill_no' => $bill->bill_no,
                'bill_date' => dmy($bill->date),
                'pending' => $pending,
                'allocated' => $alloc,
            ];

            $remaining = bcsub($remaining, $alloc, 2);
        }

        return $allocations;
    }

    /**
     * Create a receipt, allocate oldest-first (or custom), update Sales paid_amount & UgrahiSchedule,
     * and post accounting voucher atomically.
     *
     * @param  array<string, mixed>  $header
     * @param  list<array{sale_id: ?int, amount: float|int|string}>|null  $allocations
     */
    public function createReceipt(array $header, ?array $allocations = null): Receipt
    {
        $companyId = (int) ($header['company_id'] ?? TenantContext::companyId());
        $branchId = isset($header['branch_id']) ? (int) $header['branch_id'] : TenantContext::branchId();
        $partyId = (int) ($header['party_id'] ?? 0);

        if ($companyId <= 0 || $partyId <= 0) {
            throw ValidationException::withMessages(['party_id' => __('m11.party_required')]);
        }

        $amount = number_format((float) ($header['amount'] ?? 0), 2, '.', '');
        if (bccomp($amount, '0.00', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => __('m11.amount_positive')]);
        }

        return $this->transaction(function () use ($header, $allocations, $companyId, $branchId, $partyId, $amount): Receipt {
            $date = $header['date'] ?? now()->toDateString();
            $fy = $this->assertPeriodOpen($date, $companyId, $branchId);
            $dateStr = $this->parseDate($date)->toDateString();

            $mode = ($header['mode'] ?? null) instanceof ReceiptMode
                ? $header['mode']
                : ReceiptMode::tryFrom((string) ($header['mode'] ?? 'cash')) ?? ReceiptMode::CASH;

            $receiptNo = ! empty($header['receipt_no'])
                ? (string) $header['receipt_no']
                : NumberSeries::next(DocumentType::RECEIPT, $companyId, $branchId, $fy->id);

            if (Receipt::withoutGlobalScope('company')->where('company_id', $companyId)->where('receipt_no', $receiptNo)->exists()) {
                throw ValidationException::withMessages(['receipt_no' => __('m11.duplicate_receipt_no', ['no' => $receiptNo])]);
            }

            $receipt = Receipt::withoutGlobalScope('company')->create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'financial_year_id' => $fy->id,
                'receipt_no' => $receiptNo,
                'date' => $dateStr,
                'party_id' => $partyId,
                'mode' => $mode,
                'amount' => $amount,
                'ref_no' => $header['ref_no'] ?? null,
                'collected_by' => $header['collected_by'] ?? auth()->id(),
                'gps_lat' => $header['gps_lat'] ?? null,
                'gps_lng' => $header['gps_lng'] ?? null,
                'remarks' => $header['remarks'] ?? null,
            ]);

            $resolvedAllocs = $allocations;
            if ($resolvedAllocs === null) {
                $auto = $this->autoAllocate($partyId, $amount);
                $resolvedAllocs = array_map(fn (array $a): array => [
                    'sale_id' => $a['sale_id'],
                    'amount' => $a['allocated'],
                ], $auto);
            }

            $allocatedTotal = '0.00';
            foreach ($resolvedAllocs as $alloc) {
                $rawAlloc = (float) ($alloc['amount'] ?? 0);
                if ($rawAlloc < 0) {
                    throw ValidationException::withMessages(['allocations' => __('m11.negative_allocation_blocked')]);
                }
                $allocAmt = number_format($rawAlloc, 2, '.', '');
                if (bccomp($allocAmt, '0.00', 2) <= 0) {
                    continue;
                }

                $saleId = ! empty($alloc['sale_id']) ? (int) $alloc['sale_id'] : null;
                if ($saleId) {
                    $sale = Sale::withoutGlobalScope('company')
                        ->where('company_id', $companyId)
                        ->lockForUpdate()
                        ->findOrFail($saleId);
                    $pending = bcsub((string) $sale->total, (string) $sale->paid_amount, 2);
                    if (bccomp($allocAmt, $pending, 2) > 0) {
                        throw ValidationException::withMessages([
                            'allocations' => __('m11.bill_over_allocation_blocked', ['bill' => $sale->bill_no]),
                        ]);
                    }
                    $sale->update([
                        'paid_amount' => bcadd((string) $sale->paid_amount, $allocAmt, 2),
                    ]);
                }

                ReceiptAllocation::withoutGlobalScope('company')->create([
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'receipt_id' => $receipt->id,
                    'sale_id' => $saleId,
                    'amount' => $allocAmt,
                ]);

                $allocatedTotal = bcadd($allocatedTotal, $allocAmt, 2);
            }

            if (bccomp($allocatedTotal, $amount, 2) > 0) {
                throw ValidationException::withMessages(['allocations' => __('m11.over_allocation_blocked')]);
            }

            // Any remainder goes as On-Account allocation (sale_id = null)
            $onAccount = bcsub($amount, $allocatedTotal, 2);
            if (bccomp($onAccount, '0.00', 2) > 0) {
                ReceiptAllocation::withoutGlobalScope('company')->create([
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'receipt_id' => $receipt->id,
                    'sale_id' => null,
                    'amount' => $onAccount,
                ]);
            }

            // Update Ugrahi Schedule
            $party = Party::withoutGlobalScope('company')->find($partyId);
            $cycleDays = max(1, (int) ($party?->collection_cycle_days ?? 7));
            UgrahiSchedule::withoutGlobalScope('company')->updateOrCreate(
                ['company_id' => $companyId, 'party_id' => $partyId],
                [
                    'branch_id' => $branchId,
                    'cycle_days' => $cycleDays,
                    'last_collection_date' => $dateStr,
                    'next_due_date' => Carbon::parse($dateStr)->addDays($cycleDays)->toDateString(),
                ]
            );

            $voucher = app(PostingService::class)->postReceipt($receipt);
            if ($voucher) {
                $receipt->update(['voucher_id' => $voucher->id]);
            }

            return $receipt->fresh(['party', 'allocations.sale', 'voucher']);
        });
    }

    /**
     * Cancel a receipt, reversing bill allocations and its accounting voucher.
     */
    public function cancelReceipt(Receipt $receipt, string $reason = 'Cancelled'): void
    {
        $this->transaction(function () use ($receipt, $reason): void {
            $locked = Receipt::withoutGlobalScope('company')
                ->with('allocations')
                ->lockForUpdate()
                ->findOrFail($receipt->id);

            $this->assertPeriodOpen($locked->date, $locked->company_id, $locked->branch_id);

            foreach ($locked->allocations as $alloc) {
                if ($alloc->sale_id) {
                    $sale = Sale::withoutGlobalScope('company')->lockForUpdate()->find($alloc->sale_id);
                    if ($sale) {
                        $newPaid = bcsub((string) $sale->paid_amount, (string) $alloc->amount, 2);
                        $sale->update([
                            'paid_amount' => bccomp($newPaid, '0.00', 2) < 0 ? '0.00' : $newPaid,
                        ]);
                    }
                }
                $alloc->delete();
            }

            app(PostingService::class)->cancelSourceVouchers($locked, $reason);
            if ($locked->voucher_id) {
                $voucher = \App\Models\Voucher::withoutGlobalScope('company')->find($locked->voucher_id);
                if ($voucher && $voucher->status === \App\Enums\VoucherStatus::POSTED) {
                    app(PostingService::class)->cancelVoucher($voucher, $reason);
                }
            }

            $this->logActivity($locked, "Cancelled receipt {$locked->receipt_no}", ['reason' => $reason], 'cancelled');
            $locked->delete();
        });
    }

    /**
     * Ugrahi Register by cycle / area / salesman.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function ugrahiRegister(int $cycleDays, string $fromDate, string $toDate, ?int $areaId = null, ?int $salesmanId = null): Collection
    {
        $customers = Party::query()
            ->with(['area.route', 'defaultSalesman'])
            ->whereIn('type', [PartyType::CUSTOMER->value, PartyType::BOTH->value])
            ->where('is_active', true)
            ->when($cycleDays > 0, fn ($q) => $q->where(fn ($sq) => $sq->where('collection_cycle_days', $cycleDays)->orWhereNull('collection_cycle_days')))
            ->when($areaId, fn ($q) => $q->where('area_id', $areaId))
            ->when($salesmanId, fn ($q) => $q->where('default_salesman_id', $salesmanId))
            ->orderBy('name')
            ->get();

        return $customers->map(function (Party $c) use ($fromDate, $toDate): array {
            $cycleBills = Sale::query()
                ->where('customer_id', $c->id)
                ->where('status', SaleStatus::ACTIVE)
                ->whereDate('date', '>=', $fromDate)
                ->whereDate('date', '<=', $toDate)
                ->sum('total');

            $collected = Receipt::query()
                ->where('party_id', $c->id)
                ->whereDate('date', '>=', $fromDate)
                ->whereDate('date', '<=', $toDate)
                ->sum('amount');

            $totalUnpaid = Sale::query()
                ->where('customer_id', $c->id)
                ->where('status', SaleStatus::ACTIVE)
                ->selectRaw('COALESCE(SUM(total - paid_amount), 0) as due')
                ->value('due');

            return [
                'party_id' => $c->id,
                'code' => $c->code,
                'name' => $c->localizedName(),
                'area' => $c->area?->name ?? '-',
                'route' => $c->area?->route?->name ?? '-',
                'salesman' => $c->defaultSalesman?->name ?? '-',
                'cycle_bills' => number_format((float) $cycleBills, 2, '.', ''),
                'collected' => number_format((float) $collected, 2, '.', ''),
                'balance' => number_format((float) $totalUnpaid, 2, '.', ''),
            ];
        });
    }

    /**
     * Overdue ageing buckets: 0-7, 8-15, 16-30, 30+ days.
     *
     * @return array<string, array{bucket: string, color: string, amount: string, count: int}>
     */
    public function overdueAgeing(): array
    {
        $bills = Sale::query()
            ->where('status', SaleStatus::ACTIVE)
            ->whereColumn('total', '>', 'paid_amount')
            ->get();

        $buckets = [
            '0-7' => ['bucket' => '0-7', 'color' => 'emerald', 'amount' => '0.00', 'count' => 0],
            '8-15' => ['bucket' => '8-15', 'color' => 'amber', 'amount' => '0.00', 'count' => 0],
            '16-30' => ['bucket' => '16-30', 'color' => 'orange', 'amount' => '0.00', 'count' => 0],
            '30+' => ['bucket' => '30+', 'color' => 'rose', 'amount' => '0.00', 'count' => 0],
        ];

        $today = now()->startOfDay();
        foreach ($bills as $b) {
            $days = max(0, (int) $b->date->startOfDay()->diffInDays($today, false));
            $key = match (true) {
                $days <= 7 => '0-7',
                $days <= 15 => '8-15',
                $days <= 30 => '16-30',
                default => '30+',
            };
            $due = bcsub((string) $b->total, (string) $b->paid_amount, 2);
            $buckets[$key]['amount'] = bcadd($buckets[$key]['amount'], $due, 2);
            $buckets[$key]['count']++;
        }

        return $buckets;
    }

    /**
     * Customers with NO active purchase in the last $days days.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function absentCustomers(int $days = 7, ?Carbon $asOf = null): Collection
    {
        $ref = ($asOf ?? now())->copy()->startOfDay();
        $cutoff = $ref->copy()->subDays($days)->toDateString();

        $customers = Party::query()
            ->whereIn('type', [PartyType::CUSTOMER->value, PartyType::BOTH->value])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return $customers->map(function (Party $c) use ($ref, $cutoff): ?array {
            $lastSaleDate = Sale::query()
                ->where('customer_id', $c->id)
                ->where('status', SaleStatus::ACTIVE)
                ->max('date');

            if ($lastSaleDate !== null && $lastSaleDate > $cutoff) {
                return null;
            }

            $absentDays = $lastSaleDate
                ? (int) Carbon::parse($lastSaleDate)->startOfDay()->diffInDays($ref, false)
                : null;

            $due = Sale::query()
                ->where('customer_id', $c->id)
                ->where('status', SaleStatus::ACTIVE)
                ->selectRaw('COALESCE(SUM(total - paid_amount), 0) as due')
                ->value('due');

            return [
                'party_id' => $c->id,
                'code' => $c->code,
                'name' => $c->localizedName(),
                'mobile' => $c->mobile,
                'last_sale_date' => $lastSaleDate ? dmy($lastSaleDate) : 'Never',
                'absent_days' => $absentDays,
                'due' => number_format((float) $due, 2, '.', ''),
            ];
        })->filter()->values();
    }

    public function suggestRiskRating(int $partyId): RiskRating
    {
        $unpaid = Sale::query()
            ->where('customer_id', $partyId)
            ->where('status', SaleStatus::ACTIVE)
            ->whereColumn('total', '>', 'paid_amount')
            ->min('date');

        if (! $unpaid) {
            return RiskRating::A;
        }

        $delay = max(0, (int) Carbon::parse($unpaid)->startOfDay()->diffInDays(now()->startOfDay(), false));

        return match (true) {
            $delay <= 7 => RiskRating::A,
            $delay <= 20 => RiskRating::B,
            default => RiskRating::C,
        };
    }

    public function requestBadDebtWriteOff(int $partyId, float|int|string $amount, string $reason, ?string $date = null): BadDebtWriteOff
    {
        $companyId = TenantContext::companyId();
        $branchId = TenantContext::branchId();
        $txDate = $date ?? now()->toDateString();
        $fy = $this->assertPeriodOpen($txDate, $companyId, $branchId);

        return BadDebtWriteOff::withoutGlobalScope('company')->create([
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'financial_year_id' => $fy->id,
            'write_off_no' => 'BD-' . strtoupper(substr(md5((string) microtime(true)), 0, 6)),
            'date' => $this->parseDate($txDate)->toDateString(),
            'party_id' => $partyId,
            'amount' => number_format((float) $amount, 2, '.', ''),
            'reason' => $reason,
            'approval_status' => ApprovalStatus::PENDING,
        ]);
    }

    public function approveBadDebtWriteOff(BadDebtWriteOff $writeOff): BadDebtWriteOff
    {
        return $this->transaction(function () use ($writeOff): BadDebtWriteOff {
            $locked = BadDebtWriteOff::withoutGlobalScope('company')->lockForUpdate()->findOrFail($writeOff->id);
            if ($locked->approval_status === ApprovalStatus::APPROVED) {
                return $locked;
            }

            $voucher = app(PostingService::class)->postBadDebtWriteOff($locked);
            $locked->update([
                'approval_status' => ApprovalStatus::APPROVED,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'voucher_id' => $voucher?->id,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Collection Agent mobile view: customers ONLY in areas assigned to $userId, sorted by route.
     *
     * @return Collection<int, Party>
     */
    public function agentCustomers(int $userId): Collection
    {
        $areaIds = \Illuminate\Support\Facades\DB::table('area_user')
            ->where('user_id', $userId)
            ->pluck('area_id')
            ->all();

        if ($areaIds === []) {
            return collect();
        }

        return Party::query()
            ->with(['area.route'])
            ->whereIn('parties.area_id', $areaIds)
            ->whereIn('parties.type', [PartyType::CUSTOMER->value, PartyType::BOTH->value])
            ->where('parties.is_active', true)
            ->leftJoin('areas', 'areas.id', '=', 'parties.area_id')
            ->orderBy('areas.route_id')
            ->orderBy('parties.name')
            ->select('parties.*')
            ->get();
    }
}
