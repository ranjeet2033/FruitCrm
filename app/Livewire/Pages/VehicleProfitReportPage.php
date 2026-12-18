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

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.vehicle-profit-report', $this->getViewData());
    }
}
