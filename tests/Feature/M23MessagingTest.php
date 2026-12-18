<?php

use App\Enums\PartyType;
use App\Jobs\SendMessageJob;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\MessageLog;
use App\Models\MessageOptout;
use App\Models\MessageTemplate;
use App\Models\Party;
use App\Models\User;
use App\Services\MessagingService;
use App\Support\TenantContext;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Queue;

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

function setupM23Context(): array
{
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $branch = Branch::where('company_id', $company->id)->firstOrFail();
    $fy = FinancialYear::where('company_id', $company->id)->where('is_current', true)->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();

    TenantContext::setCompanyId($company->id);
    TenantContext::setBranchId($branch->id);
    TenantContext::setFinancialYearId($fy->id);

    return compact('company', 'branch', 'fy', 'owner');
}

test('reminder to 50 overdue customers queues, skips opted-out party, sends with log driver, and retries failures', function () {
    $ctx = setupM23Context();
    $this->actingAs($ctx['owner']);

    $parties = collect();
    for ($i = 1; $i <= 50; $i++) {
        $parties->push(Party::create([
            'company_id' => $ctx['company']->id,
            'branch_id' => $ctx['branch']->id,
            'type' => PartyType::CUSTOMER->value,
            'code' => 'C' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            'name' => "Customer {$i}",
            'mobile' => '989900' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            'is_active' => true,
        ]));
    }

    // Opt out Customer #10
    $optedOut = $parties[9];
    MessageOptout::create([
        'company_id' => $ctx['company']->id,
        'party_id' => $optedOut->id,
        'channel' => 'whatsapp',
        'reason' => 'Do not disturb',
    ]);

    // Hindi template
    $template = MessageTemplate::create([
        'company_id' => $ctx['company']->id,
        'name' => 'Due Reminder HI',
        'code' => 'due_reminder',
        'channel' => 'whatsapp',
        'language' => 'hi',
        'body' => 'नमस्ते {party_name}, आपका बकाया Rs {amount} है।',
        'is_active' => true,
    ]);

    Queue::fake();

    $service = app(MessagingService::class);
    $varsPerParty = [];
    foreach ($parties as $p) {
        $varsPerParty[$p->id] = ['amount' => '5,000.00'];
    }

    $res = $service->sendBulk($parties, 'whatsapp', $template->body, $template, $varsPerParty);

    expect($res['queued'])->toBe(49)
        ->and($res['skipped_optout'])->toBe(1);

    Queue::assertPushed(SendMessageJob::class, 49);

    // Run queued jobs synchronously via Log driver
    $logs = MessageLog::where('company_id', $ctx['company']->id)->get();
    expect($logs)->toHaveCount(49)
        ->and($logs->first()->payload['body'])->toContain('नमस्ते Customer 1');

    foreach ($logs as $log) {
        app()->call([new SendMessageJob($log->id), 'handle']);
    }

    expect(MessageLog::where('status', 'sent')->count())->toBe(49);

    // Simulate failure + resend retry
    $failLog = MessageLog::create([
        'company_id' => $ctx['company']->id,
        'party_id' => $parties[0]->id,
        'channel' => 'whatsapp',
        'recipient' => $parties[0]->mobile,
        'payload' => ['body' => 'Test', 'simulate_failure' => true],
        'status' => 'queued',
    ]);

    try {
        app()->call([new SendMessageJob($failLog->id), 'handle']);
    } catch (\RuntimeException $e) {
        // expected retry exception
    }

    expect($failLog->fresh()->status)->toBe('failed')
        ->and($failLog->fresh()->attempts)->toBe(1);

    $service->resendFailed($failLog->id);
    app()->call([new SendMessageJob($failLog->id), 'handle']);
    expect($failLog->fresh()->status)->toBe('sent');
});

test('wa.me fallback link and daily owner summary work', function () {
    $ctx = setupM23Context();
    $ctx['company']->update(['mobile' => '9810011223']);

    $service = app(MessagingService::class);
    $link = $service->buildWaMeLink('9810011223', 'नमस्ते बिल तैयार है');

    expect($link)->toStartWith('https://wa.me/919810011223?text=');

    $summaryLog = $service->sendDailyOwnerSummary($ctx['company']->id)->fresh();
    if ($summaryLog->status === 'queued') {
        app()->call([new SendMessageJob($summaryLog->id), 'handle']);
        $summaryLog->refresh();
    }
    expect($summaryLog)->not->toBeNull()
        ->and($summaryLog->status)->toBe('sent');
});
