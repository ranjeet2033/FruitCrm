<?php

namespace App\Services;

use App\Models\Account;
use App\Models\BackupLog;
use App\Models\Party;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class BackupAndImportService extends BaseService
{
    /**
     * Create a portable ZIP backup (all application tables as JSON + metadata) and log it.
     */
    public function createBackup(?int $companyId = null, string $disk = 'local'): BackupLog
    {
        $cid = $companyId ?? TenantContext::companyId();
        $filename = 'mandi_backup_' . now()->format('Ymd_His') . '.zip';
        $relativePath = 'backups/' . $filename;
        $fullPath = Storage::disk($disk)->path($relativePath);

        if (! is_dir(dirname($fullPath))) {
            mkdir(dirname($fullPath), 0775, true);
        }

        try {
            $zip = new ZipArchive;
            if ($zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Unable to create backup ZIP archive.');
            }

            $tables = $this->getAllTableNames();
            $snapshot = [];
            foreach ($tables as $table) {
                if ($table === 'migrations') {
                    continue;
                }
                $snapshot[$table] = DB::table($table)->get()->map(fn ($r) => (array) $r)->all();
            }

            $zip->addFromString('database.json', json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $zip->addFromString('meta.json', json_encode([
                'created_at' => now()->toIso8601String(),
                'company_id' => $cid,
                'driver' => DB::getDriverName(),
            ], JSON_PRETTY_PRINT));
            $zip->close();

            return BackupLog::create([
                'company_id' => $cid,
                'filename' => $relativePath,
                'disk' => $disk,
                'size_bytes' => file_exists($fullPath) ? filesize($fullPath) : 0,
                'status' => 'success',
                'created_by' => auth()->id(),
            ]);
        } catch (\Throwable $e) {
            return BackupLog::create([
                'company_id' => $cid,
                'filename' => $relativePath,
                'disk' => $disk,
                'size_bytes' => 0,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'created_by' => auth()->id(),
            ]);
        }
    }

    /**
     * Restore a backup ZIP into the active database connection.
     */
    public function restoreFromZip(string $fullZipPath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($fullZipPath) !== true) {
            throw new \RuntimeException("Cannot open backup ZIP: {$fullZipPath}");
        }

        $json = $zip->getFromName('database.json');
        $zip->close();

        if (! is_string($json)) {
            throw new \RuntimeException('Invalid backup ZIP: missing database.json');
        }

        $snapshot = json_decode($json, true);
        if (! is_array($snapshot)) {
            throw new \RuntimeException('Corrupt database.json in backup ZIP');
        }

        $restoredTables = 0;
        Schema::disableForeignKeyConstraints();

        try {
            foreach ($snapshot as $table => $rows) {
                if (! Schema::hasTable($table)) {
                    continue;
                }
                DB::table($table)->truncate();
                foreach (array_chunk($rows, 200) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
                $restoredTables++;
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        return ['restored_tables' => $restoredTables];
    }

    /**
     * Universal Data Import with dry-run validation mode.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array{dry_run: bool, valid_count: int, error_count: int, errors: list<array{row: int, message: string}>}
     */
    public function importOpeningBalances(array $rows, bool $dryRun = true, ?int $companyId = null): array
    {
        $cid = $companyId ?? TenantContext::companyId();
        $errors = [];
        $valid = [];

        foreach ($rows as $idx => $row) {
            $rowNum = $idx + 1;
            $code = trim((string) ($row['party_code'] ?? ''));
            $amount = (float) ($row['opening_balance'] ?? 0);
            $drCr = strtolower(trim((string) ($row['dr_cr'] ?? 'dr')));

            if ($code === '' || ! in_array($drCr, ['dr', 'cr'], true) || $amount < 0) {
                $errors[] = ['row' => $rowNum, 'message' => 'Invalid party_code, opening_balance, or dr_cr'];

                continue;
            }

            $party = Party::withoutGlobalScope('company')->where('company_id', $cid)->where('code', $code)->first();
            if (! $party) {
                $errors[] = ['row' => $rowNum, 'message' => "Party code '{$code}' not found"];

                continue;
            }

            $valid[] = ['party' => $party, 'amount' => number_format($amount, 2, '.', ''), 'dr_cr' => $drCr];
        }

        if (! $dryRun) {
            $this->transaction(function () use ($valid, $cid) {
                foreach ($valid as $item) {
                    $item['party']->update([
                        'opening_balance' => $item['amount'],
                        'dr_cr' => $item['dr_cr'],
                    ]);
                    Account::withoutGlobalScope('company')
                        ->where('company_id', $cid)
                        ->where('party_id', $item['party']->id)
                        ->update([
                            'opening_balance' => $item['amount'],
                            'dr_cr' => $item['dr_cr'],
                        ]);
                }
            });
        }

        return [
            'dry_run' => $dryRun,
            'valid_count' => count($valid),
            'error_count' => count($errors),
            'errors' => $errors,
        ];
    }

    /**
     * @return list<string>
     */
    protected function getAllTableNames(): array
    {
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            return collect(DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"))
                ->pluck('name')
                ->all();
        }

        return collect(DB::select('SHOW TABLES'))
            ->map(fn ($r) => (string) array_values((array) $r)[0])
            ->all();
    }
}
