<?php

namespace App\Filament\Resources\PartyResource\Pages;

use App\Filament\Resources\PartyResource;
use App\Services\PartyService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditParty extends EditRecord
{
    protected static string $resource = PartyResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(PartyService::class)->updateParty($record, $data);
    }
}
