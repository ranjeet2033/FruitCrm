<?php

namespace App\Reports;

use App\Models\User;
use App\Reports\Definitions\FinanceAndAdminReports;
use App\Reports\Definitions\OperationsReports;
use App\Reports\Definitions\TradeReports;

class ReportRegistry
{
    /**
     * @return list<BaseReport>
     */
    public static function all(): array
    {
        return array_merge(
            TradeReports::all(),
            OperationsReports::all(),
            FinanceAndAdminReports::all(),
        );
    }

    /**
     * @return list<BaseReport>
     */
    public static function forUser(?User $user): array
    {
        return array_values(array_filter(
            self::all(),
            fn (BaseReport $r) => $r->canView($user)
        ));
    }

    public static function find(string $key): ?BaseReport
    {
        foreach (self::all() as $report) {
            if ($report->key() === $key) {
                return $report;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function categories(): array
    {
        return ['SALES', 'INWARD', 'SUPPLIER', 'CUSTOMER', 'UGRAHI', 'STOCK', 'CRATES', 'ACCOUNTS', 'PROFIT', 'TAX', 'STAFF', 'ADMIN', 'RETAIL'];
    }
}
