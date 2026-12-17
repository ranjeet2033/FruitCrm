<?php

namespace App\Filament\Resources\PartyResource\Pages;

use App\Exports\PartiesExport;
use App\Filament\Pages\MasterImportPage;
use App\Filament\Resources\PartyResource;
use App\Filament\Support\MasterResourceActions;
use App\Models\Party;
use App\Services\PartyService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;

class ListParties extends ListRecords
{
    protected static string $resource = PartyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('importExcel')
                ->label(__('m03.import_excel'))
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->url(fn (): string => MasterImportPage::getUrl(['type' => 'parties'])),
            Action::make('exportExcel')
                ->label(__('m03.export_excel'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => Excel::download(
                    new PartiesExport(MasterResourceActions::companyId()),
                    'mandi_parties_' . now()->format('Ymd_His') . '.xlsx'
                )),
            Action::make('mergeParties')
                ->label(__('m03.merge_duplicate_party'))
                ->icon('heroicon-o-arrows-right-left')
                ->color('warning')
                ->schema([
                    Select::make('source_party_id')
                        ->label(__('m03.merge_source_party'))
                        ->options(fn () => Party::query()->where('is_active', true)->pluck('name', 'id')->all())
                        ->searchable()
                        ->required(),
                    Select::make('target_party_id')
                        ->label(__('m03.merge_target_party'))
                        ->options(fn () => Party::query()->where('is_active', true)->pluck('name', 'id')->all())
                        ->searchable()
                        ->required(),
                ])
                ->requiresConfirmation()
                ->action(function (array $data): void {
                    $source = Party::query()->findOrFail($data['source_party_id']);
                    $target = Party::query()->findOrFail($data['target_party_id']);
                    $result = app(PartyService::class)->mergeParties($source, $target);
                    Notification::make()->title($result['message'])->success()->send();
                }),
        ];
    }
}
