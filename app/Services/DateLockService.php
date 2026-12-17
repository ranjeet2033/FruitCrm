<?php

namespace App\Services;

use App\Enums\FinancialYearStatus;
use App\Exceptions\PeriodLockedException;
use App\Models\DateLock;
use App\Models\FinancialYear;
use App\Support\TenantContext;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class DateLockService extends BaseService
{
    /**
     * Validate that entries on the given date are permitted for the company/branch.
     */
    public function assertDateUnlocked(
        CarbonInterface|string $date,
        ?int $companyId = null,
        ?int $branchId = null
    ): FinancialYear {
        $carbonDate = $this->parseDateValue($date);
        $dateString = $carbonDate->toDateString();
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $resolvedBranchId = $branchId ?? TenantContext::branchId();

        $financialYear = FinancialYear::withoutGlobalScope('company')
            ->when($resolvedCompanyId !== null, fn ($q) => $q->where('company_id', $resolvedCompanyId))
            ->whereDate('start_date', '<=', $dateString)
            ->whereDate('end_date', '>=', $dateString)
            ->first();

        if (! $financialYear) {
            throw PeriodLockedException::noActiveFinancialYear($carbonDate);
        }

        if ($financialYear->is_locked || $financialYear->is_closed || $financialYear->status === FinancialYearStatus::CLOSED) {
            throw PeriodLockedException::financialYearClosed($financialYear);
        }

        if (
            $financialYear->locked_before_date !== null
            && $carbonDate->copy()->startOfDay()->lte($financialYear->locked_before_date->copy()->startOfDay())
        ) {
            throw PeriodLockedException::beforeLockDate($financialYear->locked_before_date);
        }

        $tillLock = DateLock::withoutGlobalScope('company')
            ->when($resolvedCompanyId !== null, fn ($q) => $q->where('company_id', $resolvedCompanyId))
            ->where('is_locked', true)
            ->whereNotNull('locked_till_date')
            ->whereDate('locked_till_date', '>=', $dateString)
            ->where(function ($query) use ($resolvedBranchId): void {
                $query->whereNull('branch_id');
                if ($resolvedBranchId !== null) {
                    $query->orWhere('branch_id', $resolvedBranchId);
                }
            })
            ->orderByDesc('locked_till_date')
            ->first();

        if ($tillLock && $tillLock->locked_till_date !== null) {
            throw PeriodLockedException::lockedTillDate($tillLock->locked_till_date, $carbonDate, $tillLock->reason);
        }

        $exactDateLock = DateLock::withoutGlobalScope('company')
            ->when($resolvedCompanyId !== null, fn ($q) => $q->where('company_id', $resolvedCompanyId))
            ->where('is_locked', true)
            ->whereDate('lock_date', $dateString)
            ->where(function ($query) use ($resolvedBranchId): void {
                $query->whereNull('branch_id');
                if ($resolvedBranchId !== null) {
                    $query->orWhere('branch_id', $resolvedBranchId);
                }
            })
            ->first();

        if ($exactDateLock) {
            throw PeriodLockedException::dateLocked($carbonDate, $exactDateLock->reason);
        }

        return $financialYear;
    }

    public function isDateLocked(
        CarbonInterface|string $date,
        ?int $companyId = null,
        ?int $branchId = null
    ): bool {
        try {
            $this->assertDateUnlocked($date, $companyId, $branchId);

            return false;
        } catch (PeriodLockedException) {
            return true;
        }
    }

    public function lockTillDate(
        CarbonInterface|string $tillDate,
        ?int $companyId = null,
        ?int $branchId = null,
        ?string $reason = null
    ): DateLock {
        $carbonDate = $this->parseDateValue($tillDate);
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();

        return $this->transaction(function () use ($carbonDate, $resolvedCompanyId, $branchId, $reason): DateLock {
            $fy = FinancialYear::withoutGlobalScope('company')
                ->when($resolvedCompanyId !== null, fn ($q) => $q->where('company_id', $resolvedCompanyId))
                ->whereDate('start_date', '<=', $carbonDate->toDateString())
                ->whereDate('end_date', '>=', $carbonDate->toDateString())
                ->first();

            $lock = DateLock::withoutGlobalScope('company')->updateOrCreate(
                [
                    'company_id' => $resolvedCompanyId,
                    'branch_id' => $branchId,
                    'is_locked' => true,
                    'lock_date' => $carbonDate->toDateString(),
                ],
                [
                    'financial_year_id' => $fy?->id,
                    'locked_till_date' => $carbonDate->toDateString(),
                    'reason' => $reason ?: __('messages.default_lock_reason'),
                ]
            );

            $this->logActivity($lock, 'Locked entries till ' . $carbonDate->format('d-m-Y'), [
                'locked_till_date' => $carbonDate->toDateString(),
                'branch_id' => $branchId,
            ], 'locked');

            return $lock;
        });
    }

    public function unlock(DateLock $dateLock): DateLock
    {
        return $this->transaction(function () use ($dateLock): DateLock {
            $dateLock->update(['is_locked' => false]);
            $this->logActivity($dateLock, 'Unlocked date lock', ['id' => $dateLock->id], 'unlocked');

            return $dateLock;
        });
    }

    private function parseDateValue(CarbonInterface|string $date): CarbonInterface
    {
        if ($date instanceof CarbonInterface) {
            return $date;
        }

        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', trim($date)) === 1) {
            return Carbon::createFromFormat('d-m-Y', trim($date))->startOfDay();
        }

        return Carbon::parse($date);
    }
}
