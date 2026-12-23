<?php

namespace App\Services;

use App\Enums\SaleStatus;
use App\Enums\VoucherType;
use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\EmployeeAttendance;
use App\Models\IncentivePlan;
use App\Models\Labour;
use App\Models\LabourWorkLog;
use App\Models\PayrollRun;
use App\Models\Receipt;
use App\Models\Sale;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class PayrollAndLabourService extends BaseService
{
    public function markAttendance(int $employeeId, string $date, string $status = 'present'): EmployeeAttendance
    {
        $emp = Employee::query()->findOrFail($employeeId);

        return EmployeeAttendance::withoutGlobalScope('company')->updateOrCreate(
            ['employee_id' => $emp->id, 'date' => $this->parseDate($date)->toDateString()],
            [
                'company_id' => $emp->company_id,
                'branch_id' => $emp->branch_id,
                'status' => $status,
            ]
        );
    }

    public function markAllPresent(string $date): int
    {
        $employees = Employee::query()->where('is_active', true)->get();
        foreach ($employees as $emp) {
            $this->markAttendance($emp->id, $date, 'present');
        }

        return $employees->count();
    }

    public function giveEmployeeAdvance(int $employeeId, float|int|string $amount, ?string $date = null, ?string $remarks = null): EmployeeAdvance
    {
        if ((float) $amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Advance amount must be greater than zero.']);
        }

        return $this->transaction(function () use ($employeeId, $amount, $date, $remarks): EmployeeAdvance {
            $emp = Employee::query()->findOrFail($employeeId);
            $txDate = $date ?? now()->toDateString();
            $fy = $this->assertPeriodOpen($txDate, $emp->company_id, $emp->branch_id);
            $amtDec = number_format((float) $amount, 2, '.', '');

            $adv = EmployeeAdvance::withoutGlobalScope('company')->create([
                'company_id' => $emp->company_id,
                'branch_id' => $emp->branch_id,
                'financial_year_id' => $fy->id,
                'employee_id' => $emp->id,
                'date' => $this->parseDate($txDate)->toDateString(),
                'amount' => $amtDec,
                'recovered_amount' => '0.00',
                'remarks' => $remarks,
            ]);

            $staffAdvAcc = Account::withoutGlobalScope('company')->where('company_id', $emp->company_id)->where('code', 'STAFF_ADV')->first();
            $cashAcc = Account::withoutGlobalScope('company')->where('company_id', $emp->company_id)->where('code', 'CASH')->first();
            if ($staffAdvAcc && $cashAcc) {
                $voucher = app(PostingService::class)->post(
                    [
                        ['account_id' => $staffAdvAcc->id, 'debit' => $amtDec, 'narration' => "Staff advance: {$emp->name}"],
                        ['account_id' => $cashAcc->id, 'credit' => $amtDec, 'narration' => "Cash advance to {$emp->name}"],
                    ],
                    VoucherType::PAYMENT,
                    $txDate,
                    "Employee Advance - {$emp->name}",
                    $adv,
                    $emp->branch_id,
                    $emp->company_id
                );
                $adv->update(['voucher_id' => $voucher->id]);
            }

            return $adv->fresh();
        });
    }

    /**
     * Generate monthly payroll for all active employees with absent-day deduction & advance recovery.
     *
     * @param  array<int, float|int|string>  $bonuses
     * @param  array<int, float|int|string>  $deductions
     * @return Collection<int, PayrollRun>
     */
    public function generateMonthlyPayroll(int $year, int $month, array $bonuses = [], array $deductions = []): Collection
    {
        return $this->transaction(function () use ($year, $month, $bonuses, $deductions): Collection {
            $companyId = TenantContext::companyId();
            $branchId = TenantContext::branchId();
            $monthEnd = Carbon::create($year, $month, 1)->endOfMonth();
            $totalDays = $monthEnd->day;
            $fy = $this->assertPeriodOpen($monthEnd->toDateString(), $companyId, $branchId);

            $employees = Employee::query()->where('is_active', true)->orderBy('emp_code')->get();
            $runs = collect();

            foreach ($employees as $emp) {
                $att = EmployeeAttendance::query()
                    ->where('employee_id', $emp->id)
                    ->whereYear('date', $year)
                    ->whereMonth('date', $month)
                    ->get();

                $absentDays = 0.0;
                $presentDays = 0.0;

                foreach ($att as $a) {
                    if ($a->status === 'absent') {
                        $absentDays += 1.0;
                    } elseif ($a->status === 'half_day') {
                        $absentDays += 0.5;
                        $presentDays += 0.5;
                    } else {
                        $presentDays += 1.0;
                    }
                }

                if ($emp->salary_type === 'monthly') {
                    // For monthly salary: unmarked days are paid unless marked absent/half_day
                    $payableDays = max(0.0, $totalDays - $absentDays);
                    if ($att->isEmpty()) {
                        $presentDays = (float) $totalDays;
                    } else {
                        $presentDays = $payableDays;
                    }
                    $perDay = bcdiv((string) $emp->basic_salary, (string) $totalDays, 6);
                    $gross = bcmul($perDay, number_format($payableDays, 2, '.', ''), 2);
                } else {
                    $gross = bcmul((string) $emp->daily_rate, number_format($presentDays, 2, '.', ''), 2);
                }

                $rawBonus = (float) ($bonuses[$emp->id] ?? 0);
                $rawDed = (float) ($deductions[$emp->id] ?? 0);
                if ($rawBonus < 0 || $rawDed < 0) {
                    throw ValidationException::withMessages(['payroll' => 'Bonuses and deductions cannot be negative.']);
                }

                $existingPaid = PayrollRun::withoutGlobalScope('company')
                    ->where('company_id', $companyId)
                    ->where('employee_id', $emp->id)
                    ->where('year', $year)
                    ->where('month', $month)
                    ->where('status', 'paid')
                    ->first();

                if ($existingPaid) {
                    $runs->push($existingPaid);
                    continue;
                }

                $bonus = number_format($rawBonus, 2, '.', '');
                $ded = number_format($rawDed, 2, '.', '');
                $beforeAdv = bcsub(bcadd($gross, $bonus, 2), $ded, 2);

                $unrecoveredAdv = EmployeeAdvance::query()
                    ->where('employee_id', $emp->id)
                    ->selectRaw('COALESCE(SUM(amount - recovered_amount), 0) as bal')
                    ->value('bal');
                $advBal = number_format((float) $unrecoveredAdv, 2, '.', '');
                $advRecovery = bccomp($beforeAdv, $advBal, 2) >= 0 ? $advBal : (bccomp($beforeAdv, '0.00', 2) > 0 ? $beforeAdv : '0.00');
                $net = bcsub($beforeAdv, $advRecovery, 2);

                $run = PayrollRun::withoutGlobalScope('company')->updateOrCreate(
                    ['company_id' => $companyId, 'employee_id' => $emp->id, 'year' => $year, 'month' => $month],
                    [
                        'branch_id' => $branchId,
                        'financial_year_id' => $fy->id,
                        'total_days' => $totalDays,
                        'present_days' => number_format($presentDays, 2, '.', ''),
                        'absent_days' => number_format($absentDays, 2, '.', ''),
                        'gross_salary' => $gross,
                        'bonus' => $bonus,
                        'deductions' => $ded,
                        'advance_recovery' => $advRecovery,
                        'net_salary' => $net,
                        'status' => 'draft',
                    ]
                );

                $runs->push($run);
            }

            return $runs;
        });
    }

    public function payPayroll(PayrollRun $run, ?string $date = null, string $mode = 'bank'): PayrollRun
    {
        return $this->transaction(function () use ($run, $date, $mode): PayrollRun {
            $locked = PayrollRun::withoutGlobalScope('company')->with('employee')->lockForUpdate()->findOrFail($run->id);
            if ($locked->status === 'paid') {
                throw ValidationException::withMessages(['payroll' => 'Payroll for this employee and month is already paid.']);
            }

            $payDate = $date ?? now()->toDateString();
            $this->assertPeriodOpen($payDate, $locked->company_id, $locked->branch_id);

            // Recover advances oldest first
            $toRecover = (string) $locked->advance_recovery;
            if (bccomp($toRecover, '0.00', 2) > 0) {
                $advances = EmployeeAdvance::withoutGlobalScope('company')
                    ->where('employee_id', $locked->employee_id)
                    ->whereColumn('amount', '>', 'recovered_amount')
                    ->orderBy('date')
                    ->lockForUpdate()
                    ->get();

                foreach ($advances as $adv) {
                    if (bccomp($toRecover, '0.00', 2) <= 0) {
                        break;
                    }
                    $avail = bcsub((string) $adv->amount, (string) $adv->recovered_amount, 2);
                    $used = bccomp($toRecover, $avail, 2) >= 0 ? $avail : $toRecover;
                    $adv->update(['recovered_amount' => bcadd((string) $adv->recovered_amount, $used, 2)]);
                    $toRecover = bcsub($toRecover, $used, 2);
                }
            }

            $salaryAcc = Account::withoutGlobalScope('company')->where('company_id', $locked->company_id)->where('code', 'SALARY')->first();
            $staffAdvAcc = Account::withoutGlobalScope('company')->where('company_id', $locked->company_id)->where('code', 'STAFF_ADV')->first();
            $payAcc = Account::withoutGlobalScope('company')->where('company_id', $locked->company_id)->where('code', $mode === 'cash' ? 'CASH' : 'BANK')->first();

            $voucherId = null;
            if ($salaryAcc && $payAcc) {
                $totalDr = bcadd((string) $locked->net_salary, (string) $locked->advance_recovery, 2);
                $vLines = [
                    ['account_id' => $salaryAcc->id, 'debit' => $totalDr, 'narration' => "Salary {$locked->month}/{$locked->year} - {$locked->employee?->name}"],
                    ['account_id' => $payAcc->id, 'credit' => $locked->net_salary, 'narration' => "Net salary paid - {$locked->employee?->name}"],
                ];
                if (bccomp((string) $locked->advance_recovery, '0.00', 2) > 0 && $staffAdvAcc) {
                    $vLines[] = ['account_id' => $staffAdvAcc->id, 'credit' => $locked->advance_recovery, 'narration' => "Advance recovered - {$locked->employee?->name}"];
                }
                $voucher = app(PostingService::class)->post(
                    $vLines,
                    VoucherType::PAYMENT,
                    $payDate,
                    "Payroll {$locked->month}/{$locked->year} - {$locked->employee?->name}",
                    $locked,
                    $locked->branch_id,
                    $locked->company_id
                );
                $voucherId = $voucher->id;
            }

            $locked->update([
                'status' => 'paid',
                'voucher_id' => $voucherId,
                'paid_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    public function recordLabourWork(int $labourId, float|int|string $cratesCount, ?string $date = null, ?int $challanId = null, ?int $saleId = null): LabourWorkLog
    {
        if ((float) $cratesCount <= 0) {
            throw ValidationException::withMessages(['crates_count' => 'Crates count must be greater than zero.']);
        }

        $labour = Labour::query()->findOrFail($labourId);
        $txDate = $date ?? now()->toDateString();
        $fy = $this->assertPeriodOpen($txDate, $labour->company_id, $labour->branch_id);

        $crates = number_format((float) $cratesCount, 3, '.', '');
        $rate = number_format((float) $labour->rate_per_crate, 2, '.', '');
        $amount = bcmul($crates, $rate, 2);

        return LabourWorkLog::withoutGlobalScope('company')->create([
            'company_id' => $labour->company_id,
            'branch_id' => $labour->branch_id,
            'financial_year_id' => $fy->id,
            'date' => $this->parseDate($txDate)->toDateString(),
            'labour_id' => $labour->id,
            'challan_id' => $challanId,
            'sale_id' => $saleId,
            'crates_count' => $crates,
            'rate_per_crate' => $rate,
            'amount' => $amount,
            'is_settled' => false,
        ]);
    }

    /**
     * Weekly Hamal/Labour settlement: sum unsettled logs and post payment voucher.
     *
     * @return array{total_crates: string, total_amount: string, voucher_id: ?int}
     */
    public function settleLabourWeek(int $labourId, string $fromDate, string $toDate, ?string $payDate = null): array
    {
        return $this->transaction(function () use ($labourId, $fromDate, $toDate, $payDate): array {
            $labour = Labour::query()->findOrFail($labourId);
            $logs = LabourWorkLog::query()
                ->where('labour_id', $labourId)
                ->where('is_settled', false)
                ->whereDate('date', '>=', $fromDate)
                ->whereDate('date', '<=', $toDate)
                ->lockForUpdate()
                ->get();

            $totalCrates = '0.000';
            $totalAmount = '0.00';
            foreach ($logs as $l) {
                $totalCrates = bcadd($totalCrates, (string) $l->crates_count, 3);
                $totalAmount = bcadd($totalAmount, (string) $l->amount, 2);
            }

            $voucherId = null;
            if (bccomp($totalAmount, '0.00', 2) > 0) {
                $txDate = $payDate ?? $toDate;
                $labourAcc = Account::withoutGlobalScope('company')->where('company_id', $labour->company_id)->where('code', 'LABOUR_EXP')->first();
                $cashAcc = Account::withoutGlobalScope('company')->where('company_id', $labour->company_id)->where('code', 'CASH')->first();
                if ($labourAcc && $cashAcc) {
                    $voucher = app(PostingService::class)->post(
                        [
                            ['account_id' => $labourAcc->id, 'debit' => $totalAmount, 'narration' => "Hamal settlement: {$labour->name}"],
                            ['account_id' => $cashAcc->id, 'credit' => $totalAmount, 'narration' => "Paid to {$labour->name}"],
                        ],
                        VoucherType::PAYMENT,
                        $txDate,
                        "Hamal Weekly Settlement - {$labour->name}",
                        $labour,
                        $labour->branch_id,
                        $labour->company_id
                    );
                    $voucherId = $voucher->id;
                }

                LabourWorkLog::query()->whereIn('id', $logs->pluck('id'))->update([
                    'is_settled' => true,
                    'settlement_voucher_id' => $voucherId,
                ]);
            }

            return [
                'total_crates' => $totalCrates,
                'total_amount' => $totalAmount,
                'voucher_id' => $voucherId,
            ];
        });
    }

    public function monthlyIncentiveStatement(int $year, int $month): Collection
    {
        $plans = IncentivePlan::query()->with(['salesman', 'user'])->where('is_active', true)->get();

        return $plans->map(function (IncentivePlan $plan) use ($year, $month): array {
            $baseAmount = '0.00';
            if ($plan->basis === 'sale' && $plan->salesman_id) {
                $baseAmount = number_format((float) Sale::query()
                    ->where('salesman_id', $plan->salesman_id)
                    ->where('status', SaleStatus::ACTIVE)
                    ->whereYear('date', $year)
                    ->whereMonth('date', $month)
                    ->sum('total'), 2, '.', '');
            } elseif ($plan->basis === 'collection' && $plan->user_id) {
                $baseAmount = number_format((float) Receipt::query()
                    ->where('collected_by', $plan->user_id)
                    ->whereYear('date', $year)
                    ->whereMonth('date', $month)
                    ->sum('amount'), 2, '.', '');
            }

            $incentive = bcmul($baseAmount, bcdiv((string) $plan->percent, '100', 6), 2);

            return [
                'agent' => $plan->salesman?->name ?? $plan->user?->name ?? '-',
                'basis' => $plan->basis,
                'percent' => $plan->percent,
                'base_amount' => $baseAmount,
                'incentive_amount' => $incentive,
            ];
        });
    }
}
