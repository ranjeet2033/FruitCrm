<?php

namespace App\Services;

use App\Enums\UserLocale;
use App\Models\Branch;
use App\Models\FinancialYear;
use App\Models\User;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ContextService extends BaseService
{
    public function switchLocale(?User $user, string $locale): string
    {
        $resolved = in_array($locale, [UserLocale::EN->value, UserLocale::HI->value], true)
            ? $locale
            : UserLocale::EN->value;

        if ($user) {
            $this->transaction(function () use ($user, $resolved): void {
                $user->forceFill(['locale' => $resolved])->save();
            });
        }

        if (app()->bound('session') && session()->isStarted()) {
            session(['locale' => $resolved]);
        }

        app()->setLocale($resolved);
        Carbon::setLocale($resolved);

        return $resolved;
    }

    public function switchBranch(?User $user, int $branchId): Branch
    {
        $companyId = $user?->company_id ?? TenantContext::companyId();

        $branch = Branch::withoutGlobalScope('company')
            ->when($companyId !== null, fn ($q) => $q->where('company_id', $companyId))
            ->where('is_active', true)
            ->find($branchId);

        if (! $branch) {
            throw ValidationException::withMessages([
                'branch_id' => __('messages.unauthorized_module'),
            ]);
        }

        TenantContext::setCompanyId($branch->company_id);
        TenantContext::setBranchId($branch->id);

        return $branch;
    }

    public function switchFinancialYear(?User $user, int $financialYearId): FinancialYear
    {
        $companyId = $user?->company_id ?? TenantContext::companyId();

        $financialYear = FinancialYear::withoutGlobalScope('company')
            ->when($companyId !== null, fn ($q) => $q->where('company_id', $companyId))
            ->find($financialYearId);

        if (! $financialYear) {
            throw ValidationException::withMessages([
                'financial_year_id' => __('messages.unauthorized_module'),
            ]);
        }

        TenantContext::setCompanyId($financialYear->company_id);
        TenantContext::setFinancialYearId($financialYear->id);

        return $financialYear;
    }

    /**
     * Global top-bar search stub for parties & bills (populated as modules are implemented).
     *
     * @return array{parties: list<array<string, mixed>>, bills: list<array<string, mixed>>}
     */
    public function searchGlobal(string $query, ?int $companyId = null): array
    {
        $trimmed = trim($query);
        if (mb_strlen($trimmed) < 2) {
            return [
                'parties' => [],
                'bills' => [],
            ];
        }

        // Future sprints will query Party, Challan, SaleBill, and SupplierPatti here.
        return [
            'parties' => [],
            'bills' => [],
        ];
    }
}
