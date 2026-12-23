<?php

namespace App\Exceptions;

use App\Models\FinancialYear;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PeriodLockedException extends RuntimeException
{
    public static function noActiveFinancialYear(CarbonInterface $date): self
    {
        return new self(__('messages.no_financial_year_for_date', [
            'date' => $date->format('d-m-Y'),
        ]));
    }

    public static function financialYearClosed(FinancialYear $financialYear): self
    {
        return new self(__('messages.financial_year_closed', [
            'year' => $financialYear->name,
        ]));
    }

    public static function beforeLockDate(CarbonInterface $lockDate): self
    {
        return new self(__('messages.date_before_lock_date', [
            'date' => $lockDate->format('d-m-Y'),
        ]));
    }

    public static function dateLocked(CarbonInterface $date, ?string $reason = null): self
    {
        return new self(__('messages.date_is_locked', [
            'date' => $date->format('d-m-Y'),
            'reason' => $reason ?: __('messages.default_lock_reason'),
        ]));
    }

    public static function lockedTillDate(CarbonInterface $tillDate, CarbonInterface $entryDate, ?string $reason = null): self
    {
        return new self(__('messages.date_locked_till', [
            'date' => $entryDate->format('d-m-Y'),
            'till_date' => $tillDate->format('d-m-Y'),
            'reason' => $reason ?: __('messages.default_lock_reason'),
        ]));
    }

    public function render(Request $request): ?JsonResponse
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'status' => 'error',
                'message' => $this->getMessage(),
            ], 422);
        }

        return null;
    }
}
