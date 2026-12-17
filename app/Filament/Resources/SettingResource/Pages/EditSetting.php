<?php

namespace App\Filament\Resources\SettingResource\Pages;

use App\Filament\Resources\SettingResource;
use App\Services\SettingService;
use Filament\Resources\Pages\EditRecord;

class EditSetting extends EditRecord
{
    protected static string $resource = SettingResource::class;

    protected function afterSave(): void
    {
        app(SettingService::class)->forgetCache($this->record->company_id, $this->record->branch_id, $this->record->key);
    }
}
