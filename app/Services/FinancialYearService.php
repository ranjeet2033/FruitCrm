<?php

namespace App\Services;

use App\Enums\FinancialYearStatus;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class FinancialYearService extends BaseService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createYear(Company $company, array $data): FinancialYear
    {
        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->startOfDay();

        if ($end->lte($start)) {
            throw ValidationException::withMessages([
                'end_date' => __('m01.fy_end_after_start'),
            ]);
        }

        $overlap = FinancialYear::withoutGlobalScope('company')
            ->where('company_id', $company->id)
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_date' => __('m01.fy_overlap_error'),
            ]);
        }

        return $this->transaction(function () use ($company, $data, $start, $end): FinancialYear {
            $makeCurrent = (bool) ($data['is_current'] ?? false);
            if ($makeCurrent) {
                FinancialYear::withoutGlobalScope('company')
                    ->where('company_id', $company->id)
                    ->update(['is_current' => false]);
            }

            $fy = FinancialYear::withoutGlobalScope('company')->create([
                'company_id' => $company->id,
                'branch_id' => $data['branch_id'] ?? null,
                'name' => $data['name'],
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'status' => ! empty($data['is_locked']) ? FinancialYearStatus::CLOSED : FinancialYearStatus::OPEN,
                'is_current' => $makeCurrent,
                'is_locked' => (bool) ($data['is_locked'] ?? false),
                'is_closed' => (bool) ($data['is_locked'] ?? false),
                'locked_before_date' => $data['locked_before_date'] ?? null,
            ]);

            if ($makeCurrent) {
                TenantContext::setFinancialYearId($fy->id);
            }

            return $fy;
        });
    }

    public function switchCurrentYear(FinancialYear $year): FinancialYear
    {
        return $this->transaction(function () use ($year): FinancialYear {
            FinancialYear::withoutGlobalScope('company')
                ->where('company_id', $year->company_id)
                ->where('id', '!=', $year->id)
                ->update(['is_current' => false]);

            $year->is_current = true;
            $year->save();

            TenantContext::setCompanyId($year->company_id);
            TenantContext::setFinancialYearId($year->id);

            $this->logActivity($year, 'Switched current financial year to ' . $year->name, [
                'attributes' => ['is_current' => true, 'name' => $year->name],
            ], 'switched');

            return $year;
        });
    }

    public function lockYear(FinancialYear $year): FinancialYear
    {
        return $this->transaction(function () use ($year): FinancialYear {
            $year->update([
                'is_locked' => true,
                'is_closed' => true,
                'status' => FinancialYearStatus::CLOSED,
                'closed_at' => now(),
            ]);

            return $year;
        });
    }

    public function unlockYear(FinancialYear $year): FinancialYear
    {
        return $this->transaction(function () use ($year): FinancialYear {
            $year->update([
                'is_locked' => false,
                'is_closed' => false,
                'status' => FinancialYearStatus::OPEN,
                'closed_at' => null,
            ]);

            return $year;
        });
    }

    /**
     * Year-end carry-forward placeholder (full ledger balance transfer will be implemented in Accounts M09).
     *
     * @return array<string, mixed>
     */
    public function carryForwardPlaceholder(FinancialYear $fromYear, FinancialYear $toYear): array
    {
        if ((int) $fromYear->company_id !== (int) $toYear->company_id) {
            throw ValidationException::withMessages([
                'to_year_id' => __('m01.fy_same_company_required'),
            ]);
        }

        if ($toYear->start_date->lte($fromYear->start_date)) {
            throw ValidationException::withMessages([
                'to_year_id' => __('m01.fy_target_must_be_newer'),
            ]);
        }

        return $this->transaction(function () use ($fromYear, $toYear): array {
            $this->logActivity($toYear, 'Recorded year-end carry forward placeholder from ' . $fromYear->name . ' to ' . $toYear->name, [
                'from_financial_year_id' => $fromYear->id,
                'to_financial_year_id' => $toYear->id,
                'status' => 'placeholder_queued',
            ], 'carry_forward_placeholder');

            return [
                'from_year' => $fromYear->name,
                'to_year' => $toYear->name,
                'message' => __('m01.carry_forward_placeholder_notice', [
                    'from' => $fromYear->name,
                    'to' => $toYear->name,
                ]),
            ];
        });
    }
}
