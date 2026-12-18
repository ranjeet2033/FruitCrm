<?php

namespace App\Filament\Pages;

use App\Models\ComplianceLicence;
use App\Models\EinvoiceEwayLog;
use App\Models\MandiReturnTemplate;
use App\Models\Party;
use App\Models\TdsDeduction;
use App\Models\TdsSection;
use App\Services\TaxExportService;
use App\Services\TaxService;
use App\Support\TenantContext;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class GstAndMandiCompliancePage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-check';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.pages.gst-and-mandi-compliance';

    public string $activeTab = 'gst';

    public string $fromDate = '';

    public string $toDate = '';

    // TDS Section
    public string $tdsCode = '';

    public string $tdsName = '';

    public string $tdsRate = '1.00';

    public string $tdsThreshold = '30000.00';

    // TDS Deduction
    public ?int $tdsSectionId = null;

    public ?int $tdsPartyId = null;

    public string $tdsGrossAmount = '0.00';

    // Licence
    public string $licenceType = 'mandi_licence';

    public string $licenceNo = '';

    public string $licenceExpiry = '';

    public int $licenceReminderDays = 30;

    public static function getNavigationLabel(): string
    {
        return __('m19_m20.title');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('gst_compliance.view') || $user->can('accounts.view'));
    }

    public function getTitle(): string
    {
        return __('m19_m20.title');
    }

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
        $this->licenceExpiry = now()->addYear()->toDateString();
    }

    public function saveTdsSection(): void
    {
        TdsSection::create([
            'company_id' => TenantContext::companyId(),
            'branch_id' => TenantContext::branchId(),
            'code' => strtoupper(trim($this->tdsCode)),
            'name' => trim($this->tdsName),
            'rate_percent' => $this->tdsRate,
            'threshold_amount' => $this->tdsThreshold,
            'is_active' => true,
        ]);

        $this->tdsCode = '';
        $this->tdsName = '';
        Notification::make()->title(__('m19_m20.tds_saved'))->success()->send();
    }

    public function saveTdsDeduction(TaxService $taxService): void
    {
        $taxService->deductTds(
            (int) $this->tdsSectionId,
            (int) $this->tdsPartyId,
            now()->toDateString(),
            $this->tdsGrossAmount
        );

        $this->tdsGrossAmount = '0.00';
        Notification::make()->title(__('m19_m20.tds_saved'))->success()->send();
    }

    public function saveLicence(): void
    {
        ComplianceLicence::create([
            'company_id' => TenantContext::companyId(),
            'branch_id' => TenantContext::branchId(),
            'licence_type' => $this->licenceType,
            'licence_no' => trim($this->licenceNo),
            'expiry_date' => $this->licenceExpiry ?: null,
            'reminder_days' => $this->licenceReminderDays,
            'is_active' => true,
        ]);

        $this->licenceNo = '';
        Notification::make()->title(__('m19_m20.licence_saved'))->success()->send();
    }

    public function retryLog(int $logId, TaxService $taxService): void
    {
        $log = EinvoiceEwayLog::withoutGlobalScope('company')->findOrFail($logId);
        $taxService->retryEinvoiceEwayLog($log);
        Notification::make()->title(__('m19_m20.retried_ok'))->success()->send();
    }

    public function getViewData(): array
    {
        $cid = TenantContext::companyId();
        $exportService = app(TaxExportService::class);
        $taxService = app(TaxService::class);

        $template = MandiReturnTemplate::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->where('is_active', true)
            ->first();

        return [
            'gstr1' => $exportService->generateGstr1Data($this->fromDate, $this->toDate, $cid),
            'gstr3b' => $exportService->generateGstr3bData($this->fromDate, $this->toDate, $cid),
            'saleRegister' => $exportService->getSaleRegister($this->fromDate, $this->toDate, $cid),
            'purchaseRegister' => $exportService->getPurchaseItcRegister($this->fromDate, $this->toDate, $cid),
            'gspLogs' => EinvoiceEwayLog::withoutGlobalScope('company')->where('company_id', $cid)->latest('id')->limit(30)->get(),
            'tdsSections' => TdsSection::withoutGlobalScope('company')->where('company_id', $cid)->get(),
            'tdsDeductions' => TdsDeduction::withoutGlobalScope('company')->where('company_id', $cid)->with(['section', 'party'])->latest('id')->limit(30)->get(),
            'parties' => Party::withoutGlobalScope('company')->where('company_id', $cid)->orderBy('name')->get(),
            'mandiReturn' => $exportService->generateMandiReturnData($this->fromDate, $this->toDate, $template, $cid),
            'licences' => ComplianceLicence::withoutGlobalScope('company')->where('company_id', $cid)->orderBy('expiry_date')->get(),
            'expiringLicences' => $taxService->getExpiringLicences(30, $cid),
        ];
    }
}
