<?php

namespace App\Services;

use App\Enums\InterestType;
use App\Enums\LoanStatus;
use App\Enums\PattiStatus;
use App\Enums\PaymentMode;
use App\Enums\VoucherType;
use App\Models\Account;
use App\Models\Party;
use App\Models\Patti;
use App\Models\SupplierAdvance;
use App\Models\SupplierLoan;
use App\Models\SupplierLoanRepayment;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class SupplierFinanceService extends BaseService
{
    public function giveAdvance(array $data): SupplierAdvance
    {
        $companyId = (int) ($data['company_id'] ?? TenantContext::companyId());
        $branchId = isset($data['branch_id']) ? (int) $data['branch_id'] : TenantContext::branchId();
        $supplierId = (int) ($data['supplier_id'] ?? 0);
        $amount = number_format((float) ($data['amount'] ?? 0), 2, '.', '');

        if ($supplierId <= 0 || bccomp($amount, '0.00', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'Valid supplier and positive amount required.']);
        }

        return $this->transaction(function () use ($data, $companyId, $branchId, $supplierId, $amount): SupplierAdvance {
            $date = $data['date'] ?? now()->toDateString();
            $fy = $this->assertPeriodOpen($date, $companyId, $branchId);
            $dateStr = $this->parseDate($date)->toDateString();

            $adv = SupplierAdvance::withoutGlobalScope('company')->create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'financial_year_id' => $fy->id,
                'advance_no' => 'ADV-' . strtoupper(substr(md5((string) microtime(true)), 0, 6)),
                'date' => $dateStr,
                'supplier_id' => $supplierId,
                'mode' => (string) ($data['mode'] ?? 'cash'),
                'amount' => $amount,
                'adjusted_amount' => '0.00',
                'ref_no' => $data['ref_no'] ?? null,
                'challan_id' => $data['challan_id'] ?? null,
                'remarks' => $data['remarks'] ?? null,
            ]);

            $supAdvAcc = Account::withoutGlobalScope('company')->where('company_id', $companyId)->where('code', 'SUP_ADV')->first();
            $payCode = ($data['mode'] ?? 'cash') === 'cash' ? 'CASH' : 'BANK';
            $payAcc = Account::withoutGlobalScope('company')->where('company_id', $companyId)->where('code', $payCode)->first();

            if ($supAdvAcc && $payAcc) {
                $voucher = app(PostingService::class)->post(
                    [
                        ['account_id' => $supAdvAcc->id, 'party_id' => $supplierId, 'debit' => $amount, 'narration' => "Advance {$adv->advance_no}"],
                        ['account_id' => $payAcc->id, 'credit' => $amount, 'narration' => "Advance paid {$adv->advance_no}"],
                    ],
                    VoucherType::PAYMENT,
                    $dateStr,
                    "Supplier Advance - {$adv->advance_no}",
                    $adv,
                    $branchId,
                    $companyId
                );
                $adv->update(['voucher_id' => $voucher->id]);
            }

            return $adv->fresh();
        });
    }

    public function getUnadjustedAdvanceBalance(int $supplierId, ?int $companyId = null): string
    {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $total = SupplierAdvance::withoutGlobalScope('company')
            ->where('company_id', $resolvedCompanyId)
            ->where('supplier_id', $supplierId)
            ->selectRaw('COALESCE(SUM(amount - adjusted_amount), 0) as bal')
            ->value('bal');

        return number_format((float) $total, 2, '.', '');
    }

    public function autoAdjustAdvancesInPatti(Patti $patti): void
    {
        $toAdjust = number_format((float) $patti->advance_adjusted, 2, '.', '');
        if (bccomp($toAdjust, '0.00', 2) <= 0) {
            return;
        }

        $advances = SupplierAdvance::withoutGlobalScope('company')
            ->where('company_id', $patti->company_id)
            ->where('supplier_id', $patti->supplier_id)
            ->whereColumn('amount', '>', 'adjusted_amount')
            ->orderBy('date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($advances as $adv) {
            if (bccomp($toAdjust, '0.00', 2) <= 0) {
                break;
            }
            $avail = bcsub((string) $adv->amount, (string) $adv->adjusted_amount, 2);
            $used = bccomp($toAdjust, $avail, 2) >= 0 ? $avail : $toAdjust;
            $adv->update(['adjusted_amount' => bcadd((string) $adv->adjusted_amount, $used, 2)]);
            $toAdjust = bcsub($toAdjust, $used, 2);
        }
    }

    public function createLoan(array $data): SupplierLoan
    {
        $companyId = (int) ($data['company_id'] ?? TenantContext::companyId());
        $branchId = isset($data['branch_id']) ? (int) $data['branch_id'] : TenantContext::branchId();
        $supplierId = (int) ($data['supplier_id'] ?? 0);
        $principal = number_format((float) ($data['principal_amount'] ?? 0), 2, '.', '');
        $ratePct = (float) ($data['interest_rate_percent'] ?? 0);

        if ($supplierId <= 0 || bccomp($principal, '0.00', 2) <= 0 || $ratePct < 0) {
            throw ValidationException::withMessages(['principal_amount' => 'Valid supplier, positive principal, and non-negative interest rate are required.']);
        }

        return $this->transaction(function () use ($data, $companyId, $branchId, $supplierId, $principal): SupplierLoan {
            $startDate = $data['start_date'] ?? now()->toDateString();
            $fy = $this->assertPeriodOpen($startDate, $companyId, $branchId);

            $loan = SupplierLoan::withoutGlobalScope('company')->create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'financial_year_id' => $fy->id,
                'loan_no' => 'LN-' . strtoupper(substr(md5((string) microtime(true)), 0, 6)),
                'supplier_id' => $supplierId,
                'principal_amount' => $principal,
                'interest_type' => ($data['interest_type'] ?? 'simple') === 'compound' ? InterestType::COMPOUND : InterestType::SIMPLE,
                'interest_rate_percent' => number_format((float) ($data['interest_rate_percent'] ?? 0), 2, '.', ''),
                'start_date' => $this->parseDate($startDate)->toDateString(),
                'due_date' => ! empty($data['due_date']) ? $this->parseDate($data['due_date'])->toDateString() : null,
                'recovery_priority' => (int) ($data['recovery_priority'] ?? 1),
                'status' => LoanStatus::ACTIVE,
                'remarks' => $data['remarks'] ?? null,
            ]);

            $supAdvAcc = Account::withoutGlobalScope('company')->where('company_id', $companyId)->where('code', 'SUP_ADV')->first();
            $cashAcc = Account::withoutGlobalScope('company')->where('company_id', $companyId)->where('code', 'CASH')->first();
            if ($supAdvAcc && $cashAcc) {
                $voucher = app(PostingService::class)->post(
                    [
                        ['account_id' => $supAdvAcc->id, 'party_id' => $supplierId, 'debit' => $principal, 'narration' => "Loan {$loan->loan_no}"],
                        ['account_id' => $cashAcc->id, 'credit' => $principal, 'narration' => "Loan disbursed {$loan->loan_no}"],
                    ],
                    VoucherType::PAYMENT,
                    $loan->start_date,
                    "Supplier Loan - {$loan->loan_no}",
                    $loan,
                    $branchId,
                    $companyId
                );
                $loan->update(['voucher_id' => $voucher->id]);
            }

            return $loan->fresh();
        });
    }

    public function calculateAccruedInterest(SupplierLoan $loan, ?string $asOfDate = null): string
    {
        $outstandingPrincipal = bcsub((string) $loan->principal_amount, (string) $loan->recovered_principal, 2);
        if (bccomp($outstandingPrincipal, '0.00', 2) <= 0 || (float) $loan->interest_rate_percent <= 0) {
            return '0.00';
        }

        $ref = Carbon::parse($asOfDate ?? now()->toDateString())->startOfDay();
        $days = max(0, (int) $loan->start_date->startOfDay()->diffInDays($ref, false));

        if ($loan->interest_type === InterestType::SIMPLE) {
            // P * R * D / 36500
            $num = bcmul(bcmul($outstandingPrincipal, (string) $loan->interest_rate_percent, 4), (string) $days, 4);
            $grossInterest = bcdiv($num, '36500', 2);
        } else {
            // Monthly compounding approximation: P * ((1 + r/1200)^months - 1)
            $months = $days / 30.0;
            $r = ((float) $loan->interest_rate_percent) / 1200.0;
            $grossInterest = number_format((float) $outstandingPrincipal * (pow(1 + $r, $months) - 1), 2, '.', '');
        }

        $pending = bcsub($grossInterest, (string) $loan->recovered_interest, 2);

        return bccomp($pending, '0.00', 2) > 0 ? $pending : '0.00';
    }

    public function recordLoanRepayment(SupplierLoan $loan, float|int|string $amount, ?Patti $patti = null, ?string $date = null): SupplierLoanRepayment
    {
        return $this->transaction(function () use ($loan, $amount, $patti, $date): SupplierLoanRepayment {
            $locked = SupplierLoan::withoutGlobalScope('company')->lockForUpdate()->findOrFail($loan->id);
            if ($locked->status === LoanStatus::CLOSED) {
                throw ValidationException::withMessages(['loan' => 'This supplier loan is already closed.']);
            }

            $payDate = $date ?? now()->toDateString();
            $this->assertPeriodOpen($payDate, $locked->company_id, $locked->branch_id);

            $amtDec = number_format((float) $amount, 2, '.', '');
            if (bccomp($amtDec, '0.00', 2) <= 0) {
                throw ValidationException::withMessages(['amount' => 'Repayment amount must be greater than zero.']);
            }

            $pendingInterest = $this->calculateAccruedInterest($locked, $payDate);
            $outstandingPrincipal = bcsub((string) $locked->principal_amount, (string) $locked->recovered_principal, 2);
            $maxPayable = bcadd($outstandingPrincipal, $pendingInterest, 2);
            if (bccomp($amtDec, $maxPayable, 2) > 0) {
                throw ValidationException::withMessages(['amount' => "Repayment ({$amtDec}) exceeds total loan due ({$maxPayable})."]);
            }

            $interestPaid = bccomp($amtDec, $pendingInterest, 2) >= 0 ? $pendingInterest : $amtDec;
            $principalPaid = bcsub($amtDec, $interestPaid, 2);

            $repayment = SupplierLoanRepayment::withoutGlobalScope('company')->create([
                'company_id' => $locked->company_id,
                'branch_id' => $locked->branch_id,
                'loan_id' => $locked->id,
                'patti_id' => $patti?->id,
                'date' => $this->parseDate($payDate)->toDateString(),
                'principal_paid' => $principalPaid,
                'interest_paid' => $interestPaid,
            ]);

            $newRecPrincipal = bcadd((string) $locked->recovered_principal, $principalPaid, 2);
            $newRecInterest = bcadd((string) $locked->recovered_interest, $interestPaid, 2);
            $isClosed = bccomp(bcsub((string) $locked->principal_amount, $newRecPrincipal, 2), '0.00', 2) <= 0;

            $locked->update([
                'recovered_principal' => $newRecPrincipal,
                'recovered_interest' => $newRecInterest,
                'status' => $isClosed ? LoanStatus::CLOSED : LoanStatus::ACTIVE,
            ]);

            if (! $patti) {
                $supAdvAcc = Account::withoutGlobalScope('company')->where('company_id', $locked->company_id)->where('code', 'SUP_ADV')->first();
                $cashAcc = Account::withoutGlobalScope('company')->where('company_id', $locked->company_id)->where('code', 'CASH')->first();
                if ($supAdvAcc && $cashAcc && bccomp($principalPaid, '0.00', 2) > 0) {
                    app(PostingService::class)->post(
                        [
                            ['account_id' => $cashAcc->id, 'debit' => $principalPaid, 'narration' => "Loan repayment {$locked->loan_no}"],
                            ['account_id' => $supAdvAcc->id, 'party_id' => $locked->supplier_id, 'credit' => $principalPaid, 'narration' => "Loan principal recovered {$locked->loan_no}"],
                        ],
                        VoucherType::RECEIPT,
                        $repayment->date,
                        "Supplier Loan Repayment - {$locked->loan_no}",
                        $repayment,
                        $locked->branch_id,
                        $locked->company_id
                    );
                }
            }

            return $repayment;
        });
    }

    public function paySupplierBulk(
        int $supplierId,
        array $pattiIds,
        string $mode,
        float|int|string $amount,
        ?string $date = null,
        ?string $refNo = null
    ): void {
        $this->transaction(function () use ($supplierId, $pattiIds, $mode, $amount, $date, $refNo): void {
            $remaining = number_format((float) $amount, 2, '.', '');
            $payDate = $date ?? now()->toDateString();

            $pattis = Patti::query()
                ->where('supplier_id', $supplierId)
                ->when($pattiIds !== [], fn ($q) => $q->whereIn('id', $pattiIds))
                ->whereIn('status', [PattiStatus::FINAL->value])
                ->orderBy('patti_date')
                ->orderBy('id')
                ->get();

            $pattiSvc = app(PattiService::class);
            foreach ($pattis as $patti) {
                if (bccomp($remaining, '0.00', 2) <= 0) {
                    break;
                }
                $due = bcsub((string) $patti->net_payable, (string) $patti->paid_amount, 2);
                if (bccomp($due, '0.00', 2) <= 0) {
                    continue;
                }
                $payNow = bccomp($remaining, $due, 2) >= 0 ? $due : $remaining;
                $pattiSvc->recordPayment($patti, [
                    'date' => $payDate,
                    'mode' => $mode,
                    'amount' => $payNow,
                    'ref_no' => $refNo,
                ]);
                $remaining = bcsub($remaining, $payNow, 2);
            }
        });
    }

    /**
     * Generate NEFT bulk payment CSV for selected finalised pattis.
     *
     * @param  list<int>  $pattiIds
     */
    public function exportNeftCsv(array $pattiIds = []): string
    {
        $pattis = Patti::query()
            ->with('supplier')
            ->whereIn('status', [PattiStatus::FINAL->value])
            ->when($pattiIds !== [], fn ($q) => $q->whereIn('id', $pattiIds))
            ->get();

        $lines = ["Beneficiary Name,Account No,IFSC,Amount,Remarks"];
        foreach ($pattis as $p) {
            $due = bcsub((string) $p->net_payable, (string) $p->paid_amount, 2);
            if (bccomp($due, '0.00', 2) <= 0) {
                continue;
            }
            $s = $p->supplier;
            $lines[] = sprintf(
                '"%s","%s","%s",%s,"%s"',
                str_replace('"', '""', (string) ($s?->name ?? '')),
                (string) ($s?->bank_account_no ?? ''),
                (string) ($s?->bank_ifsc ?? ''),
                $due,
                $p->patti_no
            );
        }

        return implode("\n", $lines);
    }
}
