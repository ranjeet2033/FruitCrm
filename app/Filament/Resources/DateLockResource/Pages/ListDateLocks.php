<?php

namespace App\Filament\Resources\DateLockResource\Pages;

use App\Filament\Resources\DateLockResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDateLocks extends ListRecords
{
    protected static string $resource = DateLockResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
