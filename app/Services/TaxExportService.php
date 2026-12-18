<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Company;
use App\Models\MandiFeeEntry;
use App\Models\MandiReturnTemplate;
use App\Models\RetailPurchase;
use App\Models\Sale;
use App\Models\SaleLine;
use App\Models\Voucher;
use App\Support\TenantContext;
use Illuminate\Support\Collection;

class TaxExportService extends BaseService
{
    public function __construct(
        protected AccountingReportService $accountingReportService,
    ) {}

    public function getSaleRegister(string $fromDate, string $toDate, ?int $companyId = null): Collection
    {
        $cid = $companyId ?? TenantContext::companyId();

        return Sale::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->where('status', 'active')
            ->whereDate('date', '>=', $fromDate)
            ->whereDate('date', '<=', $toDate)
            ->with(['customer', 'lines'])
            ->orderBy('date')
            ->orderBy('id')
            ->get();
    }

    public function getPurchaseItcRegister(string $fromDate, string $toDate, ?int $companyId = null): Collection
    {
        $cid = $companyId ?? TenantContext::companyId();

        return RetailPurchase::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->whereDate('date', '>=', $fromDate)
            ->whereDate('date', '<=', $toDate)
            ->with(['supplier', 'lines.item'])
            ->orderBy('date')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<array{hsn_code: string, qty: string, taxable_value: string, cgst: string, sgst: string, igst: string, total_gst: string}>
     */
    public function getHsnSummary(string $fromDate, string $toDate, ?int $companyId = null): array
    {
        $cid = $companyId ?? TenantContext::companyId();

        $lines = SaleLine::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->whereHas('sale', fn ($q) => $q->where('status', 'active')->whereDate('date', '>=', $fromDate)->whereDate('date', '<=', $toDate))
            ->get();

        $grouped = [];
        foreach ($lines as $line) {
            $hsn = $line->hsn_code ?: 'UNSPECIFIED';
            if (! isset($grouped[$hsn])) {
                $grouped[$hsn] = [
                    'hsn_code' => $hsn,
                    'qty' => '0.000',
                    'taxable_value' => '0.00',
                    'cgst' => '0.00',
                    'sgst' => '0.00',
                    'igst' => '0.00',
                    'total_gst' => '0.00',
                ];
            }

            $grouped[$hsn]['qty'] = bcadd($grouped[$hsn]['qty'], number_format((float) $line->qty, 3, '.', ''), 3);
            $grouped[$hsn]['taxable_value'] = bcadd($grouped[$hsn]['taxable_value'], number_format((float) $line->amount, 2, '.', ''), 2);
            $grouped[$hsn]['cgst'] = bcadd($grouped[$hsn]['cgst'], number_format((float) $line->cgst_amount, 2, '.', ''), 2);
            $grouped[$hsn]['sgst'] = bcadd($grouped[$hsn]['sgst'], number_format((float) $line->sgst_amount, 2, '.', ''), 2);
            $grouped[$hsn]['igst'] = bcadd($grouped[$hsn]['igst'], number_format((float) $line->igst_amount, 2, '.', ''), 2);
            $grouped[$hsn]['total_gst'] = bcadd(
                bcadd($grouped[$hsn]['cgst'], $grouped[$hsn]['sgst'], 2),
                $grouped[$hsn]['igst'],
                2
            );
        }

        return array_values($grouped);
    }

    /**
     * Generate GSTR-1 portal-compatible summary & JSON structure.
     *
     * @return array<string, mixed>
     */
    public function generateGstr1Data(string $fromDate, string $toDate, ?int $companyId = null): array
    {
        $cid = $companyId ?? TenantContext::companyId();
        $company = Company::find($cid);
        $sales = $this->getSaleRegister($fromDate, $toDate, $cid);

        $b2b = [];
        $b2csTaxable = '0.00';
        $b2csCgst = '0.00';
        $b2csSgst = '0.00';
        $b2csIgst = '0.00';
        $exemptTotal = '0.00';

        $totalTaxable = '0.00';
        $totalCgst = '0.00';
        $totalSgst = '0.00';
        $totalIgst = '0.00';

        foreach ($sales as $sale) {
            $taxable = number_format((float) $sale->sub_total, 2, '.', '');
            $cgst = number_format((float) $sale->cgst_amount, 2, '.', '');
            $sgst = number_format((float) $sale->sgst_amount, 2, '.', '');
            $igst = number_format((float) $sale->igst_amount, 2, '.', '');

            $totalTaxable = bcadd($totalTaxable, $taxable, 2);
            $totalCgst = bcadd($totalCgst, $cgst, 2);
            $totalSgst = bcadd($totalSgst, $sgst, 2);
            $totalIgst = bcadd($totalIgst, $igst, 2);

            if ($sale->gst_doc_type === 'bill_of_supply') {
                $exemptTotal = bcadd($exemptTotal, $taxable, 2);

                continue;
            }

            if ($sale->customer?->gstin) {
                $b2b[] = [
                    'ctin' => $sale->customer->gstin,
                    'inv' => [[
                        'inum' => $sale->bill_no,
                        'idt' => $sale->date?->format('d-m-Y'),
                        'val' => (float) $sale->total,
                        'txval' => (float) $taxable,
                        'camt' => (float) $cgst,
                        'samt' => (float) $sgst,
                        'iamt' => (float) $igst,
                        'rchrg' => $sale->is_reverse_charge ? 'Y' : 'N',
                    ]],
                ];
            } else {
                $b2csTaxable = bcadd($b2csTaxable, $taxable, 2);
                $b2csCgst = bcadd($b2csCgst, $cgst, 2);
                $b2csSgst = bcadd($b2csSgst, $sgst, 2);
                $b2csIgst = bcadd($b2csIgst, $igst, 2);
            }
        }

        return [
            'gstin' => $company?->gstin ?? '',
            'fp' => date('mY', strtotime($fromDate)),
            'b2b' => $b2b,
            'b2cs' => [
                'txval' => $b2csTaxable,
                'camt' => $b2csCgst,
                'samt' => $b2csSgst,
                'iamt' => $b2csIgst,
            ],
            'nil_exempt_total' => $exemptTotal,
            'hsn' => $this->getHsnSummary($fromDate, $toDate, $cid),
            'totals' => [
                'taxable' => $totalTaxable,
                'cgst' => $totalCgst,
                'sgst' => $totalSgst,
                'igst' => $totalIgst,
                'total_gst' => bcadd(bcadd($totalCgst, $totalSgst, 2), $totalIgst, 2),
            ],
        ];
    }

    /**
     * Generate GSTR-3B summary matching Sale Register (Output) and Purchase ITC Register (Input).
     *
     * @return array<string, mixed>
     */
    public function generateGstr3bData(string $fromDate, string $toDate, ?int $companyId = null): array
    {
        $cid = $companyId ?? TenantContext::companyId();
        $gstr1 = $this->generateGstr1Data($fromDate, $toDate, $cid);
        $purchases = $this->getPurchaseItcRegister($fromDate, $toDate, $cid);

        $itcTotal = '0.00';
        $purchaseTaxable = '0.00';
        foreach ($purchases as $p) {
            $purchaseTaxable = bcadd($purchaseTaxable, number_format((float) $p->sub_total, 2, '.', ''), 2);
            $itcTotal = bcadd($itcTotal, number_format((float) $p->gst_amount, 2, '.', ''), 2);
        }

        $outGst = $gstr1['totals']['total_gst'];
        $netPayable = bcsub($outGst, $itcTotal, 2);

        return [
            'outward_taxable' => $gstr1['totals']['taxable'],
            'outward_cgst' => $gstr1['totals']['cgst'],
            'outward_sgst' => $gstr1['totals']['sgst'],
            'outward_igst' => $gstr1['totals']['igst'],
            'outward_total_gst' => $outGst,
            'nil_exempt_outward' => $gstr1['nil_exempt_total'],
            'inward_taxable' => $purchaseTaxable,
            'itc_available' => $itcTotal,
            'net_tax_payable' => bccomp($netPayable, '0.00', 2) > 0 ? $netPayable : '0.00',
        ];
    }

    public function generateEnamCsv(string $fromDate, string $toDate, ?int $companyId = null): string
    {
        $cid = $companyId ?? TenantContext::companyId();
        $lines = SaleLine::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->whereHas('sale', fn ($q) => $q->where('status', 'active')->whereDate('date', '>=', $fromDate)->whereDate('date', '<=', $toDate))
            ->with(['sale.customer', 'supplier', 'item'])
            ->get();

        $rows = ["TradeDate,BillNo,Commodity,KisanID,FarmerName,BuyerName,Qty,WeightKg,Rate,Amount"];
        foreach ($lines as $line) {
            $rows[] = implode(',', [
                $line->sale?->date?->format('Y-m-d') ?? '',
                '"' . ($line->sale?->bill_no ?? '') . '"',
                '"' . ($line->item?->name ?? '') . '"',
                '"' . ($line->supplier?->kisan_id ?? '') . '"',
                '"' . ($line->supplier?->name ?? '') . '"',
                '"' . ($line->sale?->customer?->name ?? $line->sale?->walk_in_name ?? '') . '"',
                $line->qty,
                $line->weight,
                $line->rate,
                $line->amount,
            ]);
        }

        return implode("\n", $rows);
    }

    /**
     * Render state-wise mandi fee return rows using configurable template columns.
     *
     * @return array{template: string, state: string, columns: list<string>, rows: list<array<string, mixed>>, total_fee: string}
     */
    public function generateMandiReturnData(string $fromDate, string $toDate, ?MandiReturnTemplate $template = null, ?int $companyId = null): array
    {
        $cid = $companyId ?? TenantContext::companyId();
        $entries = MandiFeeEntry::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->whereDate('date', '>=', $fromDate)
            ->whereDate('date', '<=', $toDate)
            ->with(['item', 'party'])
            ->orderBy('date')
            ->get();

        $columns = $template?->columns_json ?? ['date', 'item_name', 'party_name', 'payer_type', 'sale_value', 'fee_percent', 'fee_amount'];
        $rows = [];
        $totalFee = '0.00';

        foreach ($entries as $entry) {
            $totalFee = bcadd($totalFee, number_format((float) $entry->fee_amount, 2, '.', ''), 2);
            $map = [
                'date' => dmy($entry->date),
                'item_name' => $entry->item?->name ?? '',
                'party_name' => $entry->party?->name ?? '',
                'payer_type' => $entry->payer_type,
                'sale_value' => number_format((float) $entry->sale_value, 2, '.', ''),
                'fee_percent' => number_format((float) $entry->fee_percent, 2, '.', ''),
                'fee_amount' => number_format((float) $entry->fee_amount, 2, '.', ''),
            ];
            $row = [];
            foreach ($columns as $col) {
                $row[$col] = $map[$col] ?? '';
            }
            $rows[] = $row;
        }

        return [
            'template' => $template?->template_name ?? 'Standard Mandi Fee Return',
            'state' => $template?->state_name ?? 'All States',
            'columns' => $columns,
            'rows' => $rows,
            'total_fee' => $totalFee,
        ];
    }

    public function generateTallyXml(string $fromDate, string $toDate, ?int $companyId = null): string
    {
        $cid = $companyId ?? TenantContext::companyId();
        $vouchers = Voucher::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->whereDate('date', '>=', $fromDate)
            ->whereDate('date', '<=', $toDate)
            ->with(['lines.account'])
            ->orderBy('date')
            ->get();

        $xml = ["<ENVELOPE><HEADER><TALLYREQUEST>Import Data</TALLYREQUEST></HEADER><BODY><IMPORTDATA><REQUESTDESC><REPORTNAME>Vouchers</REPORTNAME></REQUESTDESC><REQUESTDATA>"];
        foreach ($vouchers as $v) {
            $vDate = $v->date?->format('Ymd') ?? '';
            $vType = htmlspecialchars((string) ($v->type->value ?? 'Journal'));
            $vNo = htmlspecialchars((string) $v->voucher_no);
            $narr = htmlspecialchars((string) ($v->narration ?? ''));
            $xml[] = "<TALLYMESSAGE><VOUCHER VCHTYPE=\"{$vType}\" ACTION=\"Create\"><DATE>{$vDate}</DATE><VOUCHERNUMBER>{$vNo}</VOUCHERNUMBER><NARRATION>{$narr}</NARRATION>";
            foreach ($v->lines as $line) {
                $ledgerName = htmlspecialchars((string) ($line->account?->name ?? 'Suspense'));
                $isDebit = (float) $line->debit > 0;
                $amt = $isDebit ? '-' . number_format((float) $line->debit, 2, '.', '') : number_format((float) $line->credit, 2, '.', '');
                $deemed = $isDebit ? 'Yes' : 'No';
                $xml[] = "<ALLLEDGERENTRIES.LIST><LEDGERNAME>{$ledgerName}</LEDGERNAME><ISDEEMEDPOSITIVE>{$deemed}</ISDEEMEDPOSITIVE><AMOUNT>{$amt}</AMOUNT></ALLLEDGERENTRIES.LIST>";
            }
            $xml[] = '</VOUCHER></TALLYMESSAGE>';
        }
        $xml[] = '</REQUESTDATA></IMPORTDATA></BODY></ENVELOPE>';

        return implode('', $xml);
    }

    /**
     * Build CA Pack datasets (Ledgers, Trial Balance, GST Sale/Purchase Registers).
     *
     * @return array{ledgers: Collection, trial_balance: array, sale_register: Collection, purchase_register: Collection}
     */
    public function getCaPackData(string $fromDate, string $toDate, ?int $companyId = null): array
    {
        $cid = $companyId ?? TenantContext::companyId();

        return [
            'ledgers' => Account::withoutGlobalScope('company')->where('company_id', $cid)->with('group')->orderBy('name')->get(),
            'trial_balance' => $this->accountingReportService->trialBalance($toDate, null, $cid),
            'sale_register' => $this->getSaleRegister($fromDate, $toDate, $cid),
            'purchase_register' => $this->getPurchaseItcRegister($fromDate, $toDate, $cid),
        ];
    }
}
