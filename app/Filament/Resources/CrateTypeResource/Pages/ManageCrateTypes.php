<?php

namespace App\Filament\Resources\CrateTypeResource\Pages;

use App\Filament\Resources\CrateTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCrateTypes extends ManageRecords
{
    protected static string $resource = CrateTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
