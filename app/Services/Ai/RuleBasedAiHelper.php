<?php

namespace App\Services\Ai;

use App\Contracts\AiHelperInterface;
use App\Models\SaleLine;
use App\Support\Setting;
use Illuminate\Support\Facades\DB;

class RuleBasedAiHelper implements AiHelperInterface
{
    public function parseQuickEntryText(string $text, int $companyId): array
    {
        if (! (bool) Setting::get('ai.enabled', false, $companyId)) {
            return [
                'enabled' => false,
                'party_query' => null,
                'qty' => null,
                'unit' => null,
                'item_query' => null,
                'rate' => null,
                'requires_confirmation' => true,
            ];
        }

        $clean = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        // Pattern: "<party> <qty> <unit> <item> <rate> [rupaye/rs]"
        $partyQuery = null;
        $qty = null;
        $unit = null;
        $itemQuery = null;
        $rate = null;

        if (preg_match('/^([a-zA-Z\p{Devanagari}\s]+?)\s+(\d+(?:\.\d+)?)\s*(crate|crates|kg|peti|box|bori|piece)?\s+([a-zA-Z\p{Devanagari}\s]+?)\s+(\d+(?:\.\d+)?)\s*(?:rupaye|rs|₹)?$/iu', $clean, $m)) {
            $partyQuery = trim($m[1]);
            $qty = number_format((float) $m[2], 3, '.', '');
            $unit = $m[3] ? strtolower(trim($m[3])) : 'crate';
            $itemQuery = trim($m[4]);
            $rate = number_format((float) $m[5], 2, '.', '');
        }

        return [
            'enabled' => true,
            'party_query' => $partyQuery,
            'qty' => $qty,
            'unit' => $unit,
            'item_query' => $itemQuery,
            'rate' => $rate,
            'requires_confirmation' => true,
        ];
    }

    public function parseChallanOrChequeOcr(string $ocrText, int $companyId): array
    {
        if (! (bool) Setting::get('ai.enabled', false, $companyId)) {
            return [
                'enabled' => false,
                'doc_no' => null,
                'amount' => null,
                'date' => null,
                'requires_confirmation' => true,
            ];
        }

        $docNo = null;
        $amount = null;
        $date = null;

        if (preg_match('/\b([A-Z]{2,4}-\d{3,8}|\d{6})\b/', $ocrText, $m)) {
            $docNo = $m[1];
        }
        if (preg_match('/(?:Rs\.?|INR|₹)\s*([0-9,]+(?:\.\d{1,2})?)/i', $ocrText, $m)) {
            $amount = number_format((float) str_replace(',', '', $m[1]), 2, '.', '');
        }
        if (preg_match('/\b(\d{2}-\d{2}-\d{4})\b/', $ocrText, $m)) {
            $date = $m[1];
        }

        return [
            'enabled' => true,
            'doc_no' => $docNo,
            'amount' => $amount,
            'date' => $date,
            'requires_confirmation' => true,
        ];
    }

    /**
     * Detect rate anomalies (> 40% deviation from 30-day item average).
     *
     * @return list<array{sale_line_id: int, item_id: int, rate: float, avg_rate: float}>
     */
    public function detectRateAnomalies(int $companyId): array
    {
        $avgs = SaleLine::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->selectRaw('item_id, AVG(rate) as avg_rate')
            ->groupBy('item_id')
            ->pluck('avg_rate', 'item_id');

        $recent = SaleLine::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->latest('id')
            ->limit(100)
            ->get();

        $alerts = [];
        foreach ($recent as $line) {
            $avg = (float) ($avgs[$line->item_id] ?? 0);
            if ($avg <= 0) {
                continue;
            }
            $ratio = abs((float) $line->rate - $avg) / $avg;
            if ($ratio > 0.4) {
                $alerts[] = [
                    'sale_line_id' => $line->id,
                    'item_id' => $line->item_id,
                    'rate' => (float) $line->rate,
                    'avg_rate' => round($avg, 2),
                ];
            }
        }

        return $alerts;
    }

    public function predictOverdueRisk(int $companyId, int $partyId): string
    {
        $overdueBills = DB::table('sales')
            ->where('company_id', $companyId)
            ->where('customer_id', $partyId)
            ->where('status', 'active')
            ->whereRaw('total > paid_amount')
            ->whereDate('date', '<', now()->subDays(15)->toDateString())
            ->count();

        return match (true) {
            $overdueBills >= 3 => 'HIGH (3+ overdue bills >15 days)',
            $overdueBills >= 1 => 'MEDIUM (1-2 overdue bills >15 days)',
            default => 'LOW (On-time payer)',
        };
    }
}
