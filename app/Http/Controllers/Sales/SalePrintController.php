<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Support\QrCodeSvg;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SalePrintController extends Controller
{
    public function show(Sale $sale, string $format = '80mm'): View
    {
        Gate::authorize('print', $sale);

        $resolvedFormat = in_array($format, ['a5', '80mm'], true) ? $format : '80mm';
        $sale->load(['company', 'branch', 'customer', 'salesman', 'lines.item', 'lines.lot', 'charges.charge']);

        $qrSvg = QrCodeSvg::make($sale->bill_no, $resolvedFormat === '80mm' ? 72 : 88);

        return view('sales.print-bill', [
            'sale' => $sale,
            'format' => $resolvedFormat,
            'qrSvg' => $qrSvg,
        ]);
    }
}
