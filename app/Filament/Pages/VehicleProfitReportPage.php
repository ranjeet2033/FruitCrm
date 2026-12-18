<?php

namespace App\Filament\Pages;

use App\Services\PattiService;
use Filament\Pages\Page;

class VehicleProfitReportPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static ?int $navigationSort = 12;

    protected string $view = 'filament.pages.vehicle-profit-report';

    public string $fromDate = '';

    public string $toDate = '';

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

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('Owner') ?? false;
    }

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    protected function getViewData(): array
    {
        return [
            'rows' => app(PattiService::class)->vehicleProfitReport($this->fromDate, $this->toDate),
        ];
    }
}
