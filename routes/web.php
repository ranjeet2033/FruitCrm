<?php

use App\Http\Controllers\Auth\ForcePasswordChangeController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ContextController;
use App\Http\Controllers\Billing\CustomerBillingPrintController;
use App\Http\Controllers\Crates\CrateStatementPdfController;
use App\Http\Controllers\Inward\ChallanPrintController;
use App\Http\Controllers\ModulePlaceholderController;
use App\Http\Controllers\Patti\PattiPrintController;
use App\Http\Controllers\Payroll\PayslipPdfController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\Pos\RetailPosPrintController;
use App\Http\Controllers\Reports\ReportExportController;
use App\Http\Controllers\Sales\SalePrintController;
use App\Http\Controllers\SetupWizardController;
use App\Http\Controllers\Tax\ComplianceExportController;
use App\Livewire\Collection\CollectionAgentMobilePage;
use App\Livewire\Collection\FastReceiptPage;
use App\Livewire\Inward\ChallanEntry;
use App\Livewire\Inward\ChallanRegister;
use App\Livewire\Masters\PartiesPage;
use App\Livewire\Pos\RetailPosPage;
use App\Livewire\Sales\QuickSaleEntry;
use App\Livewire\Sales\SaleRegister;
use App\Services\SetupWizardService;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    $dbOk = true;
    try {
        \Illuminate\Support\Facades\DB::select('SELECT 1');
    } catch (\Throwable $e) {
        $dbOk = false;
    }

    $freeBytes = @disk_free_space(base_path()) ?: 0;
    $lastBackup = class_exists(\App\Models\BackupLog::class)
        ? \App\Models\BackupLog::latest('id')->first()
        : null;

    return response()->json([
        'status' => $dbOk ? 'ok' : 'degraded',
        'version' => config('mandi.version', '1.0.0'),
        'db' => $dbOk ? 'connected' : 'error',
        'disk_free_mb' => round($freeBytes / 1048576, 2),
        'last_backup_status' => $lastBackup?->status ?? 'none',
        'timestamp' => now()->toIso8601String(),
    ], $dbOk ? 200 : 503);
})->name('health');

Route::get('/', function (SetupWizardService $setupWizardService) {
    if ($setupWizardService->needsSetup()) {
        return redirect()->route('setup.show');
    }

    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::get('/setup', [SetupWizardController::class, 'show'])->name('setup.show');
Route::post('/setup', [SetupWizardController::class, 'store'])->name('setup.store');

Route::get('/locale/{locale}', [ContextController::class, 'switchLocale'])
    ->whereIn('locale', ['en', 'hi'])
    ->name('context.locale');

Route::view('/pwa', 'pwa.index')->name('pwa.index');

Route::prefix('portal')->name('portal.')->group(function (): void {
    Route::get('/login', [PortalController::class, 'showLogin'])->name('login');
    Route::post('/otp/request', [PortalController::class, 'requestOtp'])->name('otp.request');
    Route::post('/otp/verify', [PortalController::class, 'verifyOtp'])->name('otp.verify');
    Route::post('/logout', [PortalController::class, 'logout'])->name('logout');
    Route::get('/supplier/{party}', [PortalController::class, 'supplierDashboard'])->name('supplier');
    Route::get('/customer/{party}', [PortalController::class, 'customerDashboard'])->name('customer');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->name('login.attempt');
});

Route::middleware(['auth', 'session.timeout', 'password.changed'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/password/force-change', [ForcePasswordChangeController::class, 'show'])
        ->name('password.force-change');
    Route::post('/password/force-change', [ForcePasswordChangeController::class, 'update'])
        ->name('password.force-change.update');

    Route::get('/dashboard', function () {
        abort_unless(auth()->user()?->can('dashboard.view'), 403);

        return view('dashboard');
    })->name('dashboard');

    Route::view('/help', 'help')->name('help');
    Route::view('/changelog', 'changelog')->name('changelog');

    Route::post('/context/branch', [ContextController::class, 'switchBranch'])->name('context.branch');
    Route::post('/context/financial-year', [ContextController::class, 'switchFinancialYear'])->name('context.financial-year');

    Route::get('/modules/{module}', [ModulePlaceholderController::class, 'show'])->name('modules.show');
    Route::get('/masters/parties', PartiesPage::class)->name('masters.parties');

    Route::prefix('inward')->name('inward.')->group(function (): void {
        Route::get('/challans', ChallanRegister::class)->name('challans.index');
        Route::get('/challans/create', ChallanEntry::class)->name('challans.create');
        Route::get('/challans/{challan}/edit', ChallanEntry::class)->name('challans.edit');
        Route::get('/challans/{challan}/print/{format?}', [ChallanPrintController::class, 'show'])->name('challans.print');
    });

    Route::prefix('sales')->name('sales.')->group(function (): void {
        Route::get('/', SaleRegister::class)->name('index');
        Route::get('/pos', QuickSaleEntry::class)->name('pos');
        Route::get('/{sale}/edit', QuickSaleEntry::class)->name('edit');
        Route::get('/{sale}/print/{format?}', [SalePrintController::class, 'show'])->name('print');
    });

    Route::get('/crates/statement/{party}/pdf', [CrateStatementPdfController::class, 'show'])
        ->name('crates.statement.pdf');

    Route::get('/patti/{patti}/print/{format?}', [PattiPrintController::class, 'show'])
        ->name('patti.print');

    Route::prefix('billing')->name('billing.')->group(function (): void {
        Route::get('/daily/{customer}/{date?}/{format?}', [CustomerBillingPrintController::class, 'dailyConsolidated'])->name('daily');
        Route::get('/statement/{customer}/{format?}', [CustomerBillingPrintController::class, 'customerStatement'])->name('statement');
        Route::get('/voucher/{voucher}/{format?}', [CustomerBillingPrintController::class, 'voucherPrint'])->name('voucher');
        Route::get('/cheque/{layout}', [CustomerBillingPrintController::class, 'chequePrint'])->name('cheque');
    });

    Route::prefix('collection')->name('collection.')->group(function (): void {
        Route::get('/receipt', FastReceiptPage::class)->name('receipt');
        Route::get('/agent', CollectionAgentMobilePage::class)->name('agent');
    });

    Route::get('/payroll/{payroll}/payslip/pdf', [PayslipPdfController::class, 'show'])
        ->name('payroll.payslip.pdf');

    Route::prefix('pos')->name('pos.')->group(function (): void {
        Route::get('/', RetailPosPage::class)->name('index');
        Route::get('/receipt/{sale}/{format?}', [RetailPosPrintController::class, 'receipt'])->name('receipt');
        Route::get('/rates/print', [RetailPosPrintController::class, 'rateBoard'])->name('rates.print');
    });

    Route::prefix('tax/export')->name('tax.export.')->group(function (): void {
        Route::get('/gstr1', [ComplianceExportController::class, 'gstr1Json'])->name('gstr1');
        Route::get('/gstr3b', [ComplianceExportController::class, 'gstr3bJson'])->name('gstr3b');
        Route::get('/enam-csv', [ComplianceExportController::class, 'enamCsv'])->name('enam-csv');
        Route::get('/tally-xml', [ComplianceExportController::class, 'tallyXml'])->name('tally-xml');
        Route::get('/ca-pack', [ComplianceExportController::class, 'caExcelPack'])->name('ca-pack');
    });

    Route::get('/reports/{key}/export/{format}', [ReportExportController::class, 'export'])
        ->whereIn('format', ['excel', 'csv', 'pdf', 'print'])
        ->name('reports.export');
});
