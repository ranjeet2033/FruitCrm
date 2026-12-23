<?php

namespace App\Http\Controllers\Tax;

use App\Http\Controllers\Controller;
use App\Services\TaxExportService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Facades\Excel;

class ComplianceExportController extends Controller
{
    protected function authorizeExport(): void
    {
        $user = auth()->user();
        abort_unless(
            $user && (
                $user->hasAnyRole(['Super Admin', 'Owner'])
                || $user->can('gst_compliance.export')
                || $user->can('gst_compliance.view')
                || $user->can('accounts.view')
            ),
            403
        );
    }

    public function gstr1Json(Request $request, TaxExportService $exportService)
    {
        $this->authorizeExport();
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $data = $exportService->generateGstr1Data($from, $to);

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="GSTR1_' . $from . '_' . $to . '.json"',
        ]);
    }

    public function gstr3bJson(Request $request, TaxExportService $exportService)
    {
        $this->authorizeExport();
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $data = $exportService->generateGstr3bData($from, $to);

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="GSTR3B_' . $from . '_' . $to . '.json"',
        ]);
    }

    public function enamCsv(Request $request, TaxExportService $exportService)
    {
        $this->authorizeExport();
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $csv = $exportService->generateEnamCsv($from, $to);

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="eNAM_Trade_' . $from . '_' . $to . '.csv"',
        ]);
    }

    public function tallyXml(Request $request, TaxExportService $exportService)
    {
        $this->authorizeExport();
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $xml = $exportService->generateTallyXml($from, $to);

        return response($xml, 200, [
            'Content-Type' => 'application/xml',
            'Content-Disposition' => 'attachment; filename="Tally_Vouchers_' . $from . '_' . $to . '.xml"',
        ]);
    }

    public function caExcelPack(Request $request, TaxExportService $exportService)
    {
        $this->authorizeExport();
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $pack = $exportService->getCaPackData($from, $to);

        $export = new class($pack) implements WithMultipleSheets
        {
            public function __construct(private array $pack) {}

            public function sheets(): array
            {
                $ledgerRows = [['Code', 'Name', 'Group', 'Opening', 'Dr/Cr']];
                foreach ($this->pack['ledgers'] as $l) {
                    $ledgerRows[] = [$l->code, $l->name, $l->group?->name, $l->opening_balance, $l->dr_cr?->value ?? $l->dr_cr];
                }

                $tbRows = [['Account', 'Debit', 'Credit']];
                foreach (($this->pack['trial_balance']['rows'] ?? []) as $r) {
                    $tbRows[] = [$r['account_name'] ?? '', $r['debit'] ?? 0, $r['credit'] ?? 0];
                }

                $saleRows = [['Date', 'BillNo', 'DocType', 'Customer', 'Taxable', 'CGST', 'SGST', 'IGST', 'Total']];
                foreach ($this->pack['sale_register'] as $s) {
                    $saleRows[] = [$s->date?->format('d-m-Y'), $s->bill_no, $s->gst_doc_type, $s->customer?->name ?? $s->walk_in_name, $s->sub_total, $s->cgst_amount, $s->sgst_amount, $s->igst_amount, $s->total];
                }

                $purchRows = [['Date', 'BillNo', 'Supplier', 'Taxable', 'ITC_GST', 'Total']];
                foreach ($this->pack['purchase_register'] as $p) {
                    $purchRows[] = [$p->date?->format('d-m-Y'), $p->bill_no, $p->supplier?->name, $p->sub_total, $p->gst_amount, $p->total];
                }

                return [
                    $this->makeSheet('Ledgers', $ledgerRows),
                    $this->makeSheet('TrialBalance', $tbRows),
                    $this->makeSheet('SaleRegister', $saleRows),
                    $this->makeSheet('PurchaseITC', $purchRows),
                ];
            }

            private function makeSheet(string $title, array $rows): object
            {
                return new class($title, $rows) implements FromArray, WithTitle
                {
                    public function __construct(private string $title, private array $rows) {}

                    public function array(): array
                    {
                        return $this->rows;
                    }

                    public function title(): string
                    {
                        return $this->title;
                    }
                };
            }
        };

        return Excel::download($export, 'CA_Compliance_Pack_' . $from . '_' . $to . '.xlsx');
    }
}
