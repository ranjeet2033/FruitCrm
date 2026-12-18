<?php

use App\Enums\DocumentType;
use Dotenv\Dotenv;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

test('two users generating numbers simultaneously on mysql never get duplicates', function () {
    $envPath = base_path('.env');
    if (! file_exists($envPath)) {
        $this->markTestSkipped('.env file not present.');
    }

    $dotEnv = Dotenv::parse((string) file_get_contents($envPath));
    if (($dotEnv['DB_CONNECTION'] ?? '') !== 'mysql' || empty($dotEnv['DB_DATABASE'])) {
        $this->markTestSkipped('MySQL connection not configured in .env.');
    }

    Config::set('database.connections.mysql.host', $dotEnv['DB_HOST'] ?? '127.0.0.1');
    Config::set('database.connections.mysql.port', $dotEnv['DB_PORT'] ?? '3306');
    Config::set('database.connections.mysql.database', $dotEnv['DB_DATABASE']);
    Config::set('database.connections.mysql.username', $dotEnv['DB_USERNAME'] ?? 'root');
    Config::set('database.connections.mysql.password', $dotEnv['DB_PASSWORD'] ?? '');
    DB::purge('mysql');

    if (! Schema::connection('mysql')->hasTable('number_series')) {
        $this->markTestSkipped('number_series table not migrated on MySQL.');
    }

    $companyId = DB::connection('mysql')->table('companies')->insertGetId([
        'name' => 'Concurrency Test Co',
        'code' => 'CNCTST' . random_int(100, 999),
        'currency' => 'INR',
        'default_commission_rate' => 6.00,
        'default_mandi_fee_rate' => 1.50,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('mysql')->table('number_series')->insert([
        'company_id' => $companyId,
        'branch_id' => null,
        'doc_type' => DocumentType::SALE->value,
        'prefix' => 'SL-',
        'next_no' => 1,
        'padding' => 4,
        'reset_yearly' => false,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    try {
        $workerScript = base64_encode(sprintf(<<<'PHP'
            require %s;
            $app = require %s;
            $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
            $kernel->bootstrap();
            $out = [];
            for ($i = 0; $i < 10; $i++) {
                $out[] = App\Support\NumberSeries::next('sale', %d);
            }
            echo json_encode($out);
        PHP, var_export(base_path('vendor/autoload.php'), true), var_export(base_path('bootstrap/app.php'), true), $companyId));

        $code = "eval(base64_decode('{$workerScript}'));";
        $workerEnv = [
            'APP_ENV' => 'local',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $dotEnv['DB_HOST'] ?? '127.0.0.1',
            'DB_PORT' => $dotEnv['DB_PORT'] ?? '3306',
            'DB_DATABASE' => $dotEnv['DB_DATABASE'],
            'DB_USERNAME' => $dotEnv['DB_USERNAME'] ?? 'root',
            'DB_PASSWORD' => $dotEnv['DB_PASSWORD'] ?? '',
        ];

        $phpArgs = extension_loaded('intl') ? ['php', '-r', $code] : ['php', '-d', 'extension=intl', '-r', $code];
        $p1 = new Process($phpArgs, base_path(), $workerEnv);
        $p2 = new Process($phpArgs, base_path(), $workerEnv);

        $p1->start();
        $p2->start();

        $p1->wait();
        $p2->wait();

        expect($p1->isSuccessful())->toBeTrue($p1->getErrorOutput())
            ->and($p2->isSuccessful())->toBeTrue($p2->getErrorOutput());

        $list1 = json_decode(trim($p1->getOutput()), true);
        $list2 = json_decode(trim($p2->getOutput()), true);

        expect($list1)->toBeArray()->toHaveCount(10)
            ->and($list2)->toBeArray()->toHaveCount(10);

        $all = array_merge($list1, $list2);
        $unique = array_values(array_unique($all));

        expect($all)->toHaveCount(20)
            ->and($unique)->toHaveCount(20);

        sort($unique);
        expect($unique[0])->toBe('SL-0001')
            ->and($unique[19])->toBe('SL-0020');

        $nextNo = DB::connection('mysql')
            ->table('number_series')
            ->where('company_id', $companyId)
            ->where('doc_type', DocumentType::SALE->value)
            ->value('next_no');

        expect((int) $nextNo)->toBe(21);
    } finally {
        DB::connection('mysql')->table('number_series')->where('company_id', $companyId)->delete();
        DB::connection('mysql')->table('companies')->where('id', $companyId)->delete();
    }
});
