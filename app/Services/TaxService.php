<?php

namespace App\Services;

use App\Contracts\GspClientInterface;
use App\Enums\VoucherType;
use App\Models\Account;
use App\Models\Company;
use App\Models\ComplianceLicence;
use App\Models\EinvoiceEwayLog;
use App\Models\Item;
use App\Models\MandiFeeEntry;
use App\Models\Party;
use App\Models\Sale;
use App\Models\TdsDeduction;
use App\Models\TdsSection;
use App\Support\Setting;
use App\Support\TenantContext;
use Illuminate\Support\Collection;

class TaxService extends BaseService
{
    public function __construct(
        protected DateLockService $dateLockService,
        protected PostingService $postingService,
        protected GspClientInterface $gspClient,
    ) {}

    /**
     * Calculate configurable GST split (CGST+SGST for intra-state, IGST for inter-state).
     *
     * @return array{hsn_code: string|null, taxability: string, gst_percent: string, cgst_amount: string, sgst_amount: string, igst_amount: string, total_gst: string}
     */
    public function calculateLineGst(Item $item, string $taxableAmount, ?string $sellerState, ?string $buyerState): array
    {
        $taxability = (string) ($item->taxability ?: 'taxable');
        $gstPercent = number_format((float) $item->gst_percent, 2, '.', '');

        if ($taxability !== 'taxable' || bccomp($gstPercent, '0.00', 2) <= 0 || bccomp($taxableAmount, '0.00', 2) <= 0) {
            return [
                'hsn_code' => $item->hsn_code,
                'taxability' => $taxability,
                'gst_percent' => '0.00',
                'cgst_amount' => '0.00',
                'sgst_amount' => '0.00',
                'igst_amount' => '0.00',
                'total_gst' => '0.00',
            ];
        }

        $totalGst = bcdiv(bcmul($taxableAmount, $gstPercent, 4), '100', 2);
        $isInterState = $sellerState && $buyerState
            && mb_strtolower(trim($sellerState)) !== mb_strtolower(trim($buyerState));

        if ($isInterState) {
            return [
                'hsn_code' => $item->hsn_code,
                'taxability' => $taxability,
                'gst_percent' => $gstPercent,
                'cgst_amount' => '0.00',
                'sgst_amount' => '0.00',
                'igst_amount' => $totalGst,
                'total_gst' => $totalGst,
            ];
        }

        $cgst = bcdiv($totalGst, '2', 2);
        $sgst = bcsub($totalGst, $cgst, 2);

        return [
            'hsn_code' => $item->hsn_code,
            'taxability' => $taxability,
            'gst_percent' => $gstPercent,
            'cgst_amount' => $cgst,
            'sgst_amount' => $sgst,
            'igst_amount' => '0.00',
            'total_gst' => $totalGst,
        ];
    }

    /**
     * Snapshot GST rates/amounts onto Sale and SaleLines so future master rate edits never alter historical bills.
     */
    public function applySaleGstSnapshot(Sale $sale): Sale
    {
        return $this->transaction(function () use ($sale) {
            $sale->loadMissing(['lines.item', 'customer']);
            $company = Company::find($sale->company_id);
            $sellerState = $company?->state;
            $buyerState = $sale->customer?->state ?? $sellerState;

            $cgstSum = '0.00';
            $sgstSum = '0.00';
            $igstSum = '0.00';
            $hasTaxableLine = false;
            $isReverseCharge = false;

            foreach ($sale->lines as $line) {
                $item = $line->item;
                if (! $item) {
                    continue;
                }

                if ($item->is_reverse_charge) {
                    $isReverseCharge = true;
                }

                $tax = $this->calculateLineGst(
                    $item,
                    number_format((float) $line->amount, 2, '.', ''),
                    $sellerState,
                    $buyerState
                );

                if ($tax['taxability'] === 'taxable') {
                    $hasTaxableLine = true;
                }

                $line->update([
                    'hsn_code' => $tax['hsn_code'],
                    'taxability' => $tax['taxability'],
                    'gst_percent' => $tax['gst_percent'],
                    'cgst_amount' => $tax['cgst_amount'],
                    'sgst_amount' => $tax['sgst_amount'],
                    'igst_amount' => $tax['igst_amount'],
                ]);

                $cgstSum = bcadd($cgstSum, $tax['cgst_amount'], 2);
                $sgstSum = bcadd($sgstSum, $tax['sgst_amount'], 2);
                $igstSum = bcadd($igstSum, $tax['igst_amount'], 2);
            }

            $totalGst = bcadd(bcadd($cgstSum, $sgstSum, 2), $igstSum, 2);
            $docType = $hasTaxableLine ? 'tax_invoice' : 'bill_of_supply';
            $newTotal = bcadd(
                bcsub(
                    bcadd((string) $sale->sub_total, (string) $sale->extra_charges, 2),
                    (string) $sale->discount,
                    2
                ),
                bcadd((string) $sale->round_off, $totalGst, 2),
                2
            );

            $sale->update([
                'gst_doc_type' => $docType,
                'is_reverse_charge' => $isReverseCharge,
                'place_of_supply_state' => $buyerState,
                'cgst_amount' => $cgstSum,
                'sgst_amount' => $sgstSum,
                'igst_amount' => $igstSum,
                'total_gst_amount' => $totalGst,
                'total' => $newTotal,
            ]);

            return $sale->fresh(['lines.item', 'customer']);
        });
    }

    public function deductTds(
        int $tdsSectionId,
        int $partyId,
        string $date,
        string|float $grossAmount,
        ?string $refType = null,
        ?int $refId = null,
        ?int $companyId = null,
        ?int $branchId = null,
    ): TdsDeduction {
        $cid = $companyId ?? TenantContext::companyId();
        $bid = $branchId ?? TenantContext::branchId();

        return $this->transaction(function () use ($tdsSectionId, $partyId, $date, $grossAmount, $refType, $refId, $cid, $bid) {
            $fy = $this->dateLockService->assertPeriodOpen($date, $cid);
            $section = TdsSection::withoutGlobalScope('company')->where('company_id', $cid)->findOrFail($tdsSectionId);
            $party = Party::withoutGlobalScope('company')->where('company_id', $cid)->findOrFail($partyId);

            $gross = number_format((float) $grossAmount, 2, '.', '');
            $rate = number_format((float) $section->rate_percent, 2, '.', '');
            $threshold = number_format((float) $section->threshold_amount, 2, '.', '');

            $tdsAmount = bccomp($gross, $threshold, 2) >= 0 && bccomp($rate, '0.00', 2) > 0
                ? bcdiv(bcmul($gross, $rate, 4), '100', 2)
                : '0.00';
            $netAmount = bcsub($gross, $tdsAmount, 2);

            $voucherId = null;
            if (bccomp($tdsAmount, '0.00', 2) > 0) {
                $tdsAcc = Account::withoutGlobalScope('company')->where('company_id', $cid)->where('code', 'TDS')->first();
                $partyAcc = Account::withoutGlobalScope('company')->where('company_id', $cid)->where('party_id', $party->id)->first();
                if ($tdsAcc && $partyAcc) {
                    $voucher = $this->postingService->post([
                        ['account_id' => $partyAcc->id, 'party_id' => $party->id, 'debit' => $tdsAmount, 'narration' => "TDS {$section->code}"],
                        ['account_id' => $tdsAcc->id, 'credit' => $tdsAmount, 'narration' => "TDS {$section->code} on {$party->name}"],
                    ], VoucherType::JOURNAL, $date, "TDS Deduction {$section->code}", null, $bid, $cid);
                    $voucherId = $voucher->id;
                }
            }

            return TdsDeduction::create([
                'company_id' => $cid,
                'branch_id' => $bid,
                'financial_year_id' => $fy?->id,
                'tds_section_id' => $section->id,
                'party_id' => $party->id,
                'date' => $date,
                'gross_amount' => $gross,
                'tds_rate' => $rate,
                'tds_amount' => $tdsAmount,
                'net_amount' => $netAmount,
                'ref_type' => $refType,
                'ref_id' => $refId,
                'voucher_id' => $voucherId,
            ]);
        });
    }

    public function isLiveGspConfigured(?int $companyId = null): bool
    {
        if ($this->gspClient instanceof \App\Services\Tax\FakeGspClient) {
            return false;
        }

        $cid = $companyId ?? TenantContext::companyId();

        return trim((string) Setting::get('gst.gsp_client_id', '', $cid)) !== ''
            && trim((string) Setting::get('gst.gsp_client_secret', '', $cid)) !== '';
    }

    public function generateEinvoice(Sale $sale, bool $simulateFailure = false): EinvoiceEwayLog
    {
        $sale->loadMissing(['lines.item', 'customer']);
        $company = Company::find($sale->company_id);

        $payload = [
            'doc_no' => $sale->bill_no,
            'doc_date' => $sale->date?->format('d/m/Y'),
            'seller_gstin' => $company?->gstin,
            'buyer_gstin' => $sale->customer?->gstin,
            'total_value' => (float) $sale->total,
            'simulate_failure' => $simulateFailure,
        ];

        $credentials = [
            'client_id' => Setting::get('gst.gsp_client_id', '', $sale->company_id),
            'client_secret' => Setting::get('gst.gsp_client_secret', '', $sale->company_id),
        ];

        if (app()->environment('production') && ! $this->isLiveGspConfigured($sale->company_id)) {
            $res = [
                'success' => false,
                'error' => 'Live GSP integration is not configured (Configuration Required).',
                'raw' => ['status' => 0, 'configuration_required' => true],
            ];
        } else {
            $res = $this->gspClient->generateEinvoice($payload, $credentials);
        }

        return EinvoiceEwayLog::create([
            'company_id' => $sale->company_id,
            'branch_id' => $sale->branch_id,
            'doc_type' => 'einvoice',
            'source_type' => Sale::class,
            'source_id' => $sale->id,
            'doc_no' => $sale->bill_no,
            'provider' => $this->gspClient->providerName(),
            'status' => $res['success'] ? 'success' : 'failed',
            'irn' => $res['irn'] ?? null,
            'ack_no' => $res['ack_no'] ?? null,
            'request_payload' => $payload,
            'response_payload' => $res['raw'] ?? $res,
            'error_message' => $res['error'] ?? null,
            'attempts' => 1,
        ]);
    }

    public function generateEwayBill(Sale $sale, bool $simulateFailure = false): EinvoiceEwayLog
    {
        $sale->loadMissing(['customer']);
        $company = Company::find($sale->company_id);

        $payload = [
            'doc_no' => $sale->bill_no,
            'seller_gstin' => $company?->gstin,
            'buyer_gstin' => $sale->customer?->gstin,
            'total_value' => (float) $sale->total,
            'simulate_failure' => $simulateFailure,
        ];

        $credentials = [
            'client_id' => Setting::get('gst.gsp_client_id', '', $sale->company_id),
            'client_secret' => Setting::get('gst.gsp_client_secret', '', $sale->company_id),
        ];

        if (app()->environment('production') && ! $this->isLiveGspConfigured($sale->company_id)) {
            $res = [
                'success' => false,
                'error' => 'Live GSP integration is not configured (Configuration Required).',
                'raw' => ['status' => 0, 'configuration_required' => true],
            ];
        } else {
            $res = $this->gspClient->generateEwayBill($payload, $credentials);
        }

        return EinvoiceEwayLog::create([
            'company_id' => $sale->company_id,
            'branch_id' => $sale->branch_id,
            'doc_type' => 'eway',
            'source_type' => Sale::class,
            'source_id' => $sale->id,
            'doc_no' => $sale->bill_no,
            'provider' => $this->gspClient->providerName(),
            'status' => $res['success'] ? 'success' : 'failed',
            'eway_bill_no' => $res['eway_bill_no'] ?? null,
            'request_payload' => $payload,
            'response_payload' => $res['raw'] ?? $res,
            'error_message' => $res['error'] ?? null,
            'attempts' => 1,
        ]);
    }

    public function retryEinvoiceEwayLog(EinvoiceEwayLog $log): EinvoiceEwayLog
    {
        $payload = $log->request_payload ?? ['doc_no' => $log->doc_no];
        $payload['simulate_failure'] = false;

        $credentials = [
            'client_id' => Setting::get('gst.gsp_client_id', '', $log->company_id),
            'client_secret' => Setting::get('gst.gsp_client_secret', '', $log->company_id),
        ];

        if (app()->environment('production') && ! $this->isLiveGspConfigured($log->company_id)) {
            $res = [
                'success' => false,
                'error' => 'Live GSP integration is not configured (Configuration Required).',
                'raw' => ['status' => 0, 'configuration_required' => true],
            ];
        } else {
            $res = $log->doc_type === 'eway'
                ? $this->gspClient->generateEwayBill($payload, $credentials)
                : $this->gspClient->generateEinvoice($payload, $credentials);
        }

        $log->update([
            'status' => $res['success'] ? 'success' : 'failed',
            'irn' => $res['irn'] ?? $log->irn,
            'ack_no' => $res['ack_no'] ?? $log->ack_no,
            'eway_bill_no' => $res['eway_bill_no'] ?? $log->eway_bill_no,
            'response_payload' => $res['raw'] ?? $res,
            'error_message' => $res['error'] ?? null,
            'attempts' => $log->attempts + 1,
        ]);

        return $log->fresh();
    }

    /**
     * Record mandi fee entries per applicable sale line using configured item/company/setting rate.
     *
     * @return list<MandiFeeEntry>
     */
    public function recordMandiFeeForSale(Sale $sale): array
    {
        MandiFeeEntry::withoutGlobalScope('company')
            ->where('company_id', $sale->company_id)
            ->where('source_type', Sale::class)
            ->where('source_id', $sale->id)
            ->delete();

        $sale->loadMissing(['lines.item']);
        $company = Company::find($sale->company_id);
        $payer = (string) Setting::get('gst.mandi_fee_payer', 'buyer', $sale->company_id);
        $defaultRate = (float) ($company?->default_mandi_fee_rate ?? Setting::get('gst.default_mandi_fee_percent', 0, $sale->company_id));

        $entries = [];
        foreach ($sale->lines as $line) {
            $item = $line->item;
            if (! $item || ! $item->mandi_fee_applicable) {
                continue;
            }

            $feePct = number_format((float) ($item->mandi_fee_percent ?? $defaultRate), 2, '.', '');
            if (bccomp($feePct, '0.00', 2) <= 0) {
                continue;
            }

            $saleVal = number_format((float) $line->amount, 2, '.', '');
            $feeAmt = bcdiv(bcmul($saleVal, $feePct, 4), '100', 2);

            $entries[] = MandiFeeEntry::create([
                'company_id' => $sale->company_id,
                'branch_id' => $sale->branch_id,
                'financial_year_id' => $sale->financial_year_id,
                'date' => $sale->date,
                'item_id' => $item->id,
                'party_id' => $payer === 'seller' ? $line->supplier_id : $sale->customer_id,
                'payer_type' => $payer,
                'sale_value' => $saleVal,
                'fee_percent' => $feePct,
                'fee_amount' => $feeAmt,
                'source_type' => Sale::class,
                'source_id' => $sale->id,
            ]);
        }

        return $entries;
    }

    public function getExpiringLicences(int $withinDays = 30, ?int $companyId = null): Collection
    {
        $cid = $companyId ?? TenantContext::companyId();
        $cutoff = now()->addDays($withinDays)->toDateString();

        return ComplianceLicence::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->where('is_active', true)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', $cutoff)
            ->orderBy('expiry_date')
            ->get();
    }
}
