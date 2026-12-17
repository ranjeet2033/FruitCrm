<?php

namespace App\Filament\Resources\FinancialYearResource\Pages;

use App\Filament\Resources\FinancialYearResource;
use App\Models\Company;
use App\Services\FinancialYearService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateFinancialYear extends CreateRecord
{
    protected static string $resource = FinancialYearResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $company = Company::query()->findOrFail($data['company_id']);

        return app(FinancialYearService::class)->createYear($company, $data);
    }
}
