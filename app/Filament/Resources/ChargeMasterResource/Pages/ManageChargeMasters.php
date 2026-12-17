<?php

namespace App\Filament\Resources\ChargeMasterResource\Pages;

use App\Filament\Resources\ChargeMasterResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageChargeMasters extends ManageRecords
{
    protected static string $resource = ChargeMasterResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
