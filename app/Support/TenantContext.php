<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;

class TenantContext
{
    protected static ?int $companyId = null;

    protected static ?int $branchId = null;

    protected static ?int $financialYearId = null;

    public static function setCompanyId(?int $companyId): void
    {
        static::$companyId = $companyId;

        if (app()->bound('session') && session()->isStarted()) {
            if ($companyId === null) {
                session()->forget('active_company_id');
            } else {
                session(['active_company_id' => $companyId]);
            }
        }
    }

    public static function setBranchId(?int $branchId): void
    {
        static::$branchId = $branchId;

        if (app()->bound('session') && session()->isStarted()) {
            if ($branchId === null) {
                session()->forget('active_branch_id');
            } else {
                session(['active_branch_id' => $branchId]);
            }
        }
    }

    public static function setFinancialYearId(?int $financialYearId): void
    {
        static::$financialYearId = $financialYearId;

        if (app()->bound('session') && session()->isStarted()) {
            if ($financialYearId === null) {
                session()->forget('active_financial_year_id');
            } else {
                session(['active_financial_year_id' => $financialYearId]);
            }
        }
    }

    public static function companyId(): ?int
    {
        if (static::$companyId !== null) {
            return static::$companyId;
        }

        if (app()->bound('session') && session()->isStarted() && session()->has('active_company_id')) {
            return (int) session('active_company_id');
        }

        if (auth()->hasUser() && auth()->user()?->company_id) {
            return (int) auth()->user()->company_id;
        }

        return null;
    }

    public static function branchId(): ?int
    {
        if (static::$branchId !== null) {
            return static::$branchId;
        }

        if (app()->bound('session') && session()->isStarted() && session()->has('active_branch_id')) {
            return (int) session('active_branch_id');
        }

        if (auth()->hasUser() && auth()->user()?->default_branch_id) {
            return (int) auth()->user()->default_branch_id;
        }

        return null;
    }

    public static function financialYearId(): ?int
    {
        if (static::$financialYearId !== null) {
            return static::$financialYearId;
        }

        if (app()->bound('session') && session()->isStarted() && session()->has('active_financial_year_id')) {
            return (int) session('active_financial_year_id');
        }

        return null;
    }

    public static function company(): ?Company
    {
        $id = static::companyId();

        return $id ? Company::query()->find($id) : null;
    }

    public static function branch(): ?Branch
    {
        $id = static::branchId();
        $companyId = static::companyId();

        if ($id) {
            $branch = Branch::withoutGlobalScope('company')->find($id);
            if ($branch && ($companyId === null || (int) $branch->company_id === $companyId)) {
                return $branch;
            }
        }

        if ($companyId) {
            return Branch::withoutGlobalScope('company')
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->orderByDesc('is_main')
                ->first();
        }

        return null;
    }

    public static function financialYear(): ?FinancialYear
    {
        $id = static::financialYearId();
        $companyId = static::companyId();

        if ($id) {
            $fy = FinancialYear::withoutGlobalScope('company')->find($id);
            if ($fy && ($companyId === null || (int) $fy->company_id === $companyId)) {
                return $fy;
            }
        }

        if ($companyId) {
            return FinancialYear::withoutGlobalScope('company')
                ->where('company_id', $companyId)
                ->orderByDesc('is_current')
                ->orderByDesc('start_date')
                ->first();
        }

        return null;
    }

    public static function reset(): void
    {
        static::$companyId = null;
        static::$branchId = null;
        static::$financialYearId = null;
    }
}
