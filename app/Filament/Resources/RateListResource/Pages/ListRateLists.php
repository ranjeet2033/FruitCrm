<?php

namespace App\Filament\Resources\RateListResource\Pages;

use App\Filament\Resources\RateListResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRateLists extends ListRecords
{
    protected static string $resource = RateListResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
