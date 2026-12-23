<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\RetailDailyRate;
use App\Models\RetailSale;
use App\Services\PrintService;
use App\Support\TenantContext;
use Illuminate\Http\Request;

class RetailPosPrintController extends Controller
{
    protected function authorizePrint(): void
    {
        $user = auth()->user();
        abort_unless(
            $user && (
                $user->hasAnyRole(['Super Admin', 'Owner'])
                || $user->can('retail_pos.print')
                || $user->can('retail_pos.view')
                || $user->can('sales.print')
                || $user->can('sales.view')
            ),
            403
        );
    }

    public function receipt(RetailSale $sale, string $format = '80mm', PrintService $printService)
    {
        $this->authorizePrint();
        abort_unless((int) $sale->company_id === (int) TenantContext::companyId(), 403);
        $sale->load(['lines.item', 'customer', 'counter', 'shift.cashier']);
        $company = Company::find($sale->company_id);

        $upiQr = $company && (float) $sale->total > 0
            ? $printService->upiQrSvg($company, (float) $sale->total, $sale->bill_no, 110)
            : null;

        $viewData = [
            'sale' => $sale,
            'company' => $company,
            'format' => in_array($format, ['58mm', '80mm', 'a4', 'gst'], true) ? $format : '80mm',
            'upiQr' => $upiQr,
        ];

        if ($format === 'pdf') {
            return $printService->renderPdf('pos.receipt', $viewData, '80mm')->stream($sale->bill_no . '.pdf');
        }

        return view('pos.receipt', $viewData);
    }

    public function rateBoard(Request $request)
    {
        $this->authorizePrint();
        $date = $request->query('date', now()->toDateString());
        $cid = TenantContext::companyId();
        $company = Company::find($cid);

        $rates = RetailDailyRate::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->whereDate('date', $date)
            ->where('is_active', true)
            ->with('item.group')
            ->orderBy('item_id')
            ->get();

        return view('pos.rate-board-print', [
            'company' => $company,
            'date' => $date,
            'rates' => $rates,
        ]);
    }
}
