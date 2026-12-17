<?php

namespace App\Filament\Resources\MandiRouteResource\Pages;

use App\Filament\Resources\MandiRouteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMandiRoutes extends ManageRecords
{
    protected static string $resource = MandiRouteResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
