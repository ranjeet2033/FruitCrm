<?php

namespace App\Http\Controllers\Inward;

use App\Http\Controllers\Controller;
use App\Models\Challan;
use App\Support\QrCodeSvg;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChallanPrintController extends Controller
{
    public function show(Challan $challan, string $format = 'a5'): View
    {
        Gate::authorize('print', $challan);

        $resolvedFormat = in_array($format, ['a5', '80mm'], true) ? $format : 'a5';

        $challan->load([
            'company',
            'branch',
            'vehicle',
            'transporter',
            'lines.supplier',
            'lines.item',
            'lines.grade',
            'lines.lot',
            'crateEntries.crateType',
        ]);

        $qrSvg = QrCodeSvg::make(
            $challan->challan_no,
            $resolvedFormat === '80mm' ? 76 : 92
        );

        return view('inward.print-gate-pass', [
            'challan' => $challan,
            'format' => $resolvedFormat,
            'qrSvg' => $qrSvg,
        ]);
    }
}
