<?php

namespace App\Livewire\Pages;

use App\Services\PattiService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class VehicleProfitReportPage extends Component
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';

        protected string $view = 'livewire.pages.vehicle-profit-report';

    public string $fromDate = '';

    public string $toDate = '';

    public string $search = '';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.trading');
    }

    public static function getNavigationLabel(): string
    {
        return __('m07_m08.vehicle_profit_report');
    }

    public function getTitle(): string
    {
        return __('m07_m08.vehicle_profit_report');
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
            || $user->can('patti.view')
            || $user->can('reports.view')
        );
    }

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $rows = $this->filteredRows();

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Challan No', 'Date', 'Vehicle', 'Actual Sale', 'Supplier Amount', 'Margin', 'Freight']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['challan_no'],
                    dmy($r['date']),
                    $r['vehicle'],
                    $r['actual_sale'],
                    $r['supplier_amount'],
                    $r['margin'],
                    $r['freight'],
                ]);
            }
            fclose($out);
        }, 'vehicle-profit-' . $this->fromDate . '-to-' . $this->toDate . '.csv');
    }

    protected function filteredRows(): \Illuminate\Support\Collection
    {
        $rows = app(PattiService::class)->vehicleProfitReport($this->fromDate, $this->toDate);
        $needle = mb_strtolower(trim($this->search));

        if ($needle === '') {
            return $rows;
        }

        return $rows->filter(function (array $r) use ($needle): bool {
            return str_contains(mb_strtolower((string) $r['challan_no']), $needle)
                || str_contains(mb_strtolower((string) $r['vehicle']), $needle);
        })->values();
    }

    protected function getViewData(): array
    {
        $rows = $this->filteredRows();
        $actualTotal = '0.00';
        $supplierTotal = '0.00';
        $marginTotal = '0.00';
        $freightTotal = '0.00';

        foreach ($rows as $r) {
            $actualTotal = bcadd($actualTotal, (string) $r['actual_sale'], 2);
            $supplierTotal = bcadd($supplierTotal, (string) $r['supplier_amount'], 2);
            $marginTotal = bcadd($marginTotal, (string) $r['margin'], 2);
            $freightTotal = bcadd($freightTotal, (string) $r['freight'], 2);
        }

        return [
            'rows' => $rows,
            'summary' => [
                'count' => $rows->count(),
                'actual_sale' => $actualTotal,
                'supplier_amount' => $supplierTotal,
                'margin' => $marginTotal,
                'freight' => $freightTotal,
            ],
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.vehicle-profit-report', $this->getViewData());
    }
}
