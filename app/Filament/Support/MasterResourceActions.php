<?php

namespace App\Filament\Support;

use App\Services\MasterDataService;
use App\Support\TenantContext;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Filters\TernaryFilter;
use Illuminate\Database\Eloquent\Model;

class MasterResourceActions
{
    public static function companyId(): ?int
    {
        return TenantContext::companyId() ?? auth()->user()?->company_id;
    }

    public static function toggleActiveAction(): Action
    {
        return Action::make('toggleActive')
            ->label(fn (Model $record): string => $record->getAttribute('is_active') ? __('m03.deactivate') : __('m03.activate'))
            ->icon(fn (Model $record): string => $record->getAttribute('is_active') ? 'heroicon-o-no-symbol' : 'heroicon-o-check-circle')
            ->color(fn (Model $record): string => $record->getAttribute('is_active') ? 'danger' : 'success')
            ->requiresConfirmation()
            ->action(function (Model $record): void {
                app(MasterDataService::class)->toggleActive($record);
                Notification::make()
                    ->title(__('m03.status_updated'))
                    ->success()
                    ->send();
            });
    }

    public static function activeFilter(): TernaryFilter
    {
        return TernaryFilter::make('is_active')
            ->label(__('app.active'))
            ->default(true);
    }
}
