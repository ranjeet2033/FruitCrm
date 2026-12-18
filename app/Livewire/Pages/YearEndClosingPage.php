<?php

namespace App\Livewire\Pages;

use App\Models\FinancialYear;
use App\Services\YearEndClosingService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
#[Layout('layouts.app')]
class YearEndClosingPage extends Component
{
    protected string $view = 'livewire.pages.year-end-closing';

            public ?int $closingYearId = null;

    public string $newFyName = '';

    public string $newStartDate = '';

    public string $newEndDate = '';

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('m12.year_end_closing');
    }

    public function getTitle(): string
    {
        return __('m12.year_end_closing');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('period.lock'));
    }

    public function mount(): void
    {
        $current = TenantContext::financialYear();
        $this->closingYearId = $current?->id;

        if ($current) {
            $nextStart = $current->end_date->copy()->addDay();
            $nextEnd = $nextStart->copy()->addYear()->subDay();
            $this->newStartDate = $nextStart->format('Y-m-d');
            $this->newEndDate = $nextEnd->format('Y-m-d');
            $this->newFyName = $nextStart->format('Y') . '-' . $nextEnd->format('y');
        }
    }

    public function getOpenYearsProperty()
    {
        return FinancialYear::query()->where('is_locked', false)->orderBy('start_date')->get();
    }

    public function closeYear(YearEndClosingService $service): void
    {
        try {
            $year = FinancialYear::query()->findOrFail($this->closingYearId);
            $result = $service->closeAndCarryForward($year, $this->newFyName, $this->newStartDate, $this->newEndDate);

            $this->dispatch('mandi-toast', type: 'success', message: __('m12.year_end_done', [
                    'old' => $result['closed_year']->name,
                    'new' => $result['new_year']->name,
                    'count' => $result['carried_accounts'],
                ]));
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.year-end-closing');
    }
}
