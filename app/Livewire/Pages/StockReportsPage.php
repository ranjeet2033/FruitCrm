<?php

namespace App\Livewire\Pages;

use App\Services\StockReportService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class StockReportsPage extends Component
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

        protected string $view = 'livewire.pages.stock-reports';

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

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && (
            $user->hasAnyRole(['Super Admin', 'Owner'])
            || $user->can('stock.view')
            || $user->can('reports.view')
            || $user->can('stock.manage')
        );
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

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.stock-reports', $this->getViewData());
    }
}
