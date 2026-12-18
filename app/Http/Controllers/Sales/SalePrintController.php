<?php

namespace App\Http\Controllers\Sales;

use App\Enums\PrintDocType;
use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Services\PrintService;
use App\Support\QrCodeSvg;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SalePrintController extends Controller
{
    public function show(Request $request, Sale $sale, string $format = '80mm'): View|Response
    {
        Gate::authorize('print', $sale);

        $printService = app(PrintService::class);
        $sale->load(['company', 'branch', 'customer', 'salesman', 'lines.item', 'lines.lot', 'charges.charge']);

        $isPdf = $format === 'pdf';
        $paper = $isPdf ? (string) $request->query('paper', 'a4') : $format;
        if (! in_array($paper, ['58mm', '80mm', 'a5', 'a4', 'dot_matrix'], true)) {
            $paper = '80mm';
        }

        $sale->increment('print_count');
        $isDuplicate = $sale->print_count > 1 || $request->boolean('reprint');

        $printFormat = $printService->getFormat($sale->company_id, PrintDocType::CUSTOMER_BILL, $paper);
        $balances = $printService->getCustomerBillBalances($sale);

        $qrSize = in_array($paper, ['58mm', '80mm'], true) ? 68 : 84;
        $billQr = QrCodeSvg::make($sale->bill_no, $qrSize);
        $upiQr = $printService->upiQrSvg($sale->company, $sale->total, $sale->bill_no, $qrSize);

        $data = [
            'sale' => $sale,
            'format' => $paper,
            'printFormat' => $printFormat,
            'isDuplicate' => $isDuplicate && ($printFormat->show_duplicate_watermark ?? true),
            'balances' => $balances,
            'qrSvg' => $billQr,
            'upiQrSvg' => $upiQr,
            'wordsEn' => amountInWords(abs((float) $sale->total), 'en'),
            'wordsHi' => amountInWords(abs((float) $sale->total), 'hi'),
        ];

        if ($isPdf) {
            return $printService->renderPdf('sales.print-bill', $data, $paper)
                ->stream('bill-' . $sale->bill_no . '.pdf');
        }

        return view('sales.print-bill', $data + ['isPdf' => false, 'fontCss' => '']);
    }
}
