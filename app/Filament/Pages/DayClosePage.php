<?php

namespace App\Filament\Pages;

use App\Models\Account;
use App\Services\DayCloseService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use UnitEnum;

class DayClosePage extends Page
{
    protected string $view = 'filament.pages.day-close';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-lock-closed';

    protected static ?int $navigationSort = 8;

    public string $closeDate = '';

    public ?int $cashAccountId = null;

    /**
     * @var array<string, int|string>
     */
    public array $counts = [];

    public string $notes = '';

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('m12.day_close');
    }

    public function getTitle(): string
    {
        return __('m12.day_close');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('accounts.approve') || $user->can('period.lock'));
    }

    public function mount(): void
    {
        $this->closeDate = now()->format('Y-m-d');
        $this->cashAccountId = Account::query()->where('is_cash', true)->value('id');

        foreach (DayCloseService::standardDenominations() as $d) {
            $this->counts[(string) $d] = 0;
        }
    }

    public function getBookBalanceProperty(): string
    {
        if (! $this->cashAccountId) {
            return '0.00';
        }

        return app(DayCloseService::class)->getCashBookBalance($this->closeDate, $this->cashAccountId);
    }

    public function getPhysicalTotalProperty(): string
    {
        $total = '0.00';
        foreach ($this->counts as $denom => $qty) {
            $total = bcadd($total, bcmul((string) $denom, (string) max(0, (int) $qty), 2), 2);
        }

        return $total;
    }

    public function closeDay(DayCloseService $service): void
    {
        try {
            $record = $service->closeDay($this->closeDate, $this->counts, $this->notes ?: null, $this->cashAccountId);
            Notification::make()
                ->title(__('m12.day_closed_success', ['date' => dmy($record->close_date)]))
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }
}
