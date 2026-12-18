<?php

use App\Models\Company;
use App\Services\BackupAndImportService;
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

Artisan::command('mandi:backup-run', function (BackupAndImportService $backup) {
    $log = $backup->createBackup();
    $this->info("Backup {$log->status}: {$log->filename}");
})->purpose('Run full Mandi ERP database backup ZIP');

Artisan::command('mandi:backup-restore {zipPath}', function (string $zipPath, BackupAndImportService $backup) {
    $res = $backup->restoreFromZip($zipPath);
    $this->info("Restored {$res['restored_tables']} tables.");
})->purpose('Restore Mandi ERP database from backup ZIP');

Schedule::command('mandi:backup-run')->dailyAt('02:00');
