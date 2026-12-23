<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\ChequeLayout;
use App\Models\Party;
use App\Models\Voucher;
use App\Services\PrintService;
use App\Support\QrCodeSvg;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerBillingPrintController extends Controller
{
    public function dailyConsolidated(Request $request, Party $customer, ?string $date = null, string $format = 'a5'): View|Response
    {
        Gate::authorize('view', $customer);

        $resolvedDate = $date ?: now()->toDateString();
        $printService = app(PrintService::class);
        $data = $printService->getCustomerDailyConsolidatedData($customer->id, $resolvedDate);
        $data['format'] = $format === 'pdf' ? 'a4' : $format;
        $data['wordsEn'] = amountInWords(abs((float) $data['today_bill']), 'en');
        $data['wordsHi'] = amountInWords(abs((float) $data['today_bill']), 'hi');
        $data['upiQrSvg'] = $printService->upiQrSvg($data['company'], $data['closing_balance'], 'DAILY-' . $customer->code, 72);

        if ($format === 'pdf') {
            return $printService->renderPdf('billing.daily-consolidated', $data, 'a4')
                ->stream('daily-bill-' . $customer->code . '-' . $resolvedDate . '.pdf');
        }

        return view('billing.daily-consolidated', $data + ['isPdf' => false, 'fontCss' => '']);
    }

    public function customerStatement(Request $request, Party $customer, string $format = 'html'): View|Response
    {
        Gate::authorize('view', $customer);

        $fromDate = (string) $request->query('from', now()->startOfMonth()->toDateString());
        $toDate = (string) $request->query('to', now()->toDateString());

        $printService = app(PrintService::class);
        $data = $printService->getCustomerStatementData($customer->id, $fromDate, $toDate);

        if ($format === 'pdf') {
            return $printService->renderPdf('billing.customer-statement', $data, 'a4')
                ->stream('statement-' . $customer->code . '.pdf');
        }

        return view('billing.customer-statement', $data + ['isPdf' => false, 'fontCss' => '']);
    }

    public function voucherPrint(Request $request, Voucher $voucher, string $format = 'a5'): View|Response
    {
        Gate::authorize('view', $voucher);

        $voucher->load(['company', 'branch', 'lines.account', 'lines.party']);
        $voucher->increment('print_count');
        $isDuplicate = $voucher->print_count > 1 || $request->boolean('reprint');

        $printService = app(PrintService::class);
        $data = [
            'voucher' => $voucher,
            'format' => $format === 'pdf' ? 'a5' : $format,
            'isDuplicate' => $isDuplicate,
            'qrSvg' => QrCodeSvg::make($voucher->voucher_no, 72),
            'wordsEn' => amountInWords((float) $voucher->total_debit, 'en'),
            'wordsHi' => amountInWords((float) $voucher->total_debit, 'hi'),
        ];

        if ($format === 'pdf') {
            return $printService->renderPdf('billing.voucher-print', $data, 'a5')
                ->stream('voucher-' . $voucher->voucher_no . '.pdf');
        }

        return view('billing.voucher-print', $data + ['isPdf' => false, 'fontCss' => '']);
    }

    public function chequePrint(Request $request, ChequeLayout $layout): View
    {
        $user = auth()->user();
        abort_unless(
            $user && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('sales.print') || $user->can('accounts.view')),
            403
        );
        abort_unless((int) $layout->company_id === (int) \App\Support\TenantContext::companyId(), 403);

        $payee = (string) $request->query('payee', 'Sample Supplier / किसान');
        $amount = (float) $request->query('amount', 12500);
        $date = (string) $request->query('date', now()->format('d-m-Y'));

        return view('billing.cheque-print', [
            'layout' => $layout,
            'payee' => $payee,
            'amount' => $amount,
            'date' => $date,
            'wordsEn' => amountInWords($amount, 'en'),
        ]);
    }
}
