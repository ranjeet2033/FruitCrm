<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollRun;
use App\Services\PrintService;
use Illuminate\Http\Response;

class PayslipPdfController extends Controller
{
    public function show(PayrollRun $payroll): Response
    {
        $payroll->load(['employee', 'company']);

        return app(PrintService::class)
            ->renderPdf('payroll.payslip', ['run' => $payroll], 'a5')
            ->stream('payslip-' . ($payroll->employee?->emp_code ?? $payroll->id) . '.pdf');
    }
}
