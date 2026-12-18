<?php

namespace App\Http\Controllers\Patti;

use App\Http\Controllers\Controller;
use App\Models\Patti;
use App\Services\CrateService;
use App\Services\PrintService;
use App\Support\QrCodeSvg;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PattiPrintController extends Controller
{
    public function show(Patti $patti, string $format = 'bilingual'): View|Response
    {
        Gate::authorize('print', $patti);

        $patti->load(['company', 'branch', 'supplier', 'lines.item', 'lines.lot', 'charges', 'payments']);
        $crateBalance = app(CrateService::class)->getPartyCrateBalance($patti->supplier_id, $patti->company_id);
        $qrSvg = QrCodeSvg::make($patti->patti_no . '-v' . $patti->version, 84);

        $tenDayLedger = $format === '10day'
            ? Patti::query()
                ->where('supplier_id', $patti->supplier_id)
                ->whereDate('patti_date', '>=', now()->subDays(10)->toDateString())
                ->orderByDesc('patti_date')
                ->get()
            : collect();

        $data = [
            'patti' => $patti,
            'format' => $format,
            'crateBalance' => $crateBalance,
            'qrSvg' => $qrSvg,
            'tenDayLedger' => $tenDayLedger,
        ];

        if ($format === 'pdf') {
            return app(PrintService::class)->renderPdf('patti.print', $data, 'a4')
                ->stream('patti-' . $patti->patti_no . '.pdf');
        }

        return view('patti.print', $data + ['isPdf' => false, 'fontCss' => '']);
    }
}
