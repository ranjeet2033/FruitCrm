<?php

namespace App\Filament\Resources\PartyResource\Pages;

use App\Filament\Resources\PartyResource;
use App\Services\PartyService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateParty extends CreateRecord
{
    protected static string $resource = PartyResource::class;

    protected static bool $canCreateAnother = true;

    protected function getCreateAnotherFormAction(): Action
    {
        return parent::getCreateAnotherFormAction()
            ->label(__('m03.save_and_new'));
    }

    protected function handleRecordCreation(array $data): Model
    {
        return app(PartyService::class)->createParty($data);
    }
}
