<?php

namespace App\Filament\Pages;

use App\Models\FinancialYear;
use App\Services\YearEndClosingService;
use App\Support\TenantContext;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use UnitEnum;

class YearEndClosingPage extends Page
{
    protected string $view = 'filament.pages.year-end-closing';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-arrow-path-rounded-square';

    protected static ?int $navigationSort = 9;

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

            Notification::make()
                ->title(__('m12.year_end_done', [
                    'old' => $result['closed_year']->name,
                    'new' => $result['new_year']->name,
                    'count' => $result['carried_accounts'],
                ]))
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }
}
