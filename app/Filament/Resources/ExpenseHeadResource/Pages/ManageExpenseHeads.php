<?php

namespace App\Filament\Resources\ExpenseHeadResource\Pages;

use App\Filament\Resources\ExpenseHeadResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageExpenseHeads extends ManageRecords
{
    protected static string $resource = ExpenseHeadResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
