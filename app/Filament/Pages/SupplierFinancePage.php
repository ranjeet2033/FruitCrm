<?php

namespace App\Filament\Pages;

use App\Enums\PartyType;
use App\Enums\PattiStatus;
use App\Enums\PaymentMode;
use App\Models\Party;
use App\Models\Patti;
use App\Models\SupplierAdvance;
use App\Models\SupplierLoan;
use App\Services\SupplierFinanceService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierFinancePage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-currency-rupee';

    protected static ?int $navigationSort = 15;

    protected string $view = 'filament.pages.supplier-finance';

    public string $activeTab = 'payments';

    public ?int $supplierId = null;

    public string $payMode = 'bank';

    public string $payAmount = '0.00';

    public string $payRef = '';

    // Advance
    public string $advAmount = '0.00';

    public string $advMode = 'cash';

    public string $advRemarks = '';

    // Loan
    public string $loanPrincipal = '0.00';

    public string $loanRate = '12.00';

    public string $loanType = 'simple';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('m13_m14.supplier_finance');
    }

    public function getTitle(): string
    {
        return __('m13_m14.supplier_finance');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('accounts.view')
            || auth()->user()?->can('patti.manage')
            || auth()->user()?->hasRole('Owner')
            ?? false;
    }

    public function payBulk(): void
    {
        if (! $this->supplierId || (float) $this->payAmount <= 0) {
            return;
        }
        app(SupplierFinanceService::class)->paySupplierBulk($this->supplierId, [], $this->payMode, $this->payAmount, null, $this->payRef);
        $this->payAmount = '0.00';
        $this->payRef = '';
        Notification::make()->title('Supplier bulk payment recorded.')->success()->send();
    }

    public function downloadNeft(): StreamedResponse
    {
        $csv = app(SupplierFinanceService::class)->exportNeftCsv();

        return response()->streamDownload(function () use ($csv): void {
            echo $csv;
        }, 'supplier-neft-' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function giveAdvance(): void
    {
        if (! $this->supplierId || (float) $this->advAmount <= 0) {
            return;
        }
        app(SupplierFinanceService::class)->giveAdvance([
            'supplier_id' => $this->supplierId,
            'amount' => $this->advAmount,
            'mode' => $this->advMode,
            'remarks' => $this->advRemarks,
        ]);
        $this->advAmount = '0.00';
        $this->advRemarks = '';
        Notification::make()->title('Supplier advance recorded.')->success()->send();
    }

    public function createLoan(): void
    {
        if (! $this->supplierId || (float) $this->loanPrincipal <= 0) {
            return;
        }
        app(SupplierFinanceService::class)->createLoan([
            'supplier_id' => $this->supplierId,
            'principal_amount' => $this->loanPrincipal,
            'interest_rate_percent' => $this->loanRate,
            'interest_type' => $this->loanType,
        ]);
        $this->loanPrincipal = '0.00';
        Notification::make()->title('Supplier loan created.')->success()->send();
    }

    protected function getViewData(): array
    {
        return [
            'suppliers' => Party::query()->whereIn('type', [PartyType::SUPPLIER->value, PartyType::BOTH->value])->orderBy('name')->get(),
            'unpaidPattis' => Patti::query()->with('supplier')->where('status', PattiStatus::FINAL)->whereColumn('net_payable', '>', 'paid_amount')->get(),
            'advances' => SupplierAdvance::query()->with('supplier')->orderByDesc('date')->limit(50)->get(),
            'loans' => SupplierLoan::query()->with('supplier')->orderByDesc('id')->limit(50)->get(),
            'paymentModes' => PaymentMode::cases(),
        ];
    }
}
