<?php

use App\Models\Company;
use App\Services\MessagingService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('mandi:daily-owner-summary', function (MessagingService $messaging) {
    Company::where('is_active', true)->each(function (Company $company) use ($messaging) {
        $messaging->sendDailyOwnerSummary($company->id);
    });
})->purpose('Send daily sale summary to each company owner');

Schedule::command('mandi:daily-owner-summary')->dailyAt('21:00');
