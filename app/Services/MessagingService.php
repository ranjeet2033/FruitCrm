<?php

namespace App\Services;

use App\Jobs\SendMessageJob;
use App\Models\Company;
use App\Models\MessageLog;
use App\Models\MessageOptout;
use App\Models\MessageTemplate;
use App\Models\Party;
use App\Models\RetailDailyRate;
use App\Models\Sale;
use App\Support\TenantContext;
use Illuminate\Support\Collection;

class MessagingService extends BaseService
{
    /**
     * Replace {var} placeholders in template body.
     *
     * @param  array<string, string|int|float>  $vars
     */
    public function renderBody(string $templateBody, array $vars): string
    {
        $search = [];
        $replace = [];
        foreach ($vars as $key => $val) {
            $search[] = '{' . $key . '}';
            $replace[] = (string) $val;
        }

        return str_replace($search, $replace, $templateBody);
    }

    public function isOptedOut(int $partyId, string $channel, int $companyId): bool
    {
        return MessageOptout::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->where('party_id', $partyId)
            ->whereIn('channel', ['all', $channel])
            ->exists();
    }

    public function buildWaMeLink(?string $mobile, string $message): string
    {
        $digits = preg_replace('/\D/', '', (string) $mobile);
        if ($digits !== '' && strlen($digits) === 10) {
            $digits = '91' . $digits;
        }

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }

    /**
     * Queue a message for a party unless opted out.
     *
     * @param  array<string, mixed>  $vars
     * @param  array<string, mixed>  $extraPayload
     */
    public function sendToParty(
        Party $party,
        string $channel,
        string $body,
        ?MessageTemplate $template = null,
        array $vars = [],
        array $extraPayload = [],
    ): ?MessageLog {
        $cid = (int) ($party->company_id ?: TenantContext::companyId());

        if ($this->isOptedOut($party->id, $channel, $cid)) {
            return null;
        }

        $rendered = $this->renderBody($body, array_merge([
            'party_name' => $party->display_name ?: $party->name,
            'mobile' => (string) $party->mobile,
        ], $vars));

        $recipient = trim(match ($channel) {
            'whatsapp' => (string) ($party->whatsapp_no ?: $party->mobile),
            'email' => (string) ($party->email ?? ''),
            default => (string) $party->mobile,
        });

        if ($recipient === '') {
            return null;
        }

        $log = MessageLog::create([
            'company_id' => $cid,
            'branch_id' => $party->branch_id ?? TenantContext::branchId(),
            'party_id' => $party->id,
            'template_id' => $template?->id,
            'channel' => $channel,
            'recipient' => $recipient,
            'payload' => array_merge($extraPayload, ['body' => $rendered]),
            'status' => 'queued',
            'attempts' => 0,
        ]);

        SendMessageJob::dispatch($log->id);

        return $log;
    }

    /**
     * Queue bulk messages to selected parties, skipping opted-out ones.
     *
     * @param  iterable<Party>  $parties
     * @param  array<string, mixed>  $extraPayload
     * @return array{queued: int, skipped_optout: int}
     */
    public function sendBulk(
        iterable $parties,
        string $channel,
        string $body,
        ?MessageTemplate $template = null,
        array $varsPerParty = [],
        array $extraPayload = [],
    ): array {
        $queued = 0;
        $skipped = 0;

        foreach ($parties as $party) {
            $vars = $varsPerParty[$party->id] ?? [];
            $log = $this->sendToParty($party, $channel, $body, $template, $vars, $extraPayload);
            if ($log) {
                $queued++;
            } else {
                $skipped++;
            }
        }

        return ['queued' => $queued, 'skipped_optout' => $skipped];
    }

    public function isLiveProviderConfigured(): bool
    {
        $driver = (string) config('mandi.messaging_driver', 'log');

        return match ($driver) {
            'whatsapp_cloud' => trim((string) config('mandi.whatsapp.phone_number_id')) !== ''
                && trim((string) config('mandi.whatsapp.access_token')) !== '',
            'sms_gateway' => trim((string) config('mandi.sms.endpoint')) !== ''
                && trim((string) config('mandi.sms.api_key')) !== '',
            default => false,
        };
    }

    public function resendFailed(int $logId, ?int $companyId = null): ?MessageLog
    {
        $query = MessageLog::withoutGlobalScope('company');
        if ($companyId !== null) {
            $query->where('company_id', $companyId);
        }

        $log = $query->find($logId);
        if (! $log) {
            return null;
        }

        $payload = $log->payload ?? [];
        unset($payload['simulate_failure']);

        $log->update([
            'status' => 'queued',
            'error' => null,
            'payload' => $payload,
        ]);

        SendMessageJob::dispatch($log->id);

        return $log->fresh();
    }

    public function sendDailyOwnerSummary(int $companyId, ?string $date = null): ?MessageLog
    {
        $targetDate = $date ?? now()->toDateString();
        $company = Company::find($companyId);
        if (! $company || ! ($company->mobile ?: $company->phone)) {
            return null;
        }

        $salesTotal = Sale::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->whereDate('date', $targetDate)
            ->sum('total');

        $billCount = Sale::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->whereDate('date', $targetDate)
            ->count();

        $body = "Daily Sale Summary ({$targetDate}) - {$company->name}: {$billCount} bills, Total Rs " . money($salesTotal);

        $log = MessageLog::create([
            'company_id' => $companyId,
            'channel' => 'whatsapp',
            'recipient' => (string) ($company->mobile ?: $company->phone),
            'payload' => ['body' => $body, 'type' => 'daily_owner_summary'],
            'status' => 'queued',
        ]);

        SendMessageJob::dispatch($log->id);

        return $log;
    }

    /**
     * Broadcast today's rate board ("Aaj ka Bhav") to customer list.
     *
     * @param  iterable<Party>  $customers
     */
    public function broadcastDailyRates(iterable $customers, int $companyId, string $channel = 'whatsapp'): array
    {
        $rates = RetailDailyRate::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->whereDate('date', now()->toDateString())
            ->where('is_active', true)
            ->with('item')
            ->get();

        $lines = ['Aaj Ka Bhav (' . dmy(now()) . '):'];
        foreach ($rates as $r) {
            $lines[] = ($r->item?->name ?? '') . ': Rs ' . money($r->rate_per_kg) . '/kg';
        }
        $body = implode("\n", $lines);

        return $this->sendBulk($customers, $channel, $body);
    }
}
