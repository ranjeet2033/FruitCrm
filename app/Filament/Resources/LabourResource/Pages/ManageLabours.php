<?php

namespace App\Filament\Resources\LabourResource\Pages;

use App\Filament\Resources\LabourResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageLabours extends ManageRecords
{
    protected static string $resource = LabourResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
