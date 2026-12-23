<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollRun;
use App\Services\PrintService;
use App\Support\TenantContext;
use Illuminate\Http\Response;

class PayslipPdfController extends Controller
{
    public function show(PayrollRun $payroll): Response
    {
        $user = auth()->user();
        abort_unless(
            $user && (
                $user->hasAnyRole(['Super Admin', 'Owner'])
                || $user->can('payroll_runs.print')
                || $user->can('payroll_runs.view')
                || $user->can('staff.view')
            ),
            403
        );
        abort_unless((int) $payroll->company_id === (int) TenantContext::companyId(), 403);

        $payroll->load(['employee', 'company']);

        return app(PrintService::class)
            ->renderPdf('payroll.payslip', ['run' => $payroll], 'a5')
            ->stream('payslip-' . ($payroll->employee?->emp_code ?? $payroll->id) . '.pdf');
    }
}
