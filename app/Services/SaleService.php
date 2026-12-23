<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\LotStatus;
use App\Enums\PaymentMode;
use App\Enums\SaleStatus;
use App\Models\Account;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Party;
use App\Models\Sale;
use App\Models\SaleCharge;
use App\Models\SaleCrateIssue;
use App\Models\SaleLine;
use App\Models\SalePayment;
use App\Models\StockLedger;
use App\Support\NumberSeries;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class SaleService extends BaseService
{
    /**
     * Save, hold, or edit a Sale Bill atomically inside DB::transaction with pessimistic lot locking.
     *
     * @param  array<string, mixed>  $header
     * @param  list<array<string, mixed>>  $lines
     * @param  list<array{charge_id: int, amount: float|int|string}>  $charges
     * @param  list<array{mode: string, amount: float|int|string, ref_no?: string|null}>  $payments
     * @param  list<array{crate_type_id: int, qty: float|int|string}>  $crateIssues
     */
    public function saveSale(
        array $header,
        array $lines,
        array $charges = [],
        array $payments = [],
        array $crateIssues = [],
        bool $hold = false,
        ?Sale $existing = null
    ): Sale {
        $companyId = (int) ($header['company_id'] ?? $existing?->company_id ?? TenantContext::companyId());
        $branchId = isset($header['branch_id']) ? (int) $header['branch_id'] : ($existing?->branch_id ?? TenantContext::branchId());

        if ($companyId <= 0) {
            throw ValidationException::withMessages(['company_id' => __('m03.company_required')]);
        }

        $validLines = array_values(array_filter(
            $lines,
            fn (array $l): bool => ! empty($l['item_id']) && ((float) ($l['qty'] ?? 0) > 0 || (float) ($l['weight'] ?? 0) > 0)
        ));

        if ($validLines === []) {
            throw ValidationException::withMessages(['lines' => __('m06.at_least_one_line')]);
        }

        if ((float) ($header['discount'] ?? 0) < 0 || (float) ($header['paid_amount'] ?? 0) < 0) {
            throw ValidationException::withMessages(['discount' => __('m06.negative_amounts_not_allowed')]);
        }

        foreach ($lines as $idx => $l) {
            if (empty($l['item_id'])) {
                continue;
            }
            $q = (float) ($l['qty'] ?? 0);
            $w = (float) ($l['weight'] ?? 0);
            $r = (float) ($l['rate'] ?? 0);
            if ($q < 0 || $w < 0 || $r < 0 || (! $hold && $r <= 0)) {
                throw ValidationException::withMessages([
                    "lines.{$idx}.rate" => __('m06.invalid_line_values', ['line' => $idx + 1]),
                ]);
            }
        }

        foreach ($charges as $cIdx => $ch) {
            if (! empty($ch['charge_id']) && (float) ($ch['amount'] ?? 0) < 0) {
                throw ValidationException::withMessages(["charges.{$cIdx}.amount" => __('m06.negative_amounts_not_allowed')]);
            }
        }

        foreach ($payments as $pIdx => $pmt) {
            if ((float) ($pmt['amount'] ?? 0) < 0) {
                throw ValidationException::withMessages(["payments.{$pIdx}.amount" => __('m06.negative_amounts_not_allowed')]);
            }
        }

        foreach ($crateIssues as $ciIdx => $ci) {
            if (! empty($ci['crate_type_id']) && (float) ($ci['qty'] ?? 0) < 0) {
                throw ValidationException::withMessages(["crateIssues.{$ciIdx}.qty" => __('m06.negative_amounts_not_allowed')]);
            }
        }

        return $this->transaction(function () use (
            $header,
            $validLines,
            $charges,
            $payments,
            $crateIssues,
            $hold,
            $existing,
            $companyId,
            $branchId
        ): Sale {
            $date = $header['date'] ?? now()->toDateString();
            $fy = $this->assertPeriodOpen($date, $companyId, $branchId);
            $saleDate = $this->parseDate($date)->toDateString();

            // Customer blocked / overdue / credit limit checks
            $customer = null;
            if (! empty($header['customer_id'])) {
                $customer = Party::withoutGlobalScope('company')->findOrFail((int) $header['customer_id']);
                if ($customer->is_blocked) {
                    throw ValidationException::withMessages([
                        'customer_id' => __('m06.customer_blocked', [
                            'name' => $customer->name,
                            'reason' => $customer->blocked_reason ?: '-',
                        ]),
                    ]);
                }

                $overdueDays = (int) $this->getSetting('sales.overdue_block_days', 0, $companyId, $branchId);
                if (! $hold && $overdueDays > 0) {
                    $cutoff = now()->subDays($overdueDays)->toDateString();
                    $hasOverdue = Sale::withoutGlobalScope('company')
                        ->where('company_id', $companyId)
                        ->where('customer_id', $customer->id)
                        ->where('status', SaleStatus::ACTIVE)
                        ->whereColumn('total', '>', 'paid_amount')
                        ->whereDate('date', '<=', $cutoff)
                        ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                        ->exists();

                    if ($hasOverdue) {
                        $overrideReason = trim((string) ($header['owner_override_reason'] ?? ''));
                        if ($overrideReason !== '' && auth()->user()?->hasRole('Owner')) {
                            $this->logActivity($customer, 'Overdue credit hold overridden by Owner: ' . $overrideReason, [
                                'customer_id' => $customer->id,
                                'reason' => $overrideReason,
                            ], 'overdue_override');
                        } else {
                            throw ValidationException::withMessages([
                                'customer_id' => __('m06.customer_overdue_blocked', ['days' => $overdueDays]),
                            ]);
                        }
                    }
                }
            }

            // Validate items active
            $itemIds = collect($validLines)->pluck('item_id')->unique()->values()->all();
            $itemsMap = Item::withoutGlobalScope('company')
                ->where('company_id', $companyId)
                ->whereIn('id', $itemIds)
                ->get()
                ->keyBy('id');

            foreach ($validLines as $idx => $line) {
                $item = $itemsMap->get((int) $line['item_id']);
                if (! $item || ! $item->is_active) {
                    throw ValidationException::withMessages([
                        "lines.{$idx}.item_id" => __('m06.inactive_item_blocked'),
                    ]);
                }
            }

            // If editing an existing sale: reverse old stock & vouchers first before locking new lots
            if ($existing) {
                $existing = Sale::withoutGlobalScope('company')
                    ->with('lines')
                    ->lockForUpdate()
                    ->findOrFail($existing->id);

                if ($existing->status === SaleStatus::CANCELLED) {
                    throw ValidationException::withMessages([
                        'sale' => __('m06.cannot_edit_cancelled_sale', ['no' => $existing->bill_no]),
                    ]);
                }

                $this->assertPeriodOpen($existing->date, $companyId, $branchId);

                if ($existing->status === SaleStatus::ACTIVE) {
                    $this->reverseSaleStockAndVouchers($existing, 'Sale ' . $existing->bill_no . ' edited');
                    $this->flagFinalizedPattisForRevision($existing);
                }

                $existing->lines()->delete();
                $existing->charges()->delete();
                $existing->payments()->delete();
                $existing->crateIssues()->delete();
            }

            // Lock all referenced lots in deterministic order to prevent concurrent oversell
            $lotIds = collect($validLines)->pluck('lot_id')->filter()->unique()->sort()->values()->all();
            $lockedLots = $lotIds !== []
                ? Lot::withoutGlobalScope('company')->whereIn('id', $lotIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id')
                : collect();

            $subTotal = '0.00';
            $computedLines = [];

            foreach ($validLines as $idx => $line) {
                $qty = $this->dec($line['qty'] ?? 0, 3);
                $weight = $this->dec($line['weight'] ?? 0, 3);
                $rate = $this->dec($line['rate'] ?? 0, 2);
                $basis = bccomp($weight, '0.000', 3) > 0 ? $weight : $qty;
                $amount = bcmul($basis, $rate, 2);
                $isReturn = ! empty($line['is_return']);

                $subTotal = $isReturn
                    ? bcsub($subTotal, $amount, 2)
                    : bcadd($subTotal, $amount, 2);

                $lotId = ! empty($line['lot_id']) ? (int) $line['lot_id'] : null;
                $lot = $lotId ? $lockedLots->get($lotId) : null;

                $computedLines[] = [
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'line_no' => $idx + 1,
                    'lot_id' => $lotId,
                    'supplier_id' => $line['supplier_id'] ?? $lot?->supplier_id,
                    'item_id' => (int) $line['item_id'],
                    'grade_id' => ! empty($line['grade_id']) ? (int) $line['grade_id'] : $lot?->grade_id,
                    'qty' => $qty,
                    'weight' => $weight,
                    'rate' => $rate,
                    'amount' => $amount,
                    'is_return' => $isReturn,
                    'return_against_sale_id' => ! empty($line['return_against_sale_id']) ? (int) $line['return_against_sale_id'] : null,
                ];
            }

            $extraChargesTotal = '0.00';
            foreach ($charges as $ch) {
                if (empty($ch['charge_id']) || (float) ($ch['amount'] ?? 0) <= 0) {
                    continue;
                }
                $extraChargesTotal = bcadd($extraChargesTotal, $this->dec($ch['amount'], 2), 2);
            }

            $discount = $this->dec($header['discount'] ?? 0, 2);
            $roundOff = $this->dec($header['round_off'] ?? 0, 2);
            $total = bcadd(bcsub(bcadd($subTotal, $extraChargesTotal, 2), $discount, 2), $roundOff, 2);

            $paymentMode = ($header['payment_mode'] ?? null) instanceof PaymentMode
                ? $header['payment_mode']
                : PaymentMode::tryFrom((string) ($header['payment_mode'] ?? 'credit')) ?? PaymentMode::CREDIT;

            $paidAmount = '0.00';
            if ($payments !== []) {
                foreach ($payments as $p) {
                    if ((float) ($p['amount'] ?? 0) > 0) {
                        $paidAmount = bcadd($paidAmount, $this->dec($p['amount'], 2), 2);
                    }
                }
            } elseif (isset($header['paid_amount']) && (float) $header['paid_amount'] > 0) {
                $paidAmount = $this->dec($header['paid_amount'], 2);
            } elseif (in_array($paymentMode, [PaymentMode::CASH, PaymentMode::UPI], true) && bccomp($total, '0.00', 2) > 0) {
                $paidAmount = $total;
            }

            // Credit limit check (warn vs block per setting)
            if (! $hold && $customer && (float) $customer->credit_limit > 0) {
                $creditAction = (string) $this->getSetting('sales.credit_limit_action', 'warn', $companyId, $branchId);
                $unpaidOnBill = bcsub($total, $paidAmount, 2);
                if (bccomp($unpaidOnBill, '0.00', 2) > 0 && $creditAction === 'block') {
                    $snap = $this->getCustomerSnapshot($customer->id, $companyId);
                    $projected = bcadd($snap['outstanding_signed'], $unpaidOnBill, 2);
                    if (bccomp($projected, number_format((float) $customer->credit_limit, 2, '.', ''), 2) > 0) {
                        throw ValidationException::withMessages([
                            'customer_id' => __('m06.credit_limit_exceeded_block', [
                                'limit' => money($customer->credit_limit),
                                'projected' => money($projected),
                            ]),
                        ]);
                    }
                }
            }

            $billNo = $existing?->bill_no
                ?? (! empty($header['bill_no'])
                    ? (string) $header['bill_no']
                    : NumberSeries::next(DocumentType::SALE, $companyId, $branchId, $fy->id));

            if (! $existing && Sale::withoutGlobalScope('company')
                ->where('company_id', $companyId)
                ->where('bill_no', $billNo)
                ->exists()) {
                throw ValidationException::withMessages([
                    'bill_no' => __('m06.duplicate_bill_no', ['no' => $billNo]),
                ]);
            }

            $status = $hold ? SaleStatus::HELD : SaleStatus::ACTIVE;

            $saleData = [
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'financial_year_id' => $fy->id,
                'bill_no' => $billNo,
                'date' => $saleDate,
                'time' => $header['time'] ?? now()->format('H:i:s'),
                'customer_id' => $customer?->id,
                'walk_in_name' => $header['walk_in_name'] ?? null,
                'salesman_id' => ! empty($header['salesman_id']) ? (int) $header['salesman_id'] : $customer?->default_salesman_id,
                'broker_id' => ! empty($header['broker_id']) ? (int) $header['broker_id'] : null,
                'sub_total' => $subTotal,
                'extra_charges' => $extraChargesTotal,
                'discount' => $discount,
                'round_off' => $roundOff,
                'total' => $total,
                'paid_amount' => $paidAmount,
                'payment_mode' => $paymentMode,
                'status' => $status,
                'is_auction' => ! empty($header['is_auction']),
                'remarks' => $header['remarks'] ?? null,
            ];

            if ($existing) {
                $existing->update($saleData);
                $sale = $existing;
            } else {
                $sale = Sale::withoutGlobalScope('company')->create($saleData);
            }

            $createdLines = [];
            foreach ($computedLines as $lineData) {
                $lineData['sale_id'] = $sale->id;
                $createdLines[] = SaleLine::withoutGlobalScope('company')->create($lineData);
            }

            foreach ($charges as $ch) {
                if (empty($ch['charge_id']) || (float) ($ch['amount'] ?? 0) <= 0) {
                    continue;
                }
                SaleCharge::withoutGlobalScope('company')->create([
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'sale_id' => $sale->id,
                    'charge_id' => (int) $ch['charge_id'],
                    'amount' => $this->dec($ch['amount'], 2),
                ]);
            }

            foreach ($payments as $pmt) {
                if ((float) ($pmt['amount'] ?? 0) <= 0) {
                    continue;
                }
                SalePayment::withoutGlobalScope('company')->create([
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'sale_id' => $sale->id,
                    'mode' => PaymentMode::tryFrom((string) ($pmt['mode'] ?? 'cash')) ?? PaymentMode::CASH,
                    'amount' => $this->dec($pmt['amount'], 2),
                    'ref_no' => $pmt['ref_no'] ?? null,
                ]);
            }

            $createdCrates = [];
            foreach ($crateIssues as $ci) {
                if (empty($ci['crate_type_id']) || (float) ($ci['qty'] ?? 0) <= 0) {
                    continue;
                }
                $createdCrates[] = SaleCrateIssue::withoutGlobalScope('company')->create([
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'sale_id' => $sale->id,
                    'crate_type_id' => (int) $ci['crate_type_id'],
                    'qty' => $this->dec($ci['qty'], 3),
                ]);
            }

            if (! $hold) {
                $stockService = app(StockService::class);
                foreach ($createdLines as $sLine) {
                    app(AdjustmentService::class)->applyForSaleLine($sLine, $saleDate);

                    if (! $sLine->lot_id) {
                        continue;
                    }
                    $lot = $lockedLots->get($sLine->lot_id) ?? Lot::withoutGlobalScope('company')->findOrFail($sLine->lot_id);

                    if ($sLine->is_return) {
                        $stockService->in(
                            lot: $lot,
                            qty: $sLine->qty,
                            weight: $sLine->weight,
                            storeId: $lot->store_id,
                            date: $saleDate,
                            refType: SaleLine::class,
                            refId: $sLine->id,
                            movementType: 'return_in',
                            remarks: "Sale Return {$sale->bill_no}"
                        );
                    } else {
                        $stockService->out(
                            lot: $lot,
                            qty: $sLine->qty,
                            weight: $sLine->weight,
                            storeId: $lot->store_id,
                            date: $saleDate,
                            refType: SaleLine::class,
                            refId: $sLine->id,
                            movementType: 'out',
                            remarks: "Sale {$sale->bill_no}",
                            countAsSold: true,
                            countAsWastage: false
                        );
                    }
                }

                app(CrateService::class)->issueToCustomer($sale, $createdCrates);
                $sale = app(TaxService::class)->applySaleGstSnapshot($sale);
                app(PostingService::class)->postSale($sale);
                app(TaxService::class)->recordMandiFeeForSale($sale);
            }

            $this->logActivity($sale, ($existing ? 'Updated' : 'Created') . ' sale ' . $sale->bill_no, [
                'bill_no' => $sale->bill_no,
                'status' => $sale->status->value,
                'total' => $total,
            ], $existing ? 'updated' : 'created');

            return $sale->fresh(['customer', 'lines.item', 'lines.lot', 'charges.charge', 'payments', 'crateIssues.crateType']);
        });
    }

    public function cancelSale(Sale $sale, string $reason): Sale
    {
        return $this->transaction(function () use ($sale, $reason): Sale {
            $locked = Sale::withoutGlobalScope('company')->with('lines')->lockForUpdate()->findOrFail($sale->id);
            if ($locked->status === SaleStatus::CANCELLED) {
                return $locked;
            }

            $this->assertPeriodOpen($locked->date, $locked->company_id, $locked->branch_id);

            if ($locked->status === SaleStatus::ACTIVE) {
                $this->reverseSaleStockAndVouchers($locked, $reason);
                $this->flagFinalizedPattisForRevision($locked);
            }

            $locked->update([
                'status' => SaleStatus::CANCELLED,
                'cancellation_reason' => $reason ?: 'Cancelled',
                'cancelled_by' => auth()->id(),
                'cancelled_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    protected function reverseSaleStockAndVouchers(Sale $sale, string $reason): void
    {
        app(PostingService::class)->cancelSourceVouchers($sale, $reason);
        app(CrateService::class)->reverseSaleCrates($sale);

        $lineIds = $sale->lines->pluck('id')->all();
        if ($lineIds !== []) {
            $entries = StockLedger::withoutGlobalScope('company')
                ->where('ref_type', SaleLine::class)
                ->whereIn('ref_id', $lineIds)
                ->where('is_reversed', false)
                ->whereNull('reversed_of_id')
                ->get();

            $stockService = app(StockService::class);
            foreach ($entries as $entry) {
                $stockService->reverse($entry, $reason);
            }
        }
    }

    protected function flagFinalizedPattisForRevision(Sale $sale): void
    {
        if (! Schema::hasTable('patti_lines') || ! Schema::hasTable('pattis')) {
            return;
        }

        $lotIds = $sale->lines->pluck('lot_id')->filter()->unique()->all();
        if ($lotIds === []) {
            return;
        }

        $pattiIds = DB::table('patti_lines')
            ->whereIn('lot_id', $lotIds)
            ->pluck('patti_id')
            ->unique()
            ->all();

        if ($pattiIds !== [] && Schema::hasColumn('pattis', 'needs_revision')) {
            DB::table('pattis')->whereIn('id', $pattiIds)->update(['needs_revision' => true]);
        }
    }

    /**
     * Fast indexed snapshot for customer point-of-entry display.
     *
     * @return array{outstanding: string, outstanding_signed: string, dr_cr: string, credit_limit: string, days_since_last_visit: ?int, crate_balance: int, last_rates: list<array{item: string, rate: string, date: string}>}
     */
    public function getCustomerSnapshot(int $customerId, ?int $companyId = null): array
    {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $party = Party::withoutGlobalScope('company')->find($customerId);

        $outstandingSigned = '0.00';
        $outstanding = '0.00';
        $drCr = 'Dr';

        $ledger = Account::withoutGlobalScope('company')
            ->where('company_id', $resolvedCompanyId)
            ->where('party_id', $customerId)
            ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Debtors'))
            ->first();

        if ($ledger) {
            $bal = app(AccountService::class)->getAccountBalance($ledger);
            $outstandingSigned = $bal['signed_net'];
            $outstanding = $bal['closing_amount'];
            $drCr = $bal['closing_dr_cr']->value;
        }

        $lastSaleDate = Sale::withoutGlobalScope('company')
            ->where('company_id', $resolvedCompanyId)
            ->where('customer_id', $customerId)
            ->where('status', SaleStatus::ACTIVE)
            ->max('date');

        $daysSince = $lastSaleDate
            ? (int) \Carbon\Carbon::parse($lastSaleDate)->startOfDay()->diffInDays(now()->startOfDay(), false)
            : null;

        $lastRates = SaleLine::withoutGlobalScope('company')
            ->join('sales', 'sales.id', '=', 'sale_lines.sale_id')
            ->join('items', 'items.id', '=', 'sale_lines.item_id')
            ->where('sales.company_id', $resolvedCompanyId)
            ->where('sales.customer_id', $customerId)
            ->where('sales.status', SaleStatus::ACTIVE->value)
            ->where('sale_lines.is_return', false)
            ->orderByDesc('sales.date')
            ->orderByDesc('sale_lines.id')
            ->limit(3)
            ->get(['items.name as item_name', 'sale_lines.rate', 'sales.date'])
            ->map(fn ($r): array => [
                'item' => $r->item_name,
                'rate' => number_format((float) $r->rate, 2, '.', ''),
                'date' => dmy($r->date),
            ])
            ->all();

        return [
            'outstanding' => $outstanding,
            'outstanding_signed' => $outstandingSigned,
            'dr_cr' => $drCr,
            'credit_limit' => number_format((float) ($party?->credit_limit ?? 0), 2, '.', ''),
            'days_since_last_visit' => $daysSince,
            'crate_balance' => app(CrateService::class)->getPartyCrateBalance($customerId, $resolvedCompanyId),
            'last_rates' => $lastRates,
        ];
    }

    /**
     * Suggest last customer-item rate and today's average rate using indexed queries.
     *
     * @return array{last_customer_rate: ?string, today_avg_rate: ?string}
     */
    public function suggestRate(int $itemId, ?int $customerId = null, ?int $companyId = null): array
    {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();

        $lastCustomerRate = null;
        if ($customerId) {
            $val = SaleLine::withoutGlobalScope('company')
                ->join('sales', 'sales.id', '=', 'sale_lines.sale_id')
                ->where('sales.company_id', $resolvedCompanyId)
                ->where('sales.customer_id', $customerId)
                ->where('sale_lines.item_id', $itemId)
                ->where('sales.status', SaleStatus::ACTIVE->value)
                ->where('sale_lines.is_return', false)
                ->orderByDesc('sales.date')
                ->orderByDesc('sale_lines.id')
                ->value('sale_lines.rate');
            $lastCustomerRate = $val !== null ? number_format((float) $val, 2, '.', '') : null;
        }

        $avg = SaleLine::withoutGlobalScope('company')
            ->join('sales', 'sales.id', '=', 'sale_lines.sale_id')
            ->where('sales.company_id', $resolvedCompanyId)
            ->where('sale_lines.item_id', $itemId)
            ->whereDate('sales.date', now()->toDateString())
            ->where('sales.status', SaleStatus::ACTIVE->value)
            ->where('sale_lines.is_return', false)
            ->avg('sale_lines.rate');

        return [
            'last_customer_rate' => $lastCustomerRate,
            'today_avg_rate' => $avg !== null ? number_format((float) $avg, 2, '.', '') : null,
        ];
    }

    public function oldestOpenLotForItem(int $itemId): ?Lot
    {
        return Lot::query()
            ->with('supplier')
            ->where('item_id', $itemId)
            ->where('status', LotStatus::OPEN)
            ->where('balance_qty', '>', 0)
            ->orderBy('lot_date')
            ->orderBy('id')
            ->first();
    }

    protected function dec(float|int|string $value, int $scale): string
    {
        return number_format((float) $value, $scale, '.', '');
    }
}
