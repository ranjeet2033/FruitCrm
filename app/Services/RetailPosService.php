<?php

namespace App\Services;

use App\Enums\StoreType;
use App\Models\Item;
use App\Models\LoyaltyAccount;
use App\Models\PosCounter;
use App\Models\PosShift;
use App\Models\RetailDailyRate;
use App\Models\RetailPurchase;
use App\Models\RetailPurchaseLine;
use App\Models\RetailSale;
use App\Models\RetailSaleLine;
use App\Models\RetailStock;
use App\Models\RetailWastage;
use App\Models\Store;
use App\Support\NumberSeries;
use App\Support\Setting;
use App\Support\TenantContext;
use Illuminate\Validation\ValidationException;

class RetailPosService extends BaseService
{
    public function __construct(
        protected DateLockService $dateLockService,
        protected PostingService $postingService,
    ) {}

    public function openShift(
        int $counterId,
        int $cashierId,
        string|float $openingCash = 0,
        ?int $companyId = null,
        ?int $branchId = null,
    ): PosShift {
        if ((float) $openingCash < 0) {
            throw ValidationException::withMessages(['opening_cash' => __('m15.negative_values_not_allowed')]);
        }

        $cid = $companyId ?? TenantContext::companyId();
        $bid = $branchId ?? TenantContext::branchId();

        return $this->transaction(function () use ($counterId, $cashierId, $openingCash, $cid, $bid) {
            $existing = PosShift::withoutGlobalScope('company')
                ->where('company_id', $cid)
                ->where('counter_id', $counterId)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'counter_id' => __('m15.shift_already_open'),
                ]);
            }

            return PosShift::create([
                'company_id' => $cid,
                'branch_id' => $bid,
                'counter_id' => $counterId,
                'cashier_id' => $cashierId,
                'opened_at' => now(),
                'opening_cash' => number_format((float) $openingCash, 2, '.', ''),
                'status' => 'open',
            ]);
        });
    }

    public function closeShift(
        PosShift $shift,
        string|float $closingCashCounted,
        ?string $cashHandoverTo = null,
    ): PosShift {
        if ((float) $closingCashCounted < 0) {
            throw ValidationException::withMessages(['closing_cash_counted' => __('m15.negative_values_not_allowed')]);
        }

        return $this->transaction(function () use ($shift, $closingCashCounted, $cashHandoverTo) {
            $locked = PosShift::withoutGlobalScope('company')->lockForUpdate()->findOrFail($shift->id);

            if ($locked->status === 'closed') {
                throw ValidationException::withMessages([
                    'shift' => __('m15.shift_already_closed'),
                ]);
            }

            $locked->update([
                'status' => 'closed',
                'closed_at' => now(),
                'closing_cash_counted' => number_format((float) $closingCashCounted, 2, '.', ''),
                'cash_handover_to' => $cashHandoverTo,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Compute live X Report or final Z Report for a shift.
     *
     * @return array{
     *   shift: PosShift,
     *   bill_count: int,
     *   return_count: int,
     *   gross_sales: string,
     *   discounts: string,
     *   gst_total: string,
     *   net_sales: string,
     *   returns_total: string,
     *   cash_sales: string,
     *   upi_sales: string,
     *   card_sales: string,
     *   credit_sales: string,
     *   loyalty_redeemed: string,
     *   opening_cash: string,
     *   expected_cash_in_drawer: string,
     *   closing_cash_counted: string,
     *   cash_variance: string
     * }
     */
    public function getShiftReport(PosShift $shift): array
    {
        $sales = RetailSale::withoutGlobalScope('company')
            ->where('shift_id', $shift->id)
            ->where('status', 'active')
            ->get();

        $billCount = 0;
        $returnCount = 0;
        $grossSales = '0.00';
        $discounts = '0.00';
        $gstTotal = '0.00';
        $netSales = '0.00';
        $returnsTotal = '0.00';
        $cashSales = '0.00';
        $upiSales = '0.00';
        $cardSales = '0.00';
        $creditSales = '0.00';
        $loyaltyRedeemed = '0.00';

        foreach ($sales as $sale) {
            $saleCash = bcsub(
                number_format((float) $sale->cash_paid, 2, '.', ''),
                number_format((float) $sale->change_returned, 2, '.', ''),
                2
            );
            $saleUpi = number_format((float) $sale->upi_paid, 2, '.', '');
            $saleCard = number_format((float) $sale->card_paid, 2, '.', '');
            $saleCredit = number_format((float) $sale->credit_amount, 2, '.', '');
            $saleDisc = bcadd(
                number_format((float) $sale->item_discount_total, 2, '.', ''),
                number_format((float) $sale->bill_discount, 2, '.', ''),
                2
            );
            $saleLoyalty = number_format((float) $sale->loyalty_redeemed_amount, 2, '.', '');
            $saleTotal = number_format((float) $sale->total, 2, '.', '');

            if ($sale->is_return) {
                $returnCount++;
                $returnsTotal = bcadd($returnsTotal, $saleTotal, 2);
                $cashSales = bcsub($cashSales, $saleCash, 2);
                $upiSales = bcsub($upiSales, $saleUpi, 2);
                $cardSales = bcsub($cardSales, $saleCard, 2);
                $creditSales = bcsub($creditSales, $saleCredit, 2);
            } else {
                $billCount++;
                $grossSales = bcadd($grossSales, number_format((float) $sale->sub_total, 2, '.', ''), 2);
                $discounts = bcadd($discounts, $saleDisc, 2);
                $gstTotal = bcadd($gstTotal, number_format((float) $sale->gst_amount, 2, '.', ''), 2);
                $netSales = bcadd($netSales, $saleTotal, 2);
                $cashSales = bcadd($cashSales, $saleCash, 2);
                $upiSales = bcadd($upiSales, $saleUpi, 2);
                $cardSales = bcadd($cardSales, $saleCard, 2);
                $creditSales = bcadd($creditSales, $saleCredit, 2);
                $loyaltyRedeemed = bcadd($loyaltyRedeemed, $saleLoyalty, 2);
            }
        }

        $openingCash = number_format((float) $shift->opening_cash, 2, '.', '');
        $expectedCash = bcadd($openingCash, $cashSales, 2);
        $countedCash = number_format((float) $shift->closing_cash_counted, 2, '.', '');
        $variance = bcsub($countedCash, $expectedCash, 2);

        return [
            'shift' => $shift->loadMissing(['counter.store', 'cashier']),
            'bill_count' => $billCount,
            'return_count' => $returnCount,
            'gross_sales' => $grossSales,
            'discounts' => $discounts,
            'gst_total' => $gstTotal,
            'net_sales' => $netSales,
            'returns_total' => $returnsTotal,
            'cash_sales' => $cashSales,
            'upi_sales' => $upiSales,
            'card_sales' => $cardSales,
            'credit_sales' => $creditSales,
            'loyalty_redeemed' => $loyaltyRedeemed,
            'opening_cash' => $openingCash,
            'expected_cash_in_drawer' => $expectedCash,
            'closing_cash_counted' => $countedCash,
            'cash_variance' => $variance,
        ];
    }

    public function setDailyRate(
        int $itemId,
        string $date,
        string|float $ratePerKg,
        string|float $ratePerUnit = 0,
        bool $isActive = true,
        ?int $companyId = null,
        ?int $branchId = null,
    ): RetailDailyRate {
        $cid = $companyId ?? TenantContext::companyId();
        $bid = $branchId ?? TenantContext::branchId();

        $existing = RetailDailyRate::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->whereDate('date', $date)
            ->where('item_id', $itemId)
            ->first();

        if ($existing) {
            $existing->update([
                'branch_id' => $bid,
                'rate_per_kg' => number_format((float) $ratePerKg, 2, '.', ''),
                'rate_per_unit' => number_format((float) $ratePerUnit, 2, '.', ''),
                'is_active' => $isActive,
            ]);

            return $existing->fresh();
        }

        return RetailDailyRate::create([
            'company_id' => $cid,
            'branch_id' => $bid,
            'date' => $date,
            'item_id' => $itemId,
            'rate_per_kg' => number_format((float) $ratePerKg, 2, '.', ''),
            'rate_per_unit' => number_format((float) $ratePerUnit, 2, '.', ''),
            'is_active' => $isActive,
        ]);
    }

    public function getTodayRate(int $itemId, ?string $date = null, ?int $companyId = null): ?RetailDailyRate
    {
        $cid = $companyId ?? TenantContext::companyId();
        $targetDate = $date ?? now()->toDateString();

        return RetailDailyRate::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->whereDate('date', $targetDate)
            ->where('item_id', $itemId)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Record a Retail Purchase Bill into a shop store and post payables voucher.
     *
     * @param  array{date: string, supplier_id: int, store_id: int, bill_no?: string|null, remarks?: string|null, company_id?: int|null, branch_id?: int|null}  $data
     * @param  list<array{item_id: int, qty?: float|string, weight?: float|string, rate: float|string, gst_percent?: float|string}>  $lines
     */
    public function recordPurchase(array $data, array $lines): RetailPurchase
    {
        if ($lines === []) {
            throw ValidationException::withMessages(['lines' => __('m15.at_least_one_item')]);
        }

        $cid = (int) ($data['company_id'] ?? TenantContext::companyId());
        $bid = $data['branch_id'] ?? TenantContext::branchId();

        return $this->transaction(function () use ($data, $lines, $cid, $bid) {
            $fy = $this->dateLockService->assertPeriodOpen($data['date'], $cid);

            $store = Store::withoutGlobalScope('company')->findOrFail($data['store_id']);
            if ($store->type !== StoreType::SHOP) {
                throw ValidationException::withMessages(['store_id' => __('m15.must_be_shop_store')]);
            }

            $billNo = ! empty($data['bill_no'])
                ? (string) $data['bill_no']
                : NumberSeries::next('retail_purchase', $cid, $bid, $fy?->id);

            $subTotal = '0.00';
            $gstTotal = '0.00';
            $preparedLines = [];

            foreach ($lines as $line) {
                $rawQty = (float) ($line['qty'] ?? 0);
                $rawWeight = (float) ($line['weight'] ?? 0);
                $rawRate = (float) ($line['rate'] ?? 0);
                $rawGst = (float) ($line['gst_percent'] ?? 0);
                if ($rawQty < 0 || $rawWeight < 0 || $rawRate <= 0 || $rawGst < 0 || ($rawQty <= 0 && $rawWeight <= 0)) {
                    throw ValidationException::withMessages(['lines' => __('m15.invalid_qty_weight_rate')]);
                }

                $qty = number_format($rawQty, 3, '.', '');
                $weight = number_format($rawWeight, 3, '.', '');
                $rate = number_format($rawRate, 2, '.', '');
                $gstPercent = number_format($rawGst, 2, '.', '');

                $basis = bccomp($weight, '0.000', 3) > 0 ? $weight : $qty;
                $lineAmount = bcmul($basis, $rate, 2);
                $lineGst = bccomp($gstPercent, '0.00', 2) > 0
                    ? bcdiv(bcmul($lineAmount, $gstPercent, 4), '100', 2)
                    : '0.00';

                $subTotal = bcadd($subTotal, $lineAmount, 2);
                $gstTotal = bcadd($gstTotal, $lineGst, 2);

                $preparedLines[] = [
                    'item_id' => (int) $line['item_id'],
                    'qty' => $qty,
                    'weight' => $weight,
                    'rate' => $rate,
                    'gst_percent' => $gstPercent,
                    'gst_amount' => $lineGst,
                    'amount' => bcadd($lineAmount, $lineGst, 2),
                ];
            }

            $total = bcadd($subTotal, $gstTotal, 2);

            $purchase = RetailPurchase::create([
                'company_id' => $cid,
                'branch_id' => $bid,
                'financial_year_id' => $fy?->id,
                'bill_no' => $billNo,
                'date' => $data['date'],
                'supplier_id' => (int) $data['supplier_id'],
                'store_id' => (int) $data['store_id'],
                'sub_total' => $subTotal,
                'gst_amount' => $gstTotal,
                'total' => $total,
                'remarks' => $data['remarks'] ?? null,
            ]);

            foreach ($preparedLines as $pl) {
                RetailPurchaseLine::create([
                    'company_id' => $cid,
                    'branch_id' => $bid,
                    'retail_purchase_id' => $purchase->id,
                    ...$pl,
                ]);

                $this->adjustRetailStock(
                    $cid,
                    $bid,
                    (int) $data['store_id'],
                    $pl['item_id'],
                    $pl['qty'],
                    $pl['weight'],
                    $pl['rate']
                );
            }

            $voucher = $this->postingService->postRetailPurchase($purchase);
            if ($voucher) {
                $purchase->update(['voucher_id' => $voucher->id]);
            }

            return $purchase->fresh(['lines.item', 'supplier', 'store']);
        });
    }

    /**
     * Record a Retail POS Sale, Hold Bill, or Return.
     *
     * @param  array<string, mixed>  $data
     * @param  list<array{item_id: int, qty?: float|string, weight?: float|string, rate: float|string, discount_amount?: float|string, gst_percent?: float|string}>  $lines
     */
    public function recordSale(array $data, array $lines, ?int $heldSaleId = null): RetailSale
    {
        if ($lines === []) {
            throw ValidationException::withMessages(['lines' => __('m15.at_least_one_item')]);
        }

        $cid = (int) ($data['company_id'] ?? TenantContext::companyId());
        $bid = $data['branch_id'] ?? TenantContext::branchId();
        $status = (string) ($data['status'] ?? 'active');
        $isReturn = (bool) ($data['is_return'] ?? false);

        return $this->transaction(function () use ($data, $lines, $heldSaleId, $cid, $bid, $status, $isReturn) {
            $fy = $this->dateLockService->assertPeriodOpen($data['date'], $cid);

            if ($status === 'active' && ! empty($data['shift_id'])) {
                $shift = PosShift::withoutGlobalScope('company')->find($data['shift_id']);
                if (! $shift || $shift->status !== 'open') {
                    throw ValidationException::withMessages(['shift_id' => __('m15.no_open_shift')]);
                }
            }

            $subTotal = '0.00';
            $itemDiscountTotal = '0.00';
            $gstTotal = '0.00';
            $preparedLines = [];

            foreach ($lines as $line) {
                $rawQty = (float) ($line['qty'] ?? 0);
                $rawWeight = (float) ($line['weight'] ?? 0);
                $rawRate = (float) ($line['rate'] ?? 0);
                $rawDisc = (float) ($line['discount_amount'] ?? 0);
                $rawGst = (float) ($line['gst_percent'] ?? 0);

                if ($rawQty < 0 || $rawWeight < 0 || $rawRate < 0 || $rawDisc < 0 || $rawGst < 0 || ($rawQty <= 0 && $rawWeight <= 0) || ($status === 'active' && ! $isReturn && $rawRate <= 0)) {
                    throw ValidationException::withMessages(['lines' => __('m15.invalid_qty_weight_rate')]);
                }

                $qty = number_format($rawQty, 3, '.', '');
                $weight = number_format($rawWeight, 3, '.', '');
                $rate = number_format($rawRate, 2, '.', '');
                $disc = number_format($rawDisc, 2, '.', '');
                $gstPercent = number_format($rawGst, 2, '.', '');

                $basis = bccomp($weight, '0.000', 3) > 0 ? $weight : $qty;
                $grossLine = bcmul($basis, $rate, 2);
                $netLine = bcsub($grossLine, $disc, 2);
                if (bccomp($netLine, '0.00', 2) < 0) {
                    $netLine = '0.00';
                }
                $lineGst = bccomp($gstPercent, '0.00', 2) > 0
                    ? bcdiv(bcmul($netLine, $gstPercent, 4), '100', 2)
                    : '0.00';

                $subTotal = bcadd($subTotal, $grossLine, 2);
                $itemDiscountTotal = bcadd($itemDiscountTotal, $disc, 2);
                $gstTotal = bcadd($gstTotal, $lineGst, 2);

                $preparedLines[] = [
                    'item_id' => (int) $line['item_id'],
                    'qty' => $qty,
                    'weight' => $weight,
                    'rate' => $rate,
                    'discount_amount' => $disc,
                    'gst_amount' => $lineGst,
                    'amount' => bcadd($netLine, $lineGst, 2),
                ];
            }

            if ((float) ($data['bill_discount'] ?? 0) < 0
                || (float) ($data['cash_paid'] ?? 0) < 0
                || (float) ($data['upi_paid'] ?? 0) < 0
                || (float) ($data['card_paid'] ?? 0) < 0
                || (float) ($data['credit_amount'] ?? 0) < 0
                || (float) ($data['loyalty_points_redeemed'] ?? 0) < 0) {
                throw ValidationException::withMessages(['payment' => __('m15.negative_values_not_allowed')]);
            }

            $billDiscount = number_format((float) ($data['bill_discount'] ?? 0), 2, '.', '');
            $afterDiscount = bcsub(bcsub($subTotal, $itemDiscountTotal, 2), $billDiscount, 2);
            if (bccomp($afterDiscount, '0.00', 2) < 0) {
                $afterDiscount = '0.00';
            }
            $total = bcadd($afterDiscount, $gstTotal, 2);

            $cashPaid = number_format((float) ($data['cash_paid'] ?? 0), 2, '.', '');
            $upiPaid = number_format((float) ($data['upi_paid'] ?? 0), 2, '.', '');
            $cardPaid = number_format((float) ($data['card_paid'] ?? 0), 2, '.', '');
            $creditAmount = number_format((float) ($data['credit_amount'] ?? 0), 2, '.', '');
            $loyaltyPointsToRedeem = number_format((float) ($data['loyalty_points_redeemed'] ?? 0), 2, '.', '');
            $pointValueRs = number_format((float) Setting::get('pos.point_value_rs', 1, $cid), 2, '.', '');
            $loyaltyRedeemedAmount = bcmul($loyaltyPointsToRedeem, $pointValueRs, 2);

            if (bccomp($creditAmount, '0.00', 2) > 0 && empty($data['customer_id'])) {
                throw ValidationException::withMessages(['customer_id' => __('m15.customer_required_for_credit')]);
            }

            $totalTendered = bcadd(
                bcadd(bcadd($cashPaid, $upiPaid, 2), bcadd($cardPaid, $creditAmount, 2), 2),
                $loyaltyRedeemedAmount,
                2
            );

            $changeReturned = '0.00';
            if ($status === 'active') {
                if (bccomp($totalTendered, $total, 2) < 0) {
                    throw ValidationException::withMessages([
                        'payment' => __('m15.payment_less_than_total'),
                    ]);
                }
                $excess = bcsub($totalTendered, $total, 2);
                if (bccomp($excess, '0.00', 2) > 0) {
                    $changeReturned = bccomp($cashPaid, $excess, 2) >= 0 ? $excess : $cashPaid;
                }
            }

            $pointsEarned = '0.00';
            if ($status === 'active' && ! $isReturn && ! empty($data['customer_id'])) {
                $loyalty = LoyaltyAccount::withoutGlobalScope('company')->firstOrCreate(
                    ['company_id' => $cid, 'party_id' => (int) $data['customer_id']],
                    ['points_balance' => 0, 'tier' => 'bronze']
                );

                if (bccomp($loyaltyPointsToRedeem, '0.00', 2) > 0) {
                    if (bccomp((string) $loyalty->points_balance, $loyaltyPointsToRedeem, 2) < 0) {
                        throw ValidationException::withMessages(['loyalty_points_redeemed' => __('m15.insufficient_loyalty_points')]);
                    }
                    $loyalty->points_balance = bcsub((string) $loyalty->points_balance, $loyaltyPointsToRedeem, 2);
                }

                $pointsPer100 = number_format((float) Setting::get('pos.points_per_100_rs', 1, $cid), 2, '.', '');
                $pointsEarned = bcmul(bcdiv($total, '100', 4), $pointsPer100, 2);
                $newBalance = bcadd((string) $loyalty->points_balance, $pointsEarned, 2);
                $loyalty->points_balance = $newBalance;
                $loyalty->tier = match (true) {
                    bccomp($newBalance, '5000.00', 2) >= 0 => 'gold',
                    bccomp($newBalance, '1000.00', 2) >= 0 => 'silver',
                    default => 'bronze',
                };
                $loyalty->save();
            }

            $sale = $heldSaleId ? RetailSale::withoutGlobalScope('company')->find($heldSaleId) : null;
            $billNo = $sale?->bill_no ?: NumberSeries::next($isReturn ? 'retail_return' : 'retail_sale', $cid, $bid, $fy?->id);

            $attributes = [
                'company_id' => $cid,
                'branch_id' => $bid,
                'financial_year_id' => $fy?->id,
                'shift_id' => $data['shift_id'] ?? null,
                'counter_id' => $data['counter_id'] ?? null,
                'store_id' => $data['store_id'] ?? null,
                'bill_no' => $billNo,
                'date' => $data['date'],
                'customer_id' => $data['customer_id'] ?? null,
                'walk_in_name' => $data['walk_in_name'] ?? null,
                'sub_total' => $subTotal,
                'item_discount_total' => $itemDiscountTotal,
                'bill_discount' => $billDiscount,
                'gst_amount' => $gstTotal,
                'total' => $total,
                'cash_paid' => $cashPaid,
                'upi_paid' => $upiPaid,
                'card_paid' => $cardPaid,
                'credit_amount' => $creditAmount,
                'loyalty_redeemed_amount' => $loyaltyRedeemedAmount,
                'change_returned' => $changeReturned,
                'loyalty_points_earned' => $pointsEarned,
                'loyalty_points_redeemed' => $loyaltyPointsToRedeem,
                'status' => $status,
                'is_return' => $isReturn,
                'return_reason' => $data['return_reason'] ?? null,
                'is_home_delivery' => (bool) ($data['is_home_delivery'] ?? false),
                'delivery_address' => $data['delivery_address'] ?? null,
                'delivery_boy_name' => $data['delivery_boy_name'] ?? null,
                'delivery_status' => (string) ($data['delivery_status'] ?? 'new'),
            ];

            if ($sale) {
                $sale->update($attributes);
                $sale->lines()->delete();
            } else {
                $sale = RetailSale::create($attributes);
            }

            foreach ($preparedLines as $pl) {
                RetailSaleLine::create([
                    'company_id' => $cid,
                    'branch_id' => $bid,
                    'retail_sale_id' => $sale->id,
                    ...$pl,
                ]);

                if ($status === 'active' && ! empty($data['store_id'])) {
                    $deltaQty = $isReturn ? $pl['qty'] : ('-' . $pl['qty']);
                    $deltaWeight = $isReturn ? $pl['weight'] : ('-' . $pl['weight']);
                    $this->adjustRetailStock($cid, $bid, (int) $data['store_id'], $pl['item_id'], $deltaQty, $deltaWeight);
                }
            }

            if ($status === 'active') {
                $voucher = $this->postingService->postRetailSale($sale);
                if ($voucher) {
                    $sale->update(['voucher_id' => $voucher->id]);
                }
            }

            return $sale->fresh(['lines.item', 'customer', 'counter', 'shift']);
        });
    }

    /**
     * Cancel an active retail sale, reversing retail stock, loyalty points, and accounting vouchers.
     */
    public function cancelSale(RetailSale $sale, string $reason = 'Cancelled'): RetailSale
    {
        return $this->transaction(function () use ($sale, $reason): RetailSale {
            $locked = RetailSale::withoutGlobalScope('company')
                ->with('lines')
                ->lockForUpdate()
                ->findOrFail($sale->id);

            if ($locked->status === 'cancelled') {
                throw ValidationException::withMessages(['sale' => __('m15.already_cancelled')]);
            }

            $this->dateLockService->assertPeriodOpen($locked->date, $locked->company_id);

            if ($locked->status === 'active') {
                if (! empty($locked->store_id)) {
                    foreach ($locked->lines as $line) {
                        $deltaQty = $locked->is_return ? ('-' . $line->qty) : (string) $line->qty;
                        $deltaWeight = $locked->is_return ? ('-' . $line->weight) : (string) $line->weight;
                        $this->adjustRetailStock(
                            $locked->company_id,
                            $locked->branch_id,
                            (int) $locked->store_id,
                            (int) $line->item_id,
                            $deltaQty,
                            $deltaWeight
                        );
                    }
                }

                if (! $locked->is_return && ! empty($locked->customer_id)) {
                    $loyalty = LoyaltyAccount::withoutGlobalScope('company')
                        ->where('company_id', $locked->company_id)
                        ->where('party_id', $locked->customer_id)
                        ->lockForUpdate()
                        ->first();
                    if ($loyalty) {
                        $bal = bcsub((string) $loyalty->points_balance, (string) $locked->loyalty_points_earned, 2);
                        $bal = bcadd($bal, (string) $locked->loyalty_points_redeemed, 2);
                        $loyalty->update(['points_balance' => bccomp($bal, '0.00', 2) < 0 ? '0.00' : $bal]);
                    }
                }

                $this->postingService->cancelSourceVouchers($locked, $reason);
            }

            $locked->update([
                'status' => 'cancelled',
                'return_reason' => $reason,
            ]);

            return $locked->fresh();
        });
    }

    public function recordWastage(array $data): RetailWastage
    {
        $rawQty = (float) ($data['qty'] ?? 0);
        $rawWeight = (float) ($data['weight'] ?? 0);
        if ($rawQty < 0 || $rawWeight < 0 || ($rawQty <= 0 && $rawWeight <= 0)) {
            throw ValidationException::withMessages(['qty' => __('m15.invalid_qty_weight_rate')]);
        }
        $cid = (int) ($data['company_id'] ?? TenantContext::companyId());
        $bid = $data['branch_id'] ?? TenantContext::branchId();

        return $this->transaction(function () use ($data, $cid, $bid) {
            $fy = $this->dateLockService->assertPeriodOpen($data['date'], $cid);

            $qty = number_format((float) ($data['qty'] ?? 0), 3, '.', '');
            $weight = number_format((float) ($data['weight'] ?? 0), 3, '.', '');

            $wastage = RetailWastage::create([
                'company_id' => $cid,
                'branch_id' => $bid,
                'financial_year_id' => $fy?->id,
                'date' => $data['date'],
                'store_id' => (int) $data['store_id'],
                'item_id' => (int) $data['item_id'],
                'qty' => $qty,
                'weight' => $weight,
                'reason_type' => (string) ($data['reason_type'] ?? 'rotten'),
                'remarks' => $data['remarks'] ?? null,
            ]);

            $this->adjustRetailStock($cid, $bid, (int) $data['store_id'], (int) $data['item_id'], '-' . $qty, '-' . $weight);

            return $wastage;
        });
    }

    public function updateDeliveryStatus(RetailSale $sale, string $status, ?string $deliveryBoyName = null): RetailSale
    {
        $sale->update([
            'delivery_status' => $status,
            'delivery_boy_name' => $deliveryBoyName ?? $sale->delivery_boy_name,
        ]);

        return $sale->fresh();
    }

    protected function adjustRetailStock(
        int $companyId,
        ?int $branchId,
        int $storeId,
        int $itemId,
        string $deltaQty,
        string $deltaWeight,
        ?string $costRate = null,
    ): RetailStock {
        $stock = RetailStock::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->where('store_id', $storeId)
            ->where('item_id', $itemId)
            ->lockForUpdate()
            ->first();

        if (! $stock) {
            $stock = RetailStock::create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'store_id' => $storeId,
                'item_id' => $itemId,
                'qty' => '0.000',
                'weight' => '0.000',
                'avg_cost' => '0.00',
            ]);
        }

        $newQty = bcadd((string) $stock->qty, $deltaQty, 3);
        $newWeight = bcadd((string) $stock->weight, $deltaWeight, 3);

        $allowNegative = (bool) Setting::get('pos.allow_negative_stock', true, $companyId);
        if (! $allowNegative && (bccomp($newQty, '0.000', 3) < 0 || bccomp($newWeight, '0.000', 3) < 0)) {
            $item = Item::withoutGlobalScope('company')->find($itemId);
            throw ValidationException::withMessages([
                'stock' => __('m15.insufficient_retail_stock', ['item' => $item?->name ?? (string) $itemId]),
            ]);
        }

        $avgCost = (string) $stock->avg_cost;
        if ($costRate !== null && bccomp($costRate, '0.00', 2) > 0) {
            $avgCost = $costRate;
        }

        $stock->update([
            'qty' => $newQty,
            'weight' => $newWeight,
            'avg_cost' => $avgCost,
        ]);

        return $stock;
    }
}
