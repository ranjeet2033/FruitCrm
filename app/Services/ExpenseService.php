<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Models\Expense;
use App\Models\ExpenseHead;
use App\Models\RecurringExpense;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ExpenseService extends BaseService
{
    public function recordExpense(array $data): Expense
    {
        $companyId = (int) ($data['company_id'] ?? TenantContext::companyId());
        $branchId = isset($data['branch_id']) ? (int) $data['branch_id'] : TenantContext::branchId();

        return $this->transaction(function () use ($data, $companyId, $branchId): Expense {
            $date = $data['date'] ?? now()->toDateString();
            $fy = $this->assertPeriodOpen($date, $companyId, $branchId);
            $dateStr = $this->parseDate($date)->toDateString();
            $amt = number_format((float) ($data['amount'] ?? 0), 2, '.', '');
            if (bccomp($amt, '0.00', 2) <= 0) {
                throw ValidationException::withMessages(['amount' => 'Expense amount must be greater than zero.']);
            }

            $headExists = ExpenseHead::withoutGlobalScope('company')
                ->where('company_id', $companyId)
                ->where('id', (int) ($data['expense_head_id'] ?? 0))
                ->exists();
            if (! $headExists) {
                throw ValidationException::withMessages(['expense_head_id' => 'Invalid expense head for this company.']);
            }

            $limit = number_format(
                (float) $this->getSetting('expenses.approval_limit', '5000.00', $companyId, $branchId),
                2,
                '.',
                ''
            );
            $requiresApproval = bccomp($amt, $limit, 2) > 0;

            $expense = Expense::withoutGlobalScope('company')->create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'financial_year_id' => $fy->id,
                'expense_no' => 'EXP-' . strtoupper(substr(md5((string) microtime(true)), 0, 6)),
                'date' => $dateStr,
                'expense_head_id' => (int) $data['expense_head_id'],
                'amount' => $amt,
                'payment_mode' => (string) ($data['payment_mode'] ?? 'cash'),
                'vehicle_id' => ! empty($data['vehicle_id']) ? (int) $data['vehicle_id'] : null,
                'challan_id' => ! empty($data['challan_id']) ? (int) $data['challan_id'] : null,
                'is_petty_cash' => ! empty($data['is_petty_cash']),
                'requires_approval' => $requiresApproval,
                'approval_status' => $requiresApproval ? ApprovalStatus::PENDING : ApprovalStatus::APPROVED,
                'approved_by' => $requiresApproval ? null : auth()->id(),
                'approved_at' => $requiresApproval ? null : now(),
                'remarks' => $data['remarks'] ?? null,
            ]);

            if (! $requiresApproval) {
                $voucher = app(PostingService::class)->postExpense($expense);
                if ($voucher) {
                    $expense->update(['voucher_id' => $voucher->id]);
                }
            }

            return $expense->fresh(['expenseHead', 'vehicle']);
        });
    }

    public function approveExpense(Expense $expense): Expense
    {
        return $this->transaction(function () use ($expense): Expense {
            $locked = Expense::withoutGlobalScope('company')->lockForUpdate()->findOrFail($expense->id);
            if ($locked->approval_status === ApprovalStatus::APPROVED) {
                return $locked;
            }

            $locked->update([
                'approval_status' => ApprovalStatus::APPROVED,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            $voucher = app(PostingService::class)->postExpense($locked);
            if ($voucher) {
                $locked->update(['voucher_id' => $voucher->id]);
            }

            return $locked->fresh();
        });
    }

    public function updateExpense(Expense $expense, array $data): Expense
    {
        return $this->transaction(function () use ($expense, $data): Expense {
            $locked = Expense::withoutGlobalScope('company')->lockForUpdate()->findOrFail($expense->id);
            if ($locked->approval_status === ApprovalStatus::REJECTED) {
                throw ValidationException::withMessages(['expense' => 'Cancelled/rejected expense cannot be edited.']);
            }

            $newDate = $data['date'] ?? $locked->date->toDateString();
            $this->assertPeriodOpen($locked->date, $locked->company_id, $locked->branch_id);
            $this->assertPeriodOpen($newDate, $locked->company_id, $locked->branch_id);

            $amt = number_format((float) ($data['amount'] ?? $locked->amount), 2, '.', '');
            if (bccomp($amt, '0.00', 2) <= 0) {
                throw ValidationException::withMessages(['amount' => 'Expense amount must be greater than zero.']);
            }

            if ($locked->voucher_id) {
                $voucher = \App\Models\Voucher::withoutGlobalScope('company')->find($locked->voucher_id);
                if ($voucher && $voucher->status === \App\Enums\VoucherStatus::POSTED) {
                    app(PostingService::class)->cancel($voucher, 'Expense updated');
                }
            }

            $locked->update([
                'date' => $this->parseDate($newDate)->toDateString(),
                'expense_head_id' => (int) ($data['expense_head_id'] ?? $locked->expense_head_id),
                'amount' => $amt,
                'payment_mode' => (string) ($data['payment_mode'] ?? $locked->payment_mode),
                'vehicle_id' => array_key_exists('vehicle_id', $data) ? ($data['vehicle_id'] ? (int) $data['vehicle_id'] : null) : $locked->vehicle_id,
                'remarks' => $data['remarks'] ?? $locked->remarks,
                'voucher_id' => null,
            ]);

            if ($locked->approval_status === ApprovalStatus::APPROVED) {
                $newVoucher = app(PostingService::class)->postExpense($locked);
                if ($newVoucher) {
                    $locked->update(['voucher_id' => $newVoucher->id]);
                }
            }

            return $locked->fresh(['expenseHead', 'vehicle']);
        });
    }

    public function cancelExpense(Expense $expense, string $reason = 'Cancelled'): Expense
    {
        return $this->transaction(function () use ($expense, $reason): Expense {
            $locked = Expense::withoutGlobalScope('company')->lockForUpdate()->findOrFail($expense->id);
            if ($locked->approval_status === ApprovalStatus::REJECTED) {
                throw ValidationException::withMessages(['expense' => 'This expense is already cancelled.']);
            }

            $this->assertPeriodOpen($locked->date, $locked->company_id, $locked->branch_id);

            app(PostingService::class)->cancelSourceVouchers($locked, $reason);
            if ($locked->voucher_id) {
                $voucher = \App\Models\Voucher::withoutGlobalScope('company')->find($locked->voucher_id);
                if ($voucher && $voucher->status === \App\Enums\VoucherStatus::POSTED) {
                    app(PostingService::class)->cancel($voucher, $reason);
                }
            }

            $locked->update([
                'approval_status' => ApprovalStatus::REJECTED,
                'remarks' => trim(($locked->remarks ? $locked->remarks . ' | ' : '') . 'Cancelled: ' . $reason),
            ]);

            $this->logActivity($locked, "Cancelled expense {$locked->expense_no}", ['reason' => $reason], 'cancelled');

            return $locked->fresh();
        });
    }

    /**
     * @return Collection<int, RecurringExpense>
     */
    public function getDueRecurringReminders(?string $asOfDate = null, ?int $companyId = null): Collection
    {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $date = $this->parseDate($asOfDate ?? now()->toDateString())->toDateString();

        return RecurringExpense::withoutGlobalScope('company')
            ->with('expenseHead')
            ->where('company_id', $resolvedCompanyId)
            ->where('is_active', true)
            ->whereDate('next_due_date', '<=', $date)
            ->orderBy('next_due_date')
            ->get();
    }

    public function payRecurring(RecurringExpense $rec, ?string $date = null): Expense
    {
        return $this->transaction(function () use ($rec, $date): Expense {
            $locked = RecurringExpense::withoutGlobalScope('company')->lockForUpdate()->findOrFail($rec->id);
            if (! $locked->is_active) {
                throw ValidationException::withMessages(['recurring' => 'This recurring expense is inactive.']);
            }

            $payDate = $this->parseDate($date ?? now()->toDateString());
            if ($locked->next_due_date && $locked->next_due_date->startOfDay()->gt($payDate->copy()->startOfDay())) {
                throw ValidationException::withMessages(['recurring' => 'This recurring expense is already paid for the current cycle (next due: ' . $locked->next_due_date->toDateString() . ').']);
            }

            $expense = $this->recordExpense([
                'company_id' => $locked->company_id,
                'branch_id' => $locked->branch_id,
                'date' => $payDate->toDateString(),
                'expense_head_id' => $locked->expense_head_id,
                'amount' => $locked->amount,
                'payment_mode' => 'bank',
                'remarks' => "Recurring: {$locked->title}",
            ]);

            $next = match ($locked->frequency) {
                'weekly' => $locked->next_due_date->copy()->addWeek(),
                'quarterly' => $locked->next_due_date->copy()->addMonths(3),
                'yearly' => $locked->next_due_date->copy()->addYear(),
                default => $locked->next_due_date->copy()->addMonth(),
            };

            $locked->update([
                'last_paid_date' => $payDate->toDateString(),
                'next_due_date' => $next->toDateString(),
            ]);

            return $expense;
        });
    }

    public function expenseByHead(?string $fromDate = null, ?string $toDate = null): Collection
    {
        return Expense::query()
            ->join('expense_heads', 'expense_heads.id', '=', 'expenses.expense_head_id')
            ->where('expenses.approval_status', ApprovalStatus::APPROVED->value)
            ->when($fromDate, fn ($q) => $q->whereDate('expenses.date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('expenses.date', '<=', $toDate))
            ->selectRaw('expense_heads.name as head_name, COUNT(expenses.id) as cnt, SUM(expenses.amount) as total_amount')
            ->groupBy('expense_heads.name')
            ->orderByDesc('total_amount')
            ->get();
    }

    public function vehicleWiseExpense(?string $fromDate = null, ?string $toDate = null): Collection
    {
        return Expense::query()
            ->join('vehicles', 'vehicles.id', '=', 'expenses.vehicle_id')
            ->where('expenses.approval_status', ApprovalStatus::APPROVED->value)
            ->when($fromDate, fn ($q) => $q->whereDate('expenses.date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('expenses.date', '<=', $toDate))
            ->selectRaw('vehicles.number as vehicle_no, COUNT(expenses.id) as cnt, SUM(expenses.amount) as total_amount')
            ->groupBy('vehicles.number')
            ->orderByDesc('total_amount')
            ->get();
    }
}
