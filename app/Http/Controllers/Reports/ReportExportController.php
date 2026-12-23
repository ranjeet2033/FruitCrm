<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Reports\ReportRegistry;
use App\Services\PrintService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Facades\Excel;

class ReportExportController extends Controller
{
    public function export(Request $request, string $key, string $format, PrintService $printService)
    {
        $report = ReportRegistry::find($key);
        abort_unless($report !== null, 404);
        abort_unless($report->canView(auth()->user()), 403);

        $filters = $request->only(['from_date', 'to_date', 'branch_id', 'party_id', 'item_id', 'area_id', 'salesman_id']);
        $columns = $report->columns();
        $rows = $report->exportRows($filters);
        $totals = $report->totals($filters);

        if ($format === 'csv') {
            $headers = array_column($columns, 'label');
            $lines = [implode(',', array_map(fn ($h) => '"' . str_replace('"', '""', $h) . '"', $headers))];
            foreach ($rows as $r) {
                $lines[] = implode(',', array_map(fn ($v) => '"' . str_replace('"', '""', (string) $v) . '"', array_values($r)));
            }

            return response(implode("\n", $lines), 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="' . $key . '.csv"',
            ]);
        }

        if ($format === 'excel') {
            $headings = array_column($columns, 'label');
            $dataRows = array_map(fn ($r) => array_values($r), $rows);

            if ($totals !== []) {
                $totRow = [];
                foreach ($columns as $idx => $col) {
                    $totRow[] = $idx === 0 ? __('m21.totals') : ($totals[$col['key']] ?? '');
                }
                $dataRows[] = $totRow;
            }

            $export = new class($headings, $dataRows) implements FromArray, WithHeadings
            {
                public function __construct(private array $headings, private array $rows) {}

                public function headings(): array
                {
                    return $this->headings;
                }

                public function array(): array
                {
                    return $this->rows;
                }
            };

            return Excel::download($export, $key . '.xlsx');
        }

        $company = Company::find(TenantContext::companyId());
        $viewData = [
            'report' => $report,
            'columns' => $columns,
            'rows' => $rows,
            'totals' => $totals,
            'filters' => $filters,
            'company' => $company,
        ];

        if ($format === 'pdf') {
            $pdf = $printService->renderPdf('reports.print', $viewData, 'a4');

            return $pdf->stream($key . '.pdf');
        }

        return view('reports.print', $viewData);
    }
}
