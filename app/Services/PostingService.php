<?php

namespace App\Services;

use App\Enums\VoucherStatus;
use App\Enums\VoucherType;
use App\Models\Account;
use App\Models\Voucher;
use App\Models\VoucherLine;
use App\Support\NumberSeries;
use App\Support\TenantContext;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class PostingService extends BaseService
{
    /**
     * Validate and post a double-entry accounting voucher atomically.
     *
     * @param  list<array{account_id: int, debit?: float|int|string|null, credit?: float|int|string|null, party_id?: int|null, narration?: string|null, ref_type?: string|null, ref_id?: int|null, bill_no?: string|null, bill_allocated_amount?: float|int|string|null}>  $lines
     */
    public function post(
        array $lines,
        VoucherType|string $type,
        CarbonInterface|string $date,
        ?string $narration = null,
        ?Model $source = null,
        ?int $branchId = null,
        ?int $companyId = null,
        ?Voucher $reversalOf = null
    ): Voucher {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $resolvedBranchId = $branchId ?? TenantContext::branchId();
        $resolvedType = $type instanceof VoucherType ? $type : VoucherType::from($type);

        if ($resolvedCompanyId === null) {
            throw ValidationException::withMessages([
                'company_id' => __('m03.company_required'),
            ]);
        }

        return $this->transaction(function () use (
            $lines,
            $resolvedType,
            $date,
            $narration,
            $source,
            $resolvedBranchId,
            $resolvedCompanyId,
            $reversalOf
        ): Voucher {
            $financialYear = $this->assertPeriodOpen($date, $resolvedCompanyId, $resolvedBranchId);
            $voucherDate = $this->parseDate($date)->toDateString();

            if (count($lines) < 2) {
                throw ValidationException::withMessages([
                    'lines' => __('m12.min_two_lines'),
                ]);
            }

            $totalDebit = '0.00';
            $totalCredit = '0.00';
            $normalizedLines = [];

            $accountIds = collect($lines)->pluck('account_id')->filter()->unique()->values()->all();
            $validAccounts = Account::withoutGlobalScope('company')
                ->where('company_id', $resolvedCompanyId)
                ->whereIn('id', $accountIds)
                ->pluck('id')
                ->flip();

            foreach ($lines as $idx => $line) {
                $accountId = (int) ($line['account_id'] ?? 0);
                if (! isset($validAccounts[$accountId])) {
                    throw ValidationException::withMessages([
                        "lines.{$idx}.account_id" => __('m12.invalid_account'),
                    ]);
                }

                $dr = number_format((float) ($line['debit'] ?? 0), 2, '.', '');
                $cr = number_format((float) ($line['credit'] ?? 0), 2, '.', '');

                if (bccomp($dr, '0.00', 2) < 0 || bccomp($cr, '0.00', 2) < 0) {
                    throw ValidationException::withMessages([
                        'lines' => __('m12.negative_amount_error'),
                    ]);
                }

                if (bccomp($dr, '0.00', 2) > 0 && bccomp($cr, '0.00', 2) > 0) {
                    throw ValidationException::withMessages([
                        'lines' => __('m12.single_line_both_sides'),
                    ]);
                }

                if (bccomp($dr, '0.00', 2) === 0 && bccomp($cr, '0.00', 2) === 0) {
                    continue;
                }

                $totalDebit = bcadd($totalDebit, $dr, 2);
                $totalCredit = bcadd($totalCredit, $cr, 2);

                $normalizedLines[] = [
                    'company_id' => $resolvedCompanyId,
                    'branch_id' => $resolvedBranchId,
                    'account_id' => $accountId,
                    'party_id' => $line['party_id'] ?? null,
                    'debit' => $dr,
                    'credit' => $cr,
                    'narration' => $line['narration'] ?? null,
                    'ref_type' => $line['ref_type'] ?? null,
                    'ref_id' => $line['ref_id'] ?? null,
                    'bill_no' => $line['bill_no'] ?? null,
                    'bill_allocated_amount' => isset($line['bill_allocated_amount'])
                        ? number_format((float) $line['bill_allocated_amount'], 2, '.', '')
                        : null,
                ];
            }

            if (count($normalizedLines) < 2 || bccomp($totalDebit, '0.00', 2) <= 0) {
                throw ValidationException::withMessages([
                    'lines' => __('m12.zero_voucher_error'),
                ]);
            }

            if (bccomp($totalDebit, $totalCredit, 2) !== 0) {
                throw ValidationException::withMessages([
                    'lines' => __('m12.unbalanced_voucher', [
                        'debit' => money($totalDebit),
                        'credit' => money($totalCredit),
                    ]),
                ]);
            }

            $voucherNo = NumberSeries::next('voucher', $resolvedCompanyId, $resolvedBranchId, $financialYear->id);

            $voucher = Voucher::withoutGlobalScope('company')->create([
                'company_id' => $resolvedCompanyId,
                'branch_id' => $resolvedBranchId,
                'financial_year_id' => $financialYear->id,
                'voucher_no' => $voucherNo,
                'type' => $resolvedType,
                'date' => $voucherDate,
                'narration' => $narration,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'status' => VoucherStatus::POSTED,
                'source_type' => $source ? $source->getMorphClass() : null,
                'source_id' => $source?->getKey(),
                'reversal_of_id' => $reversalOf?->id,
            ]);

            foreach ($normalizedLines as $lineData) {
                $lineData['voucher_id'] = $voucher->id;
                VoucherLine::withoutGlobalScope('company')->create($lineData);
            }

            $this->logActivity($voucher, 'Posted voucher ' . $voucher->voucher_no, [
                'attributes' => [
                    'voucher_no' => $voucher->voucher_no,
                    'type' => $resolvedType->value,
                    'total_debit' => $totalDebit,
                    'total_credit' => $totalCredit,
                ],
            ], 'posted');

            return $voucher->fresh(['lines.account', 'lines.party']);
        });
    }

    /**
     * Cancel a posted voucher by creating a reversal voucher (never hard deleted).
     */
    public function cancel(Voucher $voucher, ?string $reason = null): Voucher
    {
        return $this->transaction(function () use ($voucher, $reason): Voucher {
            $locked = Voucher::withoutGlobalScope('company')
                ->with('lines')
                ->lockForUpdate()
                ->findOrFail($voucher->id);

            if ($locked->status === VoucherStatus::CANCELLED) {
                throw ValidationException::withMessages([
                    'voucher' => __('m12.already_cancelled'),
                ]);
            }

            $this->assertPeriodOpen($locked->date, $locked->company_id, $locked->branch_id);

            $reversalLines = [];
            foreach ($locked->lines as $line) {
                $reversalLines[] = [
                    'account_id' => $line->account_id,
                    'party_id' => $line->party_id,
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                    'narration' => 'Reversal of ' . $locked->voucher_no . ($line->narration ? ' - ' . $line->narration : ''),
                    'ref_type' => $line->ref_type,
                    'ref_id' => $line->ref_id,
                    'bill_no' => $line->bill_no,
                    'bill_allocated_amount' => $line->bill_allocated_amount,
                ];
            }

            $reversal = $this->post(
                $reversalLines,
                VoucherType::REVERSAL,
                $locked->date,
                'Reversal of ' . $locked->voucher_no . ($reason ? " ({$reason})" : ''),
                $locked,
                $locked->branch_id,
                $locked->company_id,
                $locked
            );

            $locked->update([
                'status' => VoucherStatus::CANCELLED,
                'cancelled_by' => auth()->id(),
                'cancelled_at' => now(),
                'cancellation_reason' => $reason ?: 'Cancelled by user',
            ]);

            $this->logActivity($locked, 'Cancelled voucher ' . $locked->voucher_no . ' with reversal ' . $reversal->voucher_no, [
                'old' => ['status' => VoucherStatus::POSTED->value],
                'attributes' => ['status' => VoucherStatus::CANCELLED->value, 'reversal_voucher_no' => $reversal->voucher_no],
            ], 'cancelled');

            return $reversal;
        });
    }

    /**
     * Post a Sale Bill double-entry voucher (Commission Goods Control / Sales + Charges + Payments).
     */
    public function postSale(Model $sale, array $payload = []): ?Voucher
    {
        if (! $sale instanceof \App\Models\Sale) {
            return null;
        }

        $sale->load(['lines.lot', 'charges.charge', 'payments']);

        if ($sale->status !== \App\Enums\SaleStatus::ACTIVE || bccomp((string) $sale->total, '0.00', 2) === 0) {
            return null;
        }

        $commCtrlAcc = $this->resolveSystemAccount($sale->company_id, 'COMM_CTRL');
        $salesAcc = $this->resolveSystemAccount($sale->company_id, 'SALES');
        $cashAcc = $this->resolveSystemAccount($sale->company_id, 'CASH');
        $bankAcc = $this->resolveSystemAccount($sale->company_id, 'BANK');
        $discAcc = $this->resolveSystemAccount($sale->company_id, 'DISC_ALL');
        $roundAcc = $this->resolveSystemAccount($sale->company_id, 'ROUND_OFF');
        $fallbackIncomeAcc = $this->resolveSystemAccount($sale->company_id, 'COMM_INC');

        $partyAcc = $sale->customer_id
            ? $this->resolveCustomerDebtorLedger($sale->company_id, (int) $sale->customer_id)
            : ($sale->payment_mode === \App\Enums\PaymentMode::UPI ? $bankAcc : $cashAcc);

        if (! $partyAcc || ! $commCtrlAcc || ! $salesAcc) {
            return null;
        }

        $voucherLines = [];
        $totalDec = number_format((float) $sale->total, 2, '.', '');

        if (bccomp($totalDec, '0.00', 2) > 0) {
            $voucherLines[] = [
                'account_id' => $partyAcc->id,
                'party_id' => $sale->customer_id,
                'debit' => $totalDec,
                'narration' => "Sale Bill {$sale->bill_no}",
                'bill_no' => $sale->bill_no,
            ];
        } else {
            $voucherLines[] = [
                'account_id' => $partyAcc->id,
                'party_id' => $sale->customer_id,
                'credit' => ltrim($totalDec, '-'),
                'narration' => "Sale Return {$sale->bill_no}",
                'bill_no' => $sale->bill_no,
            ];
        }

        foreach ($sale->lines as $line) {
            $amt = number_format((float) $line->amount, 2, '.', '');
            if (bccomp($amt, '0.00', 2) <= 0) {
                continue;
            }

            $isCommission = $line->lot && $line->lot->purchase_mode === \App\Enums\PurchaseMode::COMMISSION;
            $targetAcc = $isCommission ? $commCtrlAcc : $salesAcc;

            if ($line->is_return) {
                $voucherLines[] = [
                    'account_id' => $targetAcc->id,
                    'party_id' => $line->supplier_id,
                    'debit' => $amt,
                    'narration' => "Return {$sale->bill_no} (Line #{$line->line_no})",
                    'ref_type' => \App\Models\SaleLine::class,
                    'ref_id' => $line->id,
                ];
            } else {
                $voucherLines[] = [
                    'account_id' => $targetAcc->id,
                    'party_id' => $line->supplier_id,
                    'credit' => $amt,
                    'narration' => "Sale {$sale->bill_no} (Line #{$line->line_no})",
                    'ref_type' => \App\Models\SaleLine::class,
                    'ref_id' => $line->id,
                ];
            }
        }

        foreach ($sale->charges as $sc) {
            $cAmt = number_format((float) $sc->amount, 2, '.', '');
            if (bccomp($cAmt, '0.00', 2) <= 0) {
                continue;
            }
            $accId = $sc->charge?->account_head_id ?: $fallbackIncomeAcc?->id;
            if (! $accId) {
                continue;
            }
            $voucherLines[] = [
                'account_id' => $accId,
                'credit' => $cAmt,
                'narration' => ($sc->charge?->name ?? 'Charge') . " on {$sale->bill_no}",
            ];
        }

        $discount = number_format((float) $sale->discount, 2, '.', '');
        if (bccomp($discount, '0.00', 2) > 0 && $discAcc) {
            $voucherLines[] = [
                'account_id' => $discAcc->id,
                'debit' => $discount,
                'narration' => "Discount on {$sale->bill_no}",
            ];
        }

        $roundOff = number_format((float) $sale->round_off, 2, '.', '');
        if (bccomp($roundOff, '0.00', 2) !== 0 && $roundAcc) {
            if (bccomp($roundOff, '0.00', 2) > 0) {
                $voucherLines[] = ['account_id' => $roundAcc->id, 'credit' => $roundOff, 'narration' => "Round off {$sale->bill_no}"];
            } else {
                $voucherLines[] = ['account_id' => $roundAcc->id, 'debit' => ltrim($roundOff, '-'), 'narration' => "Round off {$sale->bill_no}"];
            }
        }

        $gstOutTotal = number_format((float) ($sale->total_gst_amount ?? 0), 2, '.', '');
        if (bccomp($gstOutTotal, '0.00', 2) > 0) {
            $gstOutAcc = $this->resolveSystemAccount($sale->company_id, 'GST_OUT') ?? $fallbackIncomeAcc;
            if ($gstOutAcc) {
                $voucherLines[] = [
                    'account_id' => $gstOutAcc->id,
                    'credit' => $gstOutTotal,
                    'narration' => "GST Output on {$sale->bill_no}",
                ];
            }
        }

        // Immediate Cash / UPI receipt against Customer Debtor Ledger
        if ($sale->customer_id && bccomp((string) $sale->paid_amount, '0.00', 2) > 0) {
            if ($sale->payments->isNotEmpty()) {
                foreach ($sale->payments as $pmt) {
                    $pAmt = number_format((float) $pmt->amount, 2, '.', '');
                    if (bccomp($pAmt, '0.00', 2) <= 0) {
                        continue;
                    }
                    $payAcc = $pmt->mode === \App\Enums\PaymentMode::UPI ? ($bankAcc ?? $cashAcc) : $cashAcc;
                    if ($payAcc) {
                        $voucherLines[] = ['account_id' => $payAcc->id, 'debit' => $pAmt, 'narration' => "Payment ({$pmt->mode->value}) {$sale->bill_no}"];
                        $voucherLines[] = ['account_id' => $partyAcc->id, 'party_id' => $sale->customer_id, 'credit' => $pAmt, 'narration' => "Payment received {$sale->bill_no}", 'bill_no' => $sale->bill_no];
                    }
                }
            } elseif ($cashAcc) {
                $pAmt = number_format((float) $sale->paid_amount, 2, '.', '');
                $payAcc = $sale->payment_mode === \App\Enums\PaymentMode::UPI ? ($bankAcc ?? $cashAcc) : $cashAcc;
                $voucherLines[] = ['account_id' => $payAcc->id, 'debit' => $pAmt, 'narration' => "Cash/UPI on {$sale->bill_no}"];
                $voucherLines[] = ['account_id' => $partyAcc->id, 'party_id' => $sale->customer_id, 'credit' => $pAmt, 'narration' => "Received on {$sale->bill_no}", 'bill_no' => $sale->bill_no];
            }
        }

        return $this->post(
            $voucherLines,
            VoucherType::SALE,
            $sale->date,
            "Sale Bill {$sale->bill_no}",
            $sale,
            $sale->branch_id,
            $sale->company_id
        );
    }

    protected function resolveCustomerDebtorLedger(int $companyId, int $customerId): ?Account
    {
        $ledger = Account::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->where('party_id', $customerId)
            ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Debtors'))
            ->first();

        if ($ledger) {
            return $ledger;
        }

        $party = \App\Models\Party::withoutGlobalScope('company')->find($customerId);
        if (! $party) {
            return null;
        }

        app(AccountService::class)->createLedgersForParty($party);

        return Account::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->where('party_id', $customerId)
            ->orderBy('id')
            ->first();
    }

    /**
     * Post finalised Supplier Patti double-entry voucher:
     * Dr Commission Goods Control (actual customer sale value)
     * Cr Supplier Creditor (net payable), Commission Income, Charges/Mandi Fee,
     * Cr Supplier Advances (adjusted), Cr Rate/Weight Adjustment Income (margin).
     */
    public function postPatti(Model $patti, array $payload = []): ?Voucher
    {
        if (! $patti instanceof \App\Models\Patti) {
            return null;
        }

        $patti->load(['charges.charge', 'supplier']);

        $commCtrlAcc = $this->resolveSystemAccount($patti->company_id, 'COMM_CTRL');
        $commIncAcc = $this->resolveSystemAccount($patti->company_id, 'COMM_INC');
        $mandiFeeAcc = $this->resolveSystemAccount($patti->company_id, 'MANDI_FEE');
        $hammAcc = $this->resolveSystemAccount($patti->company_id, 'HAMM_INC');
        $tulaiAcc = $this->resolveSystemAccount($patti->company_id, 'TULAI_INC');
        $frtAcc = $this->resolveSystemAccount($patti->company_id, 'FRT_INC');
        $supAdvAcc = $this->resolveSystemAccount($patti->company_id, 'SUP_ADV');
        $rateAdjAcc = $this->resolveSystemAccount($patti->company_id, 'RATE_ADJ');
        $supplierLedger = $this->resolveSupplierCreditorLedger($patti->company_id, (int) $patti->supplier_id);

        if (! $commCtrlAcc || ! $supplierLedger) {
            return null;
        }

        $lines = [];
        $actualGross = number_format((float) $patti->actual_gross_amount, 2, '.', '');
        if (bccomp($actualGross, '0.00', 2) > 0) {
            $lines[] = [
                'account_id' => $commCtrlAcc->id,
                'party_id' => $patti->supplier_id,
                'debit' => $actualGross,
                'narration' => "Patti {$patti->patti_no} Commission Goods Cleared",
            ];
        }

        $netPayable = number_format((float) $patti->net_payable, 2, '.', '');
        if (bccomp($netPayable, '0.00', 2) > 0) {
            $lines[] = [
                'account_id' => $supplierLedger->id,
                'party_id' => $patti->supplier_id,
                'credit' => $netPayable,
                'narration' => "Patti {$patti->patti_no} Net Payable",
                'bill_no' => $patti->patti_no,
            ];
        }

        $comm = number_format((float) $patti->total_commission, 2, '.', '');
        if (bccomp($comm, '0.00', 2) > 0 && $commIncAcc) {
            $lines[] = [
                'account_id' => $commIncAcc->id,
                'party_id' => $patti->supplier_id,
                'credit' => $comm,
                'narration' => "Commission on {$patti->patti_no}",
            ];
        }

        foreach ($patti->charges as $pc) {
            if ($pc->is_commission) {
                continue;
            }
            $cAmt = number_format((float) $pc->amount, 2, '.', '');
            if (bccomp($cAmt, '0.00', 2) <= 0) {
                continue;
            }
            $lower = strtolower($pc->name);
            $acc = $pc->charge?->account_head_id
                ? Account::withoutGlobalScope('company')->find($pc->charge->account_head_id)
                : (str_contains($lower, 'mandi') ? $mandiFeeAcc
                    : (str_contains($lower, 'hamm') ? $hammAcc
                        : (str_contains($lower, 'tulai') ? $tulaiAcc
                            : (str_contains($lower, 'freight') ? $frtAcc : $commIncAcc))));

            if ($acc) {
                $lines[] = [
                    'account_id' => $acc->id,
                    'credit' => $cAmt,
                    'narration' => "{$pc->name} on {$patti->patti_no}",
                ];
            }
        }

        $adv = number_format((float) $patti->advance_adjusted, 2, '.', '');
        if (bccomp($adv, '0.00', 2) > 0 && $supAdvAcc) {
            $lines[] = [
                'account_id' => $supAdvAcc->id,
                'party_id' => $patti->supplier_id,
                'credit' => $adv,
                'narration' => "Advance adjusted on {$patti->patti_no}",
            ];
        }

        $other = number_format((float) $patti->other_deductions, 2, '.', '');
        if (bccomp($other, '0.00', 2) > 0 && $rateAdjAcc) {
            $lines[] = [
                'account_id' => $rateAdjAcc->id,
                'credit' => $other,
                'narration' => "Other deductions on {$patti->patti_no}",
            ];
        }

        $margin = number_format((float) $patti->adjustment_margin, 2, '.', '');
        if (bccomp($margin, '0.00', 2) > 0 && $rateAdjAcc) {
            $lines[] = [
                'account_id' => $rateAdjAcc->id,
                'credit' => $margin,
                'narration' => "Rate/Weight adjustment margin on {$patti->patti_no}",
            ];
        } elseif (bccomp($margin, '0.00', 2) < 0 && $rateAdjAcc) {
            $lines[] = [
                'account_id' => $rateAdjAcc->id,
                'debit' => ltrim($margin, '-'),
                'narration' => "Rate/Weight adjustment diff on {$patti->patti_no}",
            ];
        }

        return $this->post(
            $lines,
            VoucherType::PATTI,
            $patti->patti_date,
            "Supplier Patti {$patti->patti_no}",
            $patti,
            $patti->branch_id,
            $patti->company_id
        );
    }

    public function postPattiPayment(\App\Models\Patti $patti, \App\Models\PattiPayment $payment): ?Voucher
    {
        $amt = number_format((float) $payment->amount, 2, '.', '');
        if (bccomp($amt, '0.00', 2) <= 0) {
            return null;
        }

        $supplierLedger = $this->resolveSupplierCreditorLedger($patti->company_id, (int) $patti->supplier_id);
        $payCode = $payment->mode === \App\Enums\PaymentMode::CASH ? 'CASH' : 'BANK';
        $payAcc = $this->resolveSystemAccount($patti->company_id, $payCode);

        if (! $supplierLedger || ! $payAcc) {
            return null;
        }

        return $this->post(
            [
                [
                    'account_id' => $supplierLedger->id,
                    'party_id' => $patti->supplier_id,
                    'debit' => $amt,
                    'narration' => "Patti payment {$patti->patti_no}",
                    'bill_no' => $patti->patti_no,
                ],
                [
                    'account_id' => $payAcc->id,
                    'credit' => $amt,
                    'narration' => "Paid to supplier against {$patti->patti_no}",
                ],
            ],
            VoucherType::PAYMENT,
            $payment->date,
            "Patti Payment - {$patti->patti_no}",
            $patti,
            $patti->branch_id,
            $patti->company_id
        );
    }

    /**
     * Post Ugrahi Receipt voucher (Dr Cash / Bank, Cr Customer Debtor Ledger).
     */
    public function postReceipt(Model $receipt, array $payload = []): ?Voucher
    {
        if (! $receipt instanceof \App\Models\Receipt) {
            return null;
        }

        $amt = number_format((float) $receipt->amount, 2, '.', '');
        if (bccomp($amt, '0.00', 2) <= 0) {
            return null;
        }

        $payCode = $receipt->mode === \App\Enums\ReceiptMode::CASH ? 'CASH' : 'BANK';
        $payAcc = $this->resolveSystemAccount($receipt->company_id, $payCode);
        $customerLedger = $this->resolveCustomerDebtorLedger($receipt->company_id, (int) $receipt->party_id);

        if (! $payAcc || ! $customerLedger) {
            return null;
        }

        return $this->post(
            [
                [
                    'account_id' => $payAcc->id,
                    'debit' => $amt,
                    'narration' => "Receipt {$receipt->receipt_no} ({$receipt->mode->value})",
                ],
                [
                    'account_id' => $customerLedger->id,
                    'party_id' => $receipt->party_id,
                    'credit' => $amt,
                    'narration' => "Ugrahi Receipt {$receipt->receipt_no}",
                    'bill_no' => $receipt->receipt_no,
                ],
            ],
            VoucherType::RECEIPT,
            $receipt->date,
            "Ugrahi Receipt - {$receipt->receipt_no}",
            $receipt,
            $receipt->branch_id,
            $receipt->company_id
        );
    }

    /**
     * Post approved Bad Debt write-off (Dr Bad Debts, Cr Customer Debtor Ledger).
     */
    public function postBadDebtWriteOff(\App\Models\BadDebtWriteOff $writeOff): ?Voucher
    {
        $amt = number_format((float) $writeOff->amount, 2, '.', '');
        if (bccomp($amt, '0.00', 2) <= 0) {
            return null;
        }

        $badDebtAcc = $this->resolveSystemAccount($writeOff->company_id, 'BAD_DEBTS');
        $customerLedger = $this->resolveCustomerDebtorLedger($writeOff->company_id, (int) $writeOff->party_id);

        if (! $badDebtAcc || ! $customerLedger) {
            return null;
        }

        return $this->post(
            [
                [
                    'account_id' => $badDebtAcc->id,
                    'party_id' => $writeOff->party_id,
                    'debit' => $amt,
                    'narration' => "Bad Debt Write-Off {$writeOff->write_off_no}: {$writeOff->reason}",
                ],
                [
                    'account_id' => $customerLedger->id,
                    'party_id' => $writeOff->party_id,
                    'credit' => $amt,
                    'narration' => "Bad Debt Write-Off {$writeOff->write_off_no}",
                ],
            ],
            VoucherType::JOURNAL,
            $writeOff->date,
            "Bad Debt Write-Off - {$writeOff->write_off_no}",
            $writeOff,
            $writeOff->branch_id,
            $writeOff->company_id
        );
    }

    /**
     * @todo Implement full supplier/expense payment posting when M07/M11 modules are built.
     */
    public function postPayment(Model $payment, array $payload = []): ?Voucher
    {
        return null;
    }

    /**
     * Post an approved Expense voucher (Dr Expense Account, Cr Cash / Bank).
     */
    public function postExpense(Model $expense, array $payload = []): ?Voucher
    {
        if (! $expense instanceof \App\Models\Expense) {
            return null;
        }

        $amt = number_format((float) $expense->amount, 2, '.', '');
        if (bccomp($amt, '0.00', 2) <= 0) {
            return null;
        }

        $expense->loadMissing('expenseHead');
        $headName = strtolower((string) ($expense->expenseHead?->name ?? ''));
        $drCode = str_contains($headName, 'rent') ? 'RENT'
            : (str_contains($headName, 'elec') ? 'ELEC'
                : (str_contains($headName, 'veh') || $expense->vehicle_id ? 'VEH_EXP' : 'TEA_MISC'));

        $drAcc = $this->resolveSystemAccount($expense->company_id, $drCode)
            ?? $this->resolveSystemAccount($expense->company_id, 'TEA_MISC');
        $crCode = in_array($expense->payment_mode, ['bank', 'upi'], true) ? 'BANK' : 'CASH';
        $crAcc = $this->resolveSystemAccount($expense->company_id, $crCode);

        if (! $drAcc || ! $crAcc) {
            return null;
        }

        return $this->post(
            [
                [
                    'account_id' => $drAcc->id,
                    'debit' => $amt,
                    'narration' => ($expense->expenseHead?->name ?? 'Expense') . " ({$expense->expense_no})",
                ],
                [
                    'account_id' => $crAcc->id,
                    'credit' => $amt,
                    'narration' => "Paid {$expense->expense_no}",
                ],
            ],
            VoucherType::EXPENSE,
            $expense->date,
            "Expense - {$expense->expense_no}",
            $expense,
            $expense->branch_id,
            $expense->company_id
        );
    }

    /**
     * Post outright purchase from an inward challan line (Dr Purchases, Cr Supplier Creditor).
     */
    public function postChallanPurchase(\App\Models\Challan $challan, \App\Models\ChallanLine $line): ?Voucher
    {
        $amount = number_format((float) $line->amount, 2, '.', '');
        if ($line->purchase_mode !== \App\Enums\PurchaseMode::OUTRIGHT || bccomp($amount, '0.00', 2) <= 0) {
            return null;
        }

        $purchaseAcc = $this->resolveSystemAccount($challan->company_id, 'PURCH');
        $supplierLedger = $this->resolveSupplierCreditorLedger($challan->company_id, (int) $line->supplier_id);

        if (! $purchaseAcc || ! $supplierLedger) {
            return null;
        }

        return $this->post(
            [
                [
                    'account_id' => $purchaseAcc->id,
                    'party_id' => $line->supplier_id,
                    'debit' => $amount,
                    'narration' => "Outright purchase {$challan->challan_no} (Line #{$line->line_no})",
                    'ref_type' => \App\Models\ChallanLine::class,
                    'ref_id' => $line->id,
                ],
                [
                    'account_id' => $supplierLedger->id,
                    'party_id' => $line->supplier_id,
                    'credit' => $amount,
                    'narration' => "Outright purchase {$challan->challan_no} (Line #{$line->line_no})",
                    'ref_type' => \App\Models\ChallanLine::class,
                    'ref_id' => $line->id,
                ],
            ],
            VoucherType::JOURNAL,
            $challan->date,
            "Outright Purchase - Challan {$challan->challan_no}",
            $challan,
            $challan->branch_id,
            $challan->company_id
        );
    }

    /**
     * Post supplier cash advance given on inward challan (Dr Supplier Advances, Cr Cash in Hand).
     */
    public function postSupplierAdvance(\App\Models\Challan $challan, \App\Models\ChallanLine $line): ?Voucher
    {
        $advance = number_format((float) $line->advance_given, 2, '.', '');
        if (bccomp($advance, '0.00', 2) <= 0) {
            return null;
        }

        $advAcc = $this->resolveSystemAccount($challan->company_id, 'SUP_ADV');
        $cashAcc = $this->resolveSystemAccount($challan->company_id, 'CASH');

        if (! $advAcc || ! $cashAcc) {
            return null;
        }

        return $this->post(
            [
                [
                    'account_id' => $advAcc->id,
                    'party_id' => $line->supplier_id,
                    'debit' => $advance,
                    'narration' => "Supplier advance on {$challan->challan_no}",
                    'ref_type' => \App\Models\ChallanLine::class,
                    'ref_id' => $line->id,
                ],
                [
                    'account_id' => $cashAcc->id,
                    'party_id' => $line->supplier_id,
                    'credit' => $advance,
                    'narration' => "Cash advance paid on {$challan->challan_no}",
                    'ref_type' => \App\Models\ChallanLine::class,
                    'ref_id' => $line->id,
                ],
            ],
            VoucherType::PAYMENT,
            $challan->date,
            "Supplier Advance - Challan {$challan->challan_no}",
            $challan,
            $challan->branch_id,
            $challan->company_id
        );
    }

    /**
     * Post driver freight paid in cash on inward challan (Dr Freight Recoverable / Vehicle Expense, Cr Cash in Hand).
     */
    public function postChallanFreightCash(\App\Models\Challan $challan): ?Voucher
    {
        $cashFreight = number_format((float) $challan->freight_paid_cash, 2, '.', '');
        if (bccomp($cashFreight, '0.00', 2) <= 0) {
            return null;
        }

        $debitCode = $challan->freight_paid_by === \App\Enums\FreightPaidBy::SUPPLIER ? 'FRT_INC' : 'VEH_EXP';
        $debitAcc = $this->resolveSystemAccount($challan->company_id, $debitCode);
        $cashAcc = $this->resolveSystemAccount($challan->company_id, 'CASH');

        if (! $debitAcc || ! $cashAcc) {
            return null;
        }

        return $this->post(
            [
                [
                    'account_id' => $debitAcc->id,
                    'debit' => $cashFreight,
                    'narration' => "Freight paid cash on {$challan->challan_no}",
                ],
                [
                    'account_id' => $cashAcc->id,
                    'credit' => $cashFreight,
                    'narration' => "Cash freight paid to driver on {$challan->challan_no}",
                ],
            ],
            VoucherType::PAYMENT,
            $challan->date,
            "Challan Freight Cash - {$challan->challan_no}",
            $challan,
            $challan->branch_id,
            $challan->company_id
        );
    }

    /**
     * Post lost crate charge to Party Ledger (Dr Party, Cr Crate Deposit).
     */
    public function postCrateLostCharge(\App\Models\CrateTransaction $tx): ?Voucher
    {
        $amount = number_format((float) $tx->charge_amount, 2, '.', '');
        if (! $tx->party_id || bccomp($amount, '0.00', 2) <= 0) {
            return null;
        }

        $crateDepAcc = $this->resolveSystemAccount($tx->company_id, 'CRATE_DEP');
        $partyAcc = $tx->party_type === 'supplier'
            ? $this->resolveSupplierCreditorLedger($tx->company_id, (int) $tx->party_id)
            : $this->resolveCustomerDebtorLedger($tx->company_id, (int) $tx->party_id);

        if (! $crateDepAcc || ! $partyAcc) {
            return null;
        }

        return $this->post(
            [
                [
                    'account_id' => $partyAcc->id,
                    'party_id' => $tx->party_id,
                    'debit' => $amount,
                    'narration' => $tx->remarks ?: 'Lost crate charge',
                    'ref_type' => \App\Models\CrateTransaction::class,
                    'ref_id' => $tx->id,
                ],
                [
                    'account_id' => $crateDepAcc->id,
                    'party_id' => $tx->party_id,
                    'credit' => $amount,
                    'narration' => $tx->remarks ?: 'Lost crate recovery',
                    'ref_type' => \App\Models\CrateTransaction::class,
                    'ref_id' => $tx->id,
                ],
            ],
            VoucherType::DEBIT_NOTE,
            $tx->date,
            $tx->remarks ?: 'Lost Crate Charge',
            $tx,
            $tx->branch_id,
            $tx->company_id
        );
    }

    /**
     * Cancel all active posted vouchers linked to a source model (e.g., before re-posting on Challan edit/delete).
     */
    public function cancelSourceVouchers(Model $source, string $reason = 'Source updated'): void
    {
        $vouchers = Voucher::withoutGlobalScope('company')
            ->where('source_type', $source->getMorphClass())
            ->where('source_id', $source->getKey())
            ->where('status', VoucherStatus::POSTED)
            ->get();

        foreach ($vouchers as $voucher) {
            $this->cancel($voucher, $reason);
        }
    }

    protected function resolveSystemAccount(int $companyId, string $code): ?Account
    {
        return Account::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->where('code', $code)
            ->first();
    }

    protected function resolveSupplierCreditorLedger(int $companyId, int $supplierId): ?Account
    {
        $ledger = Account::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->where('party_id', $supplierId)
            ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Creditors'))
            ->first();

        if ($ledger) {
            return $ledger;
        }

        $party = \App\Models\Party::withoutGlobalScope('company')->find($supplierId);
        if (! $party) {
            return null;
        }

        app(AccountService::class)->createLedgersForParty($party);

        return Account::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->where('party_id', $supplierId)
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Post Retail Purchase Bill:
     * Dr Purchases (sub_total) + Dr GST Input (gst_amount)
     * Cr Supplier Creditor Ledger (total)
     */
    public function postRetailPurchase(\App\Models\RetailPurchase $purchase): ?Voucher
    {
        $purchAcc = $this->resolveSystemAccount($purchase->company_id, 'PURCH');
        $gstInAcc = $this->resolveSystemAccount($purchase->company_id, 'GST_IN');
        $supplierLedger = $this->resolveSupplierCreditorLedger($purchase->company_id, (int) $purchase->supplier_id);

        if (! $purchAcc || ! $supplierLedger) {
            return null;
        }

        $subTotal = number_format((float) $purchase->sub_total, 2, '.', '');
        $gstAmt = number_format((float) $purchase->gst_amount, 2, '.', '');
        $total = number_format((float) $purchase->total, 2, '.', '');

        if (bccomp($total, '0.00', 2) <= 0) {
            return null;
        }

        $lines = [];
        if (bccomp($gstAmt, '0.00', 2) > 0 && $gstInAcc) {
            $lines[] = [
                'account_id' => $purchAcc->id,
                'debit' => $subTotal,
                'narration' => "Retail Purchase {$purchase->bill_no}",
            ];
            $lines[] = [
                'account_id' => $gstInAcc->id,
                'debit' => $gstAmt,
                'narration' => "GST Input on {$purchase->bill_no}",
            ];
        } else {
            $lines[] = [
                'account_id' => $purchAcc->id,
                'debit' => $total,
                'narration' => "Retail Purchase {$purchase->bill_no}",
            ];
        }

        $lines[] = [
            'account_id' => $supplierLedger->id,
            'party_id' => $purchase->supplier_id,
            'credit' => $total,
            'narration' => "Retail Purchase {$purchase->bill_no}",
            'bill_no' => $purchase->bill_no,
        ];

        return $this->post(
            $lines,
            VoucherType::PURCHASE,
            $purchase->date,
            "Retail Purchase {$purchase->bill_no}",
            $purchase,
            $purchase->branch_id,
            $purchase->company_id
        );
    }

    /**
     * Post Retail POS Sale or Return:
     * Normal Sale:
     *   Dr Cash (cash_paid - change_returned)
     *   Dr Bank (upi_paid + card_paid)
     *   Dr Customer Debtor (credit_amount)
     *   Dr Discount Allowed (item_discount_total + bill_discount + loyalty_redeemed_amount)
     *   Cr Sales (sub_total)
     *   Cr GST Output (gst_amount)
     */
    public function postRetailSale(\App\Models\RetailSale $sale): ?Voucher
    {
        $salesAcc = $this->resolveSystemAccount($sale->company_id, 'SALES');
        $cashAcc = $this->resolveSystemAccount($sale->company_id, 'CASH');
        $bankAcc = $this->resolveSystemAccount($sale->company_id, 'BANK') ?? $cashAcc;
        $gstOutAcc = $this->resolveSystemAccount($sale->company_id, 'GST_OUT');
        $discAcc = $this->resolveSystemAccount($sale->company_id, 'DISC_ALL');

        if (! $salesAcc || ! $cashAcc || bccomp(number_format((float) $sale->total, 2, '.', ''), '0.00', 2) <= 0) {
            return null;
        }

        $subTotal = number_format((float) $sale->sub_total, 2, '.', '');
        $gstAmt = number_format((float) $sale->gst_amount, 2, '.', '');
        $discTotal = bcadd(
            bcadd(
                number_format((float) $sale->item_discount_total, 2, '.', ''),
                number_format((float) $sale->bill_discount, 2, '.', ''),
                2
            ),
            number_format((float) $sale->loyalty_redeemed_amount, 2, '.', ''),
            2
        );

        $netCash = bcsub(
            number_format((float) $sale->cash_paid, 2, '.', ''),
            number_format((float) $sale->change_returned, 2, '.', ''),
            2
        );
        $digitalPaid = bcadd(
            number_format((float) $sale->upi_paid, 2, '.', ''),
            number_format((float) $sale->card_paid, 2, '.', ''),
            2
        );
        $creditAmt = number_format((float) $sale->credit_amount, 2, '.', '');

        $isReturn = (bool) $sale->is_return;
        $lines = [];

        if (! $isReturn) {
            if (bccomp($netCash, '0.00', 2) > 0) {
                $lines[] = ['account_id' => $cashAcc->id, 'debit' => $netCash, 'narration' => "POS Cash {$sale->bill_no}"];
            }
            if (bccomp($digitalPaid, '0.00', 2) > 0) {
                $lines[] = ['account_id' => $bankAcc->id, 'debit' => $digitalPaid, 'narration' => "POS UPI/Card {$sale->bill_no}"];
            }
            if (bccomp($creditAmt, '0.00', 2) > 0 && $sale->customer_id) {
                $custLedger = $this->resolveCustomerDebtorLedger($sale->company_id, (int) $sale->customer_id);
                if ($custLedger) {
                    $lines[] = [
                        'account_id' => $custLedger->id,
                        'party_id' => $sale->customer_id,
                        'debit' => $creditAmt,
                        'narration' => "POS Credit {$sale->bill_no}",
                        'bill_no' => $sale->bill_no,
                    ];
                }
            }

            if (bccomp($discTotal, '0.00', 2) > 0 && $discAcc) {
                $lines[] = ['account_id' => $discAcc->id, 'debit' => $discTotal, 'narration' => "POS Discount/Loyalty {$sale->bill_no}"];
                $salesCredit = $subTotal;
            } else {
                $salesCredit = bcsub($subTotal, $discTotal, 2);
            }

            if (bccomp($gstAmt, '0.00', 2) > 0 && $gstOutAcc) {
                $lines[] = ['account_id' => $salesAcc->id, 'credit' => $salesCredit, 'narration' => "POS Sales {$sale->bill_no}"];
                $lines[] = ['account_id' => $gstOutAcc->id, 'credit' => $gstAmt, 'narration' => "POS GST Output {$sale->bill_no}"];
            } else {
                $lines[] = ['account_id' => $salesAcc->id, 'credit' => bcadd($salesCredit, $gstAmt, 2), 'narration' => "POS Sales {$sale->bill_no}"];
            }
        } else {
            if (bccomp($netCash, '0.00', 2) > 0) {
                $lines[] = ['account_id' => $cashAcc->id, 'credit' => $netCash, 'narration' => "POS Return Cash {$sale->bill_no}"];
            }
            if (bccomp($digitalPaid, '0.00', 2) > 0) {
                $lines[] = ['account_id' => $bankAcc->id, 'credit' => $digitalPaid, 'narration' => "POS Return UPI/Card {$sale->bill_no}"];
            }
            if (bccomp($creditAmt, '0.00', 2) > 0 && $sale->customer_id) {
                $custLedger = $this->resolveCustomerDebtorLedger($sale->company_id, (int) $sale->customer_id);
                if ($custLedger) {
                    $lines[] = [
                        'account_id' => $custLedger->id,
                        'party_id' => $sale->customer_id,
                        'credit' => $creditAmt,
                        'narration' => "POS Return Credit {$sale->bill_no}",
                        'bill_no' => $sale->bill_no,
                    ];
                }
            }

            if (bccomp($discTotal, '0.00', 2) > 0 && $discAcc) {
                $lines[] = ['account_id' => $discAcc->id, 'credit' => $discTotal, 'narration' => "POS Return Discount {$sale->bill_no}"];
                $salesDebit = $subTotal;
            } else {
                $salesDebit = bcsub($subTotal, $discTotal, 2);
            }

            if (bccomp($gstAmt, '0.00', 2) > 0 && $gstOutAcc) {
                $lines[] = ['account_id' => $salesAcc->id, 'debit' => $salesDebit, 'narration' => "POS Return {$sale->bill_no}"];
                $lines[] = ['account_id' => $gstOutAcc->id, 'debit' => $gstAmt, 'narration' => "POS Return GST {$sale->bill_no}"];
            } else {
                $lines[] = ['account_id' => $salesAcc->id, 'debit' => bcadd($salesDebit, $gstAmt, 2), 'narration' => "POS Return {$sale->bill_no}"];
            }
        }

        if ($lines === []) {
            return null;
        }

        return $this->post(
            $lines,
            $isReturn ? VoucherType::CREDIT_NOTE : VoucherType::SALE,
            $sale->date,
            ($isReturn ? 'POS Return ' : 'POS Sale ') . $sale->bill_no,
            $sale,
            $sale->branch_id,
            $sale->company_id
        );
    }
}
