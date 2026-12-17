<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Party;
use App\Services\AccountService;
use Illuminate\Database\Seeder;

class ChartOfAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accountService = app(AccountService::class);

        Company::query()->each(function (Company $company) use ($accountService): void {
            $accountService->seedDefaultChartOfAccounts($company->id);

            Party::withoutGlobalScope('company')
                ->where('company_id', $company->id)
                ->each(function (Party $party) use ($accountService): void {
                    $accountService->createLedgersForParty($party);
                });
        });
    }
}
