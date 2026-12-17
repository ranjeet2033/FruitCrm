<?php

namespace App\Services;

use App\Enums\FinancialYearStatus;
use App\Exceptions\PeriodLockedException;
use App\Models\CompanySetting;
use App\Models\DateLock;
use App\Models\FinancialYear;
use App\Support\TenantContext;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

abstract class BaseService
{
    /**
     * Execute an operation inside a database transaction.
     *
     * @template TReturn
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    protected function transaction(Closure $callback): mixed
    {
        return DB::transaction($callback);
    }

    /**
     * Enforce financial year & date lock rules in the service layer.
     */
    protected function assertPeriodOpen(
        CarbonInterface|string $date,
        ?int $companyId = null,
        ?int $branchId = null
    ): FinancialYear {
        $carbonDate = $this->parseDate($date);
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

        if ($financialYear->is_closed || $financialYear->status === FinancialYearStatus::CLOSED) {
            throw PeriodLockedException::financialYearClosed($financialYear);
        }

        if (
            $financialYear->locked_before_date !== null
            && $carbonDate->copy()->startOfDay()->lte($financialYear->locked_before_date->copy()->startOfDay())
        ) {
            throw PeriodLockedException::beforeLockDate($financialYear->locked_before_date);
        }

        $dateLock = DateLock::withoutGlobalScope('company')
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

        if ($dateLock) {
            throw PeriodLockedException::dateLocked($carbonDate, $dateLock->reason);
        }

        return $financialYear;
    }

    /**
     * Resolve a company/branch setting without hardcoding rates or fees.
     */
    protected function getSetting(
        string $key,
        mixed $default = null,
        ?int $companyId = null,
        ?int $branchId = null
    ): mixed {
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $resolvedBranchId = $branchId ?? TenantContext::branchId();

        if ($resolvedCompanyId === null) {
            return $default;
        }

        if ($resolvedBranchId !== null) {
            $branchSetting = CompanySetting::withoutGlobalScope('company')
                ->where('company_id', $resolvedCompanyId)
                ->where('branch_id', $resolvedBranchId)
                ->where('key', $key)
                ->first();

            if ($branchSetting !== null) {
                return $branchSetting->value;
            }
        }

        $companySetting = CompanySetting::withoutGlobalScope('company')
            ->where('company_id', $resolvedCompanyId)
            ->whereNull('branch_id')
            ->where('key', $key)
            ->first();

        return $companySetting?->value ?? $default;
    }

    /**
     * Record an entry in Spatie activity log.
     *
     * @param  array<string, mixed>  $properties
     */
    protected function logActivity(
        Model $subject,
        string $description,
        array $properties = [],
        string $event = 'updated'
    ): void {
        activity()
            ->performedOn($subject)
            ->causedBy(auth()->user())
            ->withProperties($properties)
            ->event($event)
            ->log($description);
    }

    protected function parseDate(CarbonInterface|string $date): CarbonInterface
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
