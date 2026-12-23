<?php

namespace App\Livewire\Pages;

use App\Models\ComplianceLicence;
use App\Models\EinvoiceEwayLog;
use App\Models\MandiReturnTemplate;
use App\Models\Party;
use App\Models\TdsDeduction;
use App\Models\TdsSection;
use App\Services\TaxExportService;
use App\Services\TaxService;
use App\Support\TenantContext;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class GstAndMandiCompliancePage extends Component
{
    use WithPagination;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-check';

    protected string $view = 'livewire.pages.gst-and-mandi-compliance';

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

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('gst_compliance.view') || $user->can('accounts.view'));
    }

    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && (
                $user->hasAnyRole(['Super Admin', 'Owner'])
                || $user->can('gst_compliance.create')
                || $user->can('gst_compliance.edit')
                || $user->can('gst_compliance.manage')
                || $user->can('accounts.create')
                || $user->can('accounts.manage')
            ),
            403
        );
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
        $this->authorizeWrite();

        $this->validate([
            'tdsCode' => ['required', 'string', 'max:30'],
            'tdsName' => ['required', 'string', 'max:150'],
            'tdsRate' => ['required', 'numeric', 'min:0', 'max:100'],
            'tdsThreshold' => ['required', 'numeric', 'min:0'],
        ]);

        try {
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
            $this->resetErrorBag('tds');
            $this->dispatch('mandi-toast', type: 'success', message: __('m19_m20.tds_saved'));
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('tds', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('tds', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function saveTdsDeduction(TaxService $taxService): void
    {
        $this->authorizeWrite();

        $this->validate([
            'tdsSectionId' => ['required', 'integer', 'exists:tds_sections,id'],
            'tdsPartyId' => ['required', 'integer', 'exists:parties,id'],
            'tdsGrossAmount' => ['required', 'numeric', 'min:0.01'],
        ]);

        try {
            $taxService->deductTds(
                (int) $this->tdsSectionId,
                (int) $this->tdsPartyId,
                now()->toDateString(),
                $this->tdsGrossAmount
            );

            $this->tdsGrossAmount = '0.00';
            $this->resetErrorBag('tds');
            $this->dispatch('mandi-toast', type: 'success', message: __('m19_m20.tds_saved'));
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('tds', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('tds', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function saveLicence(): void
    {
        $this->authorizeWrite();

        $this->validate([
            'licenceType' => ['required', 'string'],
            'licenceNo' => ['required', 'string', 'max:100'],
            'licenceExpiry' => ['nullable', 'date'],
            'licenceReminderDays' => ['required', 'integer', 'min:0', 'max:365'],
        ]);

        try {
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
            $this->resetErrorBag('licence');
            $this->dispatch('mandi-toast', type: 'success', message: __('m19_m20.licence_saved'));
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('licence', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('licence', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function retryLog(int $logId, TaxService $taxService): void
    {
        $this->authorizeWrite();

        try {
            $log = EinvoiceEwayLog::withoutGlobalScope('company')
                ->where('company_id', TenantContext::companyId())
                ->findOrFail($logId);
            $taxService->retryEinvoiceEwayLog($log);
            $this->dispatch('mandi-toast', type: 'success', message: __('m19_m20.retried_ok'));
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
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
            'liveGspConfigured' => $taxService->isLiveGspConfigured($cid),
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.gst-and-mandi-compliance', $this->getViewData());
    }
}
