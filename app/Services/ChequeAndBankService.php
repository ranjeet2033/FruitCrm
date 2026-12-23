<?php

namespace App\Services;

use App\Enums\ChequeDirection;
use App\Enums\ChequeStatus;
use App\Enums\PaymentMode;
use App\Enums\ReceiptMode;
use App\Enums\RiskRating;
use App\Enums\VoucherStatus;
use App\Enums\VoucherType;
use App\Models\Account;
use App\Models\BankStatementLine;
use App\Models\Cheque;
use App\Models\Party;
use App\Models\Receipt;
use App\Models\Sale;
use App\Models\Voucher;
use App\Support\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ChequeAndBankService extends BaseService
{
    public function recordCheque(array $data): Cheque
    {
        if (trim((string) ($data['cheque_no'] ?? '')) === '' || (float) ($data['amount'] ?? 0) <= 0) {
            throw ValidationException::withMessages(['amount' => 'Cheque number and positive amount are required.']);
        }

        $companyId = (int) ($data['company_id'] ?? TenantContext::companyId());
        $branchId = isset($data['branch_id']) ? (int) $data['branch_id'] : TenantContext::branchId();

        return $this->transaction(function () use ($data, $companyId, $branchId): Cheque {
            $date = $data['cheque_date'] ?? now()->toDateString();
            $fy = $this->assertPeriodOpen($date, $companyId, $branchId);

            $dir = ($data['direction'] ?? 'received') === 'issued'
                ? ChequeDirection::ISSUED
                : ChequeDirection::RECEIVED;

            return Cheque::withoutGlobalScope('company')->create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'financial_year_id' => $fy->id,
                'direction' => $dir,
                'party_id' => ! empty($data['party_id']) ? (int) $data['party_id'] : null,
                'bank_id' => ! empty($data['bank_id']) ? (int) $data['bank_id'] : null,
                'bank_name' => $data['bank_name'] ?? null,
                'cheque_no' => (string) $data['cheque_no'],
                'cheque_date' => $this->parseDate($date)->toDateString(),
                'amount' => number_format((float) $data['amount'], 2, '.', ''),
                'status' => $dir === ChequeDirection::ISSUED ? ChequeStatus::ISSUED : ChequeStatus::RECEIVED,
                'receipt_id' => $data['receipt_id'] ?? null,
                'remarks' => $data['remarks'] ?? null,
            ]);
        });
    }

    public function depositCheque(Cheque $cheque, int $bankId, ?string $date = null): Cheque
    {
        return $this->transaction(function () use ($cheque, $bankId, $date): Cheque {
            $locked = Cheque::withoutGlobalScope('company')->lockForUpdate()->findOrFail($cheque->id);
            if (in_array($locked->status, [ChequeStatus::CLEARED, ChequeStatus::BOUNCED, ChequeStatus::CANCELLED], true)) {
                throw ValidationException::withMessages(['cheque' => 'Cannot deposit a cheque that is already cleared, bounced, or cancelled.']);
            }

            $locked->update([
                'bank_id' => $bankId,
                'status' => ChequeStatus::DEPOSITED,
                'deposited_date' => $this->parseDate($date ?? now()->toDateString())->toDateString(),
            ]);

            return $locked->fresh();
        });
    }

    public function clearCheque(Cheque $cheque, ?string $date = null): Cheque
    {
        return $this->transaction(function () use ($cheque, $date): Cheque {
            $locked = Cheque::withoutGlobalScope('company')->lockForUpdate()->findOrFail($cheque->id);
            if ($locked->status === ChequeStatus::CLEARED) {
                throw ValidationException::withMessages(['cheque' => 'This cheque is already cleared.']);
            }
            if (in_array($locked->status, [ChequeStatus::BOUNCED, ChequeStatus::CANCELLED], true)) {
                throw ValidationException::withMessages(['cheque' => 'Cannot clear a bounced or cancelled cheque.']);
            }
            $clearDate = $this->parseDate($date ?? now()->toDateString())->toDateString();

            if ($locked->direction === ChequeDirection::RECEIVED && $locked->party_id && ! $locked->receipt_id) {
                $receipt = app(CollectionService::class)->createReceipt([
                    'date' => $clearDate,
                    'party_id' => $locked->party_id,
                    'mode' => ReceiptMode::CHEQUE->value,
                    'amount' => $locked->amount,
                    'ref_no' => $locked->cheque_no,
                    'remarks' => "Cheque {$locked->cheque_no} cleared",
                ]);
                $locked->receipt_id = $receipt->id;
                $locked->voucher_id = $receipt->voucher_id;
            }

            $locked->status = ChequeStatus::CLEARED;
            $locked->cleared_date = $clearDate;
            $locked->save();

            return $locked->fresh();
        });
    }

    /**
     * Bounce a received cheque: reverses linked Receipt voucher & Sale allocations,
     * posts bounce charge to customer, and flags customer risk rating as C.
     */
    public function bounceCheque(Cheque $cheque, float|int|string $bounceCharge = 0, ?string $date = null, ?string $reason = null): Cheque
    {
        return $this->transaction(function () use ($cheque, $bounceCharge, $date, $reason): Cheque {
            $locked = Cheque::withoutGlobalScope('company')->lockForUpdate()->findOrFail($cheque->id);
            if ($locked->status === ChequeStatus::BOUNCED) {
                throw ValidationException::withMessages(['cheque' => 'This cheque is already marked bounced.']);
            }
            if ($locked->status === ChequeStatus::CANCELLED) {
                throw ValidationException::withMessages(['cheque' => 'Cannot bounce a cancelled cheque.']);
            }
            $bounceDate = $this->parseDate($date ?? now()->toDateString())->toDateString();
            $this->assertPeriodOpen($bounceDate, $locked->company_id, $locked->branch_id);

            $postingService = app(PostingService::class);

            // Reverse linked Receipt voucher and restore Sale paid_amount
            if ($locked->receipt_id) {
                $receipt = Receipt::withoutGlobalScope('company')->with(['allocations', 'voucher'])->find($locked->receipt_id);
                if ($receipt) {
                    if ($receipt->voucher && $receipt->voucher->status === VoucherStatus::POSTED) {
                        $postingService->cancel($receipt->voucher, "Cheque {$locked->cheque_no} bounced");
                    }
                    foreach ($receipt->allocations as $alloc) {
                        if ($alloc->sale_id) {
                            $sale = Sale::withoutGlobalScope('company')->lockForUpdate()->find($alloc->sale_id);
                            if ($sale) {
                                $newPaid = bcsub((string) $sale->paid_amount, (string) $alloc->amount, 2);
                                $sale->update(['paid_amount' => bccomp($newPaid, '0.00', 2) > 0 ? $newPaid : '0.00']);
                            }
                        }
                    }
                }
            } elseif ($locked->voucher_id) {
                $v = Voucher::withoutGlobalScope('company')->find($locked->voucher_id);
                if ($v && $v->status === VoucherStatus::POSTED) {
                    $postingService->cancel($v, "Cheque {$locked->cheque_no} bounced");
                }
            }

            // Post bounce charge if > 0
            $chargeDec = number_format((float) $bounceCharge, 2, '.', '');
            if ($locked->party_id && bccomp($chargeDec, '0.00', 2) > 0) {
                $debtor = Account::withoutGlobalScope('company')
                    ->where('company_id', $locked->company_id)
                    ->where('party_id', $locked->party_id)
                    ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Debtors'))
                    ->first();
                $incAcc = Account::withoutGlobalScope('company')->where('company_id', $locked->company_id)->where('code', 'RATE_ADJ')->first();
                if ($debtor && $incAcc) {
                    $postingService->post(
                        [
                            ['account_id' => $debtor->id, 'party_id' => $locked->party_id, 'debit' => $chargeDec, 'narration' => "Cheque bounce charge ({$locked->cheque_no})"],
                            ['account_id' => $incAcc->id, 'credit' => $chargeDec, 'narration' => "Cheque bounce recovery ({$locked->cheque_no})"],
                        ],
                        VoucherType::DEBIT_NOTE,
                        $bounceDate,
                        "Cheque Bounce Charge - {$locked->cheque_no}",
                        $locked,
                        $locked->branch_id,
                        $locked->company_id
                    );
                }
            }

            // Flag customer risk rating C
            if ($locked->party_id) {
                Party::withoutGlobalScope('company')->where('id', $locked->party_id)->update([
                    'risk_rating' => RiskRating::C->value,
                ]);
            }

            $locked->update([
                'status' => ChequeStatus::BOUNCED,
                'bounced_date' => $bounceDate,
                'bounce_charge' => $chargeDec,
                'remarks' => $reason ?: ($locked->remarks ?: 'Cheque bounced'),
            ]);

            return $locked->fresh(['party']);
        });
    }

    public function cancelCheque(Cheque $cheque, string $reason = 'Cancelled'): Cheque
    {
        return $this->transaction(function () use ($cheque, $reason): Cheque {
            $locked = Cheque::withoutGlobalScope('company')->lockForUpdate()->findOrFail($cheque->id);
            if (in_array($locked->status, [ChequeStatus::CLEARED, ChequeStatus::BOUNCED, ChequeStatus::CANCELLED], true)) {
                throw ValidationException::withMessages(['cheque' => 'Cannot cancel a cheque that is already cleared, bounced, or cancelled.']);
            }

            if ($locked->receipt_id) {
                $receipt = Receipt::withoutGlobalScope('company')->find($locked->receipt_id);
                if ($receipt) {
                    app(CollectionService::class)->cancelReceipt($receipt, $reason);
                }
            }

            $locked->update([
                'status' => ChequeStatus::CANCELLED,
                'remarks' => trim(($locked->remarks ? $locked->remarks . ' | ' : '') . 'Cancelled: ' . $reason),
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Import bank statement CSV (date,description,ref_no,debit,credit) and auto-match vouchers.
     */
    public function importBankStatementCsv(int $bankId, string $csvContent): int
    {
        $companyId = TenantContext::companyId();
        $branchId = TenantContext::branchId();
        $lines = preg_split("/\r\n|\n|\r/", trim($csvContent));
        $imported = 0;

        foreach ($lines as $idx => $raw) {
            if (trim($raw) === '') {
                continue;
            }
            $cols = str_getcsv($raw);
            if ($idx === 0 && ! is_numeric(str_replace(['-', '/'], '', $cols[0] ?? ''))) {
                continue; // skip header
            }
            if (count($cols) < 5) {
                continue;
            }

            $stmtDate = $this->parseDate($cols[0])->toDateString();
            $desc = trim((string) $cols[1]);
            $refNo = trim((string) $cols[2]);
            $debit = number_format((float) $cols[3], 2, '.', '');
            $credit = number_format((float) $cols[4], 2, '.', '');

            // Auto-match suggestion against posted vouchers by amount & date (+/- 5 days)
            $amt = bccomp($credit, '0.00', 2) > 0 ? $credit : $debit;
            $matchedVoucherId = Voucher::withoutGlobalScope('company')
                ->where('company_id', $companyId)
                ->where('status', VoucherStatus::POSTED)
                ->where('total_debit', $amt)
                ->whereDate('date', '>=', date('Y-m-d', strtotime($stmtDate . ' -5 days')))
                ->whereDate('date', '<=', date('Y-m-d', strtotime($stmtDate . ' +5 days')))
                ->value('id');

            BankStatementLine::withoutGlobalScope('company')->create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'bank_id' => $bankId,
                'statement_date' => $stmtDate,
                'description' => $desc,
                'ref_no' => $refNo,
                'debit' => $debit,
                'credit' => $credit,
                'is_reconciled' => false,
                'matched_voucher_id' => $matchedVoucherId,
            ]);
            $imported++;
        }

        return $imported;
    }

    public function reconcileLine(BankStatementLine $line, ?int $voucherId = null): BankStatementLine
    {
        $line->update([
            'is_reconciled' => true,
            'matched_voucher_id' => $voucherId ?? $line->matched_voucher_id,
            'reconciled_at' => now(),
        ]);

        return $line->fresh();
    }

    /**
     * Bank Reconciliation Statement (BRS) summary.
     *
     * @return array<string, mixed>
     */
    public function getBrsSummary(int $bankId): array
    {
        $all = BankStatementLine::query()->with('matchedVoucher')->where('bank_id', $bankId)->orderBy('statement_date')->get();
        $reconciled = $all->where('is_reconciled', true);
        $unreconciled = $all->where('is_reconciled', false);

        $sumNet = function (Collection $rows): string {
            $net = '0.00';
            foreach ($rows as $r) {
                $net = bcadd($net, bcsub((string) $r->credit, (string) $r->debit, 2), 2);
            }

            return $net;
        };

        return [
            'statement_total' => $sumNet($all),
            'reconciled_total' => $sumNet($reconciled),
            'unreconciled_total' => $sumNet($unreconciled),
            'unreconciled_count' => $unreconciled->count(),
            'reconciled_count' => $reconciled->count(),
            'lines' => $all,
        ];
    }

    public function markUpiPaid(Sale $sale, string $refNo, ?string $date = null): Receipt
    {
        return app(CollectionService::class)->createReceipt([
            'date' => $date ?? now()->toDateString(),
            'party_id' => $sale->customer_id,
            'mode' => ReceiptMode::UPI->value,
            'amount' => bcsub((string) $sale->total, (string) $sale->paid_amount, 2),
            'ref_no' => $refNo,
            'remarks' => "UPI Payment against {$sale->bill_no}",
        ], [['sale_id' => $sale->id, 'amount' => bcsub((string) $sale->total, (string) $sale->paid_amount, 2)]]);
    }
}
