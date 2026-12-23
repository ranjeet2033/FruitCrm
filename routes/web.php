<?php

use App\Http\Controllers\Auth\ForcePasswordChangeController;
use App\Http\Controllers\Auth\LoginController;
// use App\Http\Controllers\Auth\RegisterController;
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
    Route::post('/otp/request', [PortalController::class, 'requestOtp'])
        ->middleware('throttle:portal-otp')
        ->name('otp.request');
    Route::post('/otp/verify', [PortalController::class, 'verifyOtp'])
        ->middleware('throttle:portal-otp')
        ->name('otp.verify');
    Route::post('/logout', [PortalController::class, 'logout'])->name('logout');
    Route::get('/supplier/{party}', [PortalController::class, 'supplierDashboard'])->name('supplier');
    Route::get('/customer/{party}', [PortalController::class, 'customerDashboard'])->name('customer');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])
        ->middleware('throttle:login')
        ->name('login.attempt');
    // Public registration disabled for private/internal ERP use (manage users via /settings/users):
    // Route::get('/register', [RegisterController::class, 'show'])->name('register');
    // Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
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

    // Masters
    Route::prefix('masters')->name('masters.')->group(function (): void {
        Route::get('/parties', PartiesPage::class)->name('parties');
        Route::get('/items', \App\Livewire\Masters\ItemsPage::class)->name('items');
        Route::get('/vehicles', \App\Livewire\Masters\VehiclesPage::class)->name('vehicles');
        Route::get('/salesmen', \App\Livewire\Masters\SalesmenPage::class)->name('salesmen');
        Route::get('/charge-masters', \App\Livewire\Masters\ChargeMastersPage::class)->name('charge-masters');
        Route::get('/rate-lists', \App\Livewire\Masters\RateListsPage::class)->name('rate-lists');
        Route::get('/import', \App\Livewire\Pages\MasterImportPage::class)->name('import');
        Route::get('/{type}', \App\Livewire\Masters\SimpleMasterPage::class)
            ->whereIn('type', [
                'item-groups', 'units', 'areas', 'routes', 'agencies',
                'transporters', 'labours', 'banks', 'cash-accounts',
                'stores', 'crate-types', 'expense-heads', 'income-heads',
            ])
            ->name('simple');
    });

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

    // Patti & Adjustments
    Route::prefix('patti')->name('patti.')->group(function (): void {
        Route::get('/', \App\Livewire\Pages\PattiManagerPage::class)->name('manager');
        Route::get('/adjustments', \App\Livewire\Pages\AdjustmentRulesPage::class)->name('adjustments');
        Route::get('/vehicle-profit', \App\Livewire\Pages\VehicleProfitReportPage::class)->name('vehicle-profit');
    });

    // Stock & Lots
    Route::prefix('stock')->name('stock.')->group(function (): void {
        Route::get('/lots', \App\Livewire\Pages\LotManagementPage::class)->name('lots');
        Route::get('/transfers', \App\Livewire\Pages\StockTransferPage::class)->name('transfers');
        Route::get('/adjustments', \App\Livewire\Pages\StockAdjustmentPage::class)->name('adjustments');
        Route::get('/reports', \App\Livewire\Pages\StockReportsPage::class)->name('reports');
    });

    // Crates
    Route::prefix('crates')->name('crates.')->group(function (): void {
        Route::get('/', \App\Livewire\Pages\CrateManagementPage::class)->name('manager');
        Route::get('/reports', \App\Livewire\Pages\CrateReportsPage::class)->name('reports');
    });

    // Accounts & Finance
    Route::prefix('accounts')->name('accounts.')->group(function (): void {
        Route::get('/vouchers', \App\Livewire\Pages\VoucherEntryPage::class)->name('vouchers');
        Route::get('/ledger', \App\Livewire\Pages\AccountLedgerReportPage::class)->name('ledger');
        Route::get('/day-book', \App\Livewire\Pages\DayBookReportPage::class)->name('day-book');
        Route::get('/statements', \App\Livewire\Pages\FinancialStatementsPage::class)->name('statements');
        Route::get('/day-close', \App\Livewire\Pages\DayClosePage::class)->name('day-close');
        Route::get('/year-end', \App\Livewire\Pages\YearEndClosingPage::class)->name('year-end');
        Route::get('/cheques-bank', \App\Livewire\Pages\ChequeAndBankPage::class)->name('cheques-bank');
        Route::get('/supplier-finance', \App\Livewire\Pages\SupplierFinancePage::class)->name('supplier-finance');
        Route::get('/{type}', \App\Livewire\Masters\SimpleMasterPage::class)
            ->whereIn('type', ['accounts', 'account-groups'])
            ->name('simple');
    });

    // Collection (Ugrahi) Dashboard
    Route::get('/collection/dashboard', \App\Livewire\Pages\UgrahiDashboardPage::class)->name('collection.dashboard');

    // Billing, Expenses, Staff, Retail, Compliance, Reports, Messaging
    Route::get('/billing', \App\Livewire\Pages\CustomerBillingPage::class)->name('billing.manager');
    Route::get('/expenses', \App\Livewire\Pages\ExpenseManagerPage::class)->name('expenses.manager');
    Route::get('/staff', \App\Livewire\Pages\StaffAndLabourPage::class)->name('staff.manager');
    Route::get('/retail/manage', \App\Livewire\Pages\RetailManagementPage::class)->name('retail.manage');
    Route::get('/compliance', \App\Livewire\Pages\GstAndMandiCompliancePage::class)->name('compliance.manager');
    Route::get('/reports', \App\Livewire\Pages\ReportCentrePage::class)->name('reports.centre');
    Route::get('/messaging', \App\Livewire\Pages\MessagingCenterPage::class)->name('messaging.centre');

    // Administration & Settings
    Route::prefix('settings')->name('settings.')->group(function (): void {
        Route::get('/', \App\Livewire\Pages\SettingsCentrePage::class)->name('centre');
        Route::get('/company', \App\Livewire\Pages\CompanyProfilePage::class)->name('company');
        Route::get('/branches', \App\Livewire\Admin\BranchesPage::class)->name('branches');
        Route::get('/financial-years', \App\Livewire\Admin\FinancialYearsPage::class)->name('financial-years');
        Route::get('/date-locks', \App\Livewire\Admin\DateLocksPage::class)->name('date-locks');
        Route::get('/number-series', \App\Livewire\Admin\NumberSeriesPage::class)->name('number-series');
        Route::get('/users', \App\Livewire\Admin\UsersPage::class)->name('users');
        Route::get('/roles', \App\Livewire\Pages\RolePermissionMatrixPage::class)->name('roles');
        Route::get('/print-designer', \App\Livewire\Pages\PrintDesignerPage::class)->name('print-designer');
        Route::get('/audit-logs', \App\Livewire\Admin\AuditLogsPage::class)->name('audit-logs');
        Route::get('/login-histories', \App\Livewire\Admin\LoginHistoriesPage::class)->name('login-histories');
    });
});
