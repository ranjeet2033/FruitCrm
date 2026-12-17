<?php

namespace App\Filament\Resources\IncomeHeadResource\Pages;

use App\Filament\Resources\IncomeHeadResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageIncomeHeads extends ManageRecords
{
    protected static string $resource = IncomeHeadResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
