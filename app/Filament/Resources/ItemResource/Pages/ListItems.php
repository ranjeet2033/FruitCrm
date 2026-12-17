<?php

namespace App\Filament\Resources\ItemResource\Pages;

use App\Exports\ItemsExport;
use App\Filament\Pages\MasterImportPage;
use App\Filament\Resources\ItemResource;
use App\Filament\Support\MasterResourceActions;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;

class ListItems extends ListRecords
{
    protected static string $resource = ItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('importExcel')
                ->label(__('m03.import_excel'))
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->url(fn (): string => MasterImportPage::getUrl(['type' => 'items'])),
            Action::make('exportExcel')
                ->label(__('m03.export_excel'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => Excel::download(
                    new ItemsExport(MasterResourceActions::companyId()),
                    'mandi_items_' . now()->format('Ymd_His') . '.xlsx'
                )),
        ];
    }
}
