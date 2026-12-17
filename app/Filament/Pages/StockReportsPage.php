<?php

namespace App\Filament\Pages;

use App\Services\StockReportService;
use Filament\Pages\Page;

class StockReportsPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.stock-reports';

    public string $activeTab = 'lot_wise';

    public string $fromDate = '';

    public string $toDate = '';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.inventory');
    }

    public static function getNavigationLabel(): string
    {
        return __('m05.stock_reports');
    }

    public function getTitle(): string
    {
        return __('m05.stock_reports');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('stock.view')
            || auth()->user()?->can('reports.view')
            || auth()->user()?->can('stock.manage')
            ?? false;
    }

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    protected function getViewData(): array
    {
        $svc = app(StockReportService::class);

        return [
            'lotWise' => $this->activeTab === 'lot_wise' ? $svc->lotWiseStock() : collect(),
            'storeWise' => $this->activeTab === 'store_wise' ? $svc->storeWiseStock() : collect(),
            'itemWise' => $this->activeTab === 'item_wise' ? $svc->itemWiseStock() : collect(),
            'ledger' => $this->activeTab === 'ledger' ? $svc->stockLedger($this->fromDate, $this->toDate) : collect(),
            'ageing' => $this->activeTab === 'ageing' ? $svc->ageingReport() : [],
            'wastage' => $this->activeTab === 'wastage' ? $svc->wastageReport($this->fromDate, $this->toDate) : collect(),
            'transfers' => $this->activeTab === 'transfers' ? $svc->transferReport($this->fromDate, $this->toDate) : collect(),
        ];
    }
}
