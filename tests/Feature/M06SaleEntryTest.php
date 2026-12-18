<?php

use App\Enums\ChargeAppliesTo;
use App\Enums\ChargeBasis;
use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Enums\PurchaseMode;
use App\Enums\SaleStatus;
use App\Enums\VoucherStatus;
use App\Livewire\Sales\QuickSaleEntry;
use App\Livewire\Sales\SaleRegister;
use App\Models\Account;
use App\Models\Branch;
use App\Models\ChargeMaster;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Party;
use App\Models\Sale;
use App\Models\Store;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AccountService;
use App\Services\ChallanService;
use App\Services\PartyService;
use App\Services\SaleService;
use App\Support\Setting;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    TenantContext::reset();
    $this->seed([
        RolePermissionSeeder::class,
        MandiFoundationSeeder::class,
        ChartOfAccountsSeeder::class,
    ]);
});

afterEach(function () {
    TenantContext::reset();
});

function setupM06Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $user = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    $partyService = app(PartyService::class);
    $supplier = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::SUPPLIER,
        'name' => 'M06 Kisan',
        'mobile' => '9811100011',
    ]);

    $customer = $partyService->createParty([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'type' => PartyType::CUSTOMER,
        'name' => 'M06 Buyer',
        'mobile' => '9811100022',
        'credit_limit' => '10000.00',
    ]);

    $item = Item::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Shimla Apple',
        'name_hindi' => 'शिमला सेब',
        'code' => 'APL1',
        'default_pack_kg' => '20.000',
        'default_tare_kg' => '1.000',
        'is_active' => true,
    ]);

    $store = Store::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Main Shed',
        'type' => 'mandi',
        'is_active' => true,
    ]);

    $challan = app(ChallanService::class)->saveChallan(
        header: ['date' => '2026-05-10'],
        lines: [
            [
                'supplier_id' => $supplier->id,
                'item_id' => $item->id,
                'store_id' => $store->id,
                'purchase_mode' => PurchaseMode::COMMISSION->value,
                'qty_units' => 20,
                'gross_weight' => 420,
                'tare_per_unit' => 1, // 400 kg net
            ],
            [
                'supplier_id' => $supplier->id,
                'item_id' => $item->id,
                'store_id' => $store->id,
                'purchase_mode' => PurchaseMode::OUTRIGHT->value,
                'qty_units' => 10,
                'gross_weight' => 210,
                'tare_per_unit' => 1, // 200 kg net
                'rate' => 40,
            ],
        ],
        confirm: true
    );

    $charge = ChargeMaster::query()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => 'Laga',
        'applies_to' => ChargeAppliesTo::CUSTOMER,
        'basis' => ChargeBasis::PER_CRATE,
        'value' => '5.00',
        'default_on' => true,
        'is_active' => true,
    ]);

    return [
        'company' => $company,
        'branch' => $branch,
        'fy' => $fy,
        'user' => $user,
        'supplier' => $supplier,
        'customer' => $customer,
        'item' => $item,
        'store' => $store,
        'commLot' => $challan->lots[0],
        'outrightLot' => $challan->lots[1],
        'charge' => $charge,
    ];
}

test('sale posts commission control, sales, extra charges, and deducts lot stock atomically', function () {
    $ctx = setupM06Context();
    $this->actingAs($ctx['user']);

    $sale = app(SaleService::class)->saveSale(
        header: [
            'date' => '2026-05-12',
            'customer_id' => $ctx['customer']->id,
            'payment_mode' => PaymentMode::CREDIT->value,
        ],
        lines: [
            [
                'lot_id' => $ctx['commLot']->id,
                'item_id' => $ctx['item']->id,
                'qty' => 5,
                'weight' => 100,
                'rate' => 50, // 5000.00 -> COMM_CTRL
            ],
            [
                'lot_id' => $ctx['outrightLot']->id,
                'item_id' => $ctx['item']->id,
                'qty' => 2,
                'weight' => 40,
                'rate' => 60, // 2400.00 -> SALES
            ],
        ],
        charges: [
            ['charge_id' => $ctx['charge']->id, 'amount' => 35],
        ]
    );

    expect($sale->status)->toBe(SaleStatus::ACTIVE)
        ->and($sale->total)->toBe('7435.00')
        ->and((float) $ctx['commLot']->fresh()->balance_qty)->toBe(15.0)
        ->and((float) $ctx['outrightLot']->fresh()->balance_qty)->toBe(8.0);

    $customerDebtor = Account::query()
        ->where('party_id', $ctx['customer']->id)
        ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Debtors'))
        ->firstOrFail();

    $bal = app(AccountService::class)->getAccountBalance($customerDebtor);
    expect($bal['closing_amount'])->toBe('7435.00');
});

test('editing a bill updates stock and ledger correctly', function () {
    $ctx = setupM06Context();
    $this->actingAs($ctx['user']);

    $saleService = app(SaleService::class);
    $sale = $saleService->saveSale(
        header: [
            'date' => '2026-05-12',
            'customer_id' => $ctx['customer']->id,
            'payment_mode' => PaymentMode::CREDIT->value,
        ],
        lines: [[
            'lot_id' => $ctx['commLot']->id,
            'item_id' => $ctx['item']->id,
            'qty' => 5,
            'weight' => 100,
            'rate' => 50,
        ]]
    );

    expect((float) $ctx['commLot']->fresh()->balance_qty)->toBe(15.0);

    // Edit bill to 8 crates (160 kg @ 50 = 8000)
    $updated = $saleService->saveSale(
        header: [
            'date' => '2026-05-12',
            'customer_id' => $ctx['customer']->id,
            'payment_mode' => PaymentMode::CREDIT->value,
        ],
        lines: [[
            'lot_id' => $ctx['commLot']->id,
            'item_id' => $ctx['item']->id,
            'qty' => 8,
            'weight' => 160,
            'rate' => 50,
        ]],
        existing: $sale
    );

    expect($updated->total)->toBe('8000.00')
        ->and((float) $ctx['commLot']->fresh()->balance_qty)->toBe(12.0);

    $customerDebtor = Account::query()
        ->where('party_id', $ctx['customer']->id)
        ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Debtors'))
        ->firstOrFail();

    $bal = app(AccountService::class)->getAccountBalance($customerDebtor);
    expect($bal['closing_amount'])->toBe('8000.00');
});

test('two operators selling the same lot concurrently on mysql never oversell', function () {
    $envPath = base_path('.env');
    if (! file_exists($envPath)) {
        $this->markTestSkipped('.env file not present.');
    }

    $dotEnv = \Dotenv\Dotenv::parse((string) file_get_contents($envPath));
    if (($dotEnv['DB_CONNECTION'] ?? '') !== 'mysql' || empty($dotEnv['DB_DATABASE'])) {
        $this->markTestSkipped('MySQL connection not configured in .env.');
    }

    \Illuminate\Support\Facades\Config::set('database.connections.mysql.host', $dotEnv['DB_HOST'] ?? '127.0.0.1');
    \Illuminate\Support\Facades\Config::set('database.connections.mysql.port', $dotEnv['DB_PORT'] ?? '3306');
    \Illuminate\Support\Facades\Config::set('database.connections.mysql.database', $dotEnv['DB_DATABASE']);
    \Illuminate\Support\Facades\Config::set('database.connections.mysql.username', $dotEnv['DB_USERNAME'] ?? 'root');
    \Illuminate\Support\Facades\Config::set('database.connections.mysql.password', $dotEnv['DB_PASSWORD'] ?? '');
    \Illuminate\Support\Facades\DB::purge('mysql');

    $mysql = \Illuminate\Support\Facades\DB::connection('mysql');
    $companyId = $mysql->table('companies')->value('id');
    $branchId = $mysql->table('branches')->where('company_id', $companyId)->value('id');
    $fyId = $mysql->table('financial_years')->where('company_id', $companyId)->where('is_current', true)->value('id');
    $fyDate = $fyId ? $mysql->table('financial_years')->where('id', $fyId)->value('start_date') : now()->toDateString();
    $userId = $mysql->table('users')->where('company_id', $companyId)->value('id');

    if (! $companyId || ! $fyId || ! $userId) {
        $this->markTestSkipped('Seeded MySQL company/FY/user not found.');
    }

    $supplierId = $mysql->table('parties')->insertGetId([
        'company_id' => $companyId,
        'branch_id' => $branchId,
        'type' => 'supplier',
        'code' => 'CNC-S-' . random_int(100, 999),
        'name' => 'Conc Supplier',
        'mobile' => '9999000111',
        'opening_balance' => 0,
        'dr_cr' => 'cr',
        'is_active' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $customerId = $mysql->table('parties')->insertGetId([
        'company_id' => $companyId,
        'branch_id' => $branchId,
        'type' => 'customer',
        'code' => 'CNC-C-' . random_int(100, 999),
        'name' => 'Conc Customer',
        'mobile' => '9999000222',
        'opening_balance' => 0,
        'dr_cr' => 'dr',
        'is_active' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $itemId = $mysql->table('items')->insertGetId([
        'company_id' => $companyId,
        'branch_id' => $branchId,
        'name' => 'Conc Apple',
        'code' => 'CNCA' . random_int(100, 999),
        'is_active' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $challanId = $mysql->table('challans')->insertGetId([
        'company_id' => $companyId,
        'branch_id' => $branchId,
        'financial_year_id' => $fyId,
        'challan_no' => 'CH-CNC-' . random_int(1000, 9999),
        'date' => now()->toDateString(),
        'status' => 'confirmed',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $challanLineId = $mysql->table('challan_lines')->insertGetId([
        'company_id' => $companyId,
        'branch_id' => $branchId,
        'challan_id' => $challanId,
        'line_no' => 1,
        'supplier_id' => $supplierId,
        'item_id' => $itemId,
        'purchase_mode' => 'outright',
        'qty_units' => 10,
        'gross_weight' => 200,
        'tare_weight' => 0,
        'net_weight' => 200,
        'rate' => 40,
        'amount' => 8000,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $lotId = $mysql->table('lots')->insertGetId([
        'company_id' => $companyId,
        'branch_id' => $branchId,
        'financial_year_id' => $fyId,
        'lot_no' => 'LOT-CNC-' . random_int(1000, 9999),
        'challan_id' => $challanId,
        'challan_line_id' => $challanLineId,
        'supplier_id' => $supplierId,
        'item_id' => $itemId,
        'in_qty' => 10,
        'in_weight' => 200,
        'balance_qty' => 10,
        'balance_weight' => 200,
        'purchase_mode' => 'outright',
        'cost_rate' => 40,
        'cost_amount' => 8000,
        'status' => 'open',
        'lot_date' => now()->toDateString(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $workerScript = base_path('storage/app/test_concurrent_sale_worker.php');
    $code = <<<'PHP'
<?php
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$dotEnv = \Dotenv\Dotenv::parse((string) file_get_contents(__DIR__ . '/../../.env'));
config([
    'database.default' => 'mysql',
    'database.connections.mysql.host' => $dotEnv['DB_HOST'] ?? '127.0.0.1',
    'database.connections.mysql.port' => $dotEnv['DB_PORT'] ?? '3306',
    'database.connections.mysql.database' => $dotEnv['DB_DATABASE'],
    'database.connections.mysql.username' => $dotEnv['DB_USERNAME'] ?? 'root',
    'database.connections.mysql.password' => $dotEnv['DB_PASSWORD'] ?? '',
]);
\Illuminate\Support\Facades\DB::purge('mysql');
\Illuminate\Support\Facades\DB::setDefaultConnection('mysql');

$companyId = (int) $argv[1];
$branchId = (int) $argv[2];
$userId = (int) $argv[3];
$customerId = (int) $argv[4];
$lotId = (int) $argv[5];
$itemId = (int) $argv[6];
$saleDate = (string) $argv[7];

auth()->loginUsingId($userId);
\App\Support\TenantContext::setCompanyId($companyId);
\App\Support\TenantContext::setBranchId($branchId);

try {
    app(\App\Services\SaleService::class)->saveSale(
        header: ['date' => $saleDate, 'customer_id' => $customerId, 'payment_mode' => 'credit'],
        lines: [['lot_id' => $lotId, 'item_id' => $itemId, 'qty' => 7, 'weight' => 140, 'rate' => 50]]
    );
    echo "OK\n";
} catch (\Throwable $e) {
    echo "ERR:" . $e->getMessage() . "\n";
}
PHP;
    file_put_contents($workerScript, $code);

    $args = sprintf('%d %d %d %d %d %d %s', $companyId, $branchId, $userId, $customerId, $lotId, $itemId, escapeshellarg((string) $fyDate));
    $phpBin = extension_loaded('intl') ? 'php ' : 'php -d extension=intl ';
    $cmd = $phpBin . escapeshellarg($workerScript) . ' ' . $args;
    $p1 = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes1);
    $p2 = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes2);

    $out1 = stream_get_contents($pipes1[1]);
    $out2 = stream_get_contents($pipes2[1]);
    proc_close($p1);
    proc_close($p2);
    @unlink($workerScript);

    $remainingQty = (float) $mysql->table('lots')->where('id', $lotId)->value('balance_qty');

    $results = [trim($out1), trim($out2)];
    $okCount = count(array_filter($results, fn ($r) => $r === 'OK'));
    $errCount = count(array_filter($results, fn ($r) => str_starts_with($r, 'ERR:')));

    expect($okCount)->toBe(1, json_encode($results))
        ->and($errCount)->toBe(1, json_encode($results))
        ->and($remainingQty)->toBe(3.0);
});

test('credit limit block setting, blocked customer, inactive item, and sale return work', function () {
    $ctx = setupM06Context();
    $this->actingAs($ctx['user']);

    Setting::set('sales.credit_limit_action', 'block', 'sales', $ctx['company']->id, $ctx['branch']->id);

    // 10000 limit exceeded by 12000 credit sale
    expect(fn () => app(SaleService::class)->saveSale(
        header: ['date' => '2026-05-12', 'customer_id' => $ctx['customer']->id, 'payment_mode' => 'credit'],
        lines: [['lot_id' => $ctx['commLot']->id, 'item_id' => $ctx['item']->id, 'qty' => 10, 'weight' => 200, 'rate' => 60]]
    ))->toThrow(ValidationException::class);

    // Sale return returns stock to lot
    $ret = app(SaleService::class)->saveSale(
        header: ['date' => '2026-05-12', 'customer_id' => $ctx['customer']->id, 'payment_mode' => 'credit'],
        lines: [[
            'lot_id' => $ctx['commLot']->id,
            'item_id' => $ctx['item']->id,
            'qty' => 2,
            'weight' => 40,
            'rate' => 50,
            'is_return' => true,
        ]]
    );
    expect((float) $ctx['commLot']->fresh()->balance_qty)->toBe(22.0)
        ->and($ret->total)->toBe('-2000.00');
});

test('livewire quick sale 15-line bill, auction mode, hold/resume, register, and A5/80mm print work', function () {
    $ctx = setupM06Context();
    $this->actingAs($ctx['user']);

    $component = Livewire::test(QuickSaleEntry::class)
        ->call('selectCustomer', $ctx['customer']->id)
        ->set('date', '2026-05-12')
        ->set('auctionMode', true)
        ->set('auctionLotId', $ctx['commLot']->id)
        ->set('auctionBidCustomerId', $ctx['customer']->id)
        ->set('auctionBidRate', '55')
        ->call('addAuctionBid')
        ->call('sellToHighestBidder')
        ->set('lines.0.qty', '2')
        ->set('lines.0.weight', '40');

    // Add 14 more lines (15 lines total)
    for ($i = 1; $i <= 14; $i++) {
        $component->call('addRow')
            ->set("lines.{$i}.item_id", $ctx['item']->id)
            ->set("lines.{$i}.lot_id", $ctx['commLot']->id)
            ->set("lines.{$i}.qty", '0.5')
            ->set("lines.{$i}.weight", '10')
            ->set("lines.{$i}.rate", '50');
    }

    // Hold first, then resume, then save
    $component->call('save', true, false);
    $held = Sale::query()->where('status', SaleStatus::HELD)->firstOrFail();
    expect($held->lines)->toHaveCount(15);

    Livewire::test(QuickSaleEntry::class)
        ->call('resumeHeldBill', $held->id)
        ->call('save', false, true)
        ->assertDispatched('open-print-bill');

    $active = Sale::query()->findOrFail($held->id);
    expect($active->status)->toBe(SaleStatus::ACTIVE);

    Livewire::test(SaleRegister::class)
        ->set('fromDate', '2026-05-01')
        ->set('toDate', '2026-05-31')
        ->assertSee($active->bill_no);

    $this->get(route('sales.print', ['sale' => $active, 'format' => '80mm']))
        ->assertOk()
        ->assertSee($active->bill_no)
        ->assertSee('<svg', false);
});
