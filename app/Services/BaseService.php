<?php

namespace App\Services;

use App\Enums\FinancialYearStatus;
use App\Exceptions\PeriodLockedException;
use App\Models\CompanySetting;
use App\Models\FinancialYear;
use App\Support\Setting;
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
     * Enforce financial year & date lock rules via DateLockService.
     *
     * @throws PeriodLockedException
     */
    protected function assertPeriodOpen(
        CarbonInterface|string $date,
        ?int $companyId = null,
        ?int $branchId = null
    ): FinancialYear {
        return app(DateLockService::class)->assertDateUnlocked($date, $companyId, $branchId);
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

        $value = Setting::get($key, '__SETTING_MISSING__', $resolvedCompanyId, $resolvedBranchId);
        if ($value !== '__SETTING_MISSING__') {
            return $value;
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
