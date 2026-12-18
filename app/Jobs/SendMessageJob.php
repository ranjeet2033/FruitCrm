<?php

namespace App\Jobs;

use App\Contracts\MessageProviderInterface;
use App\Models\MessageLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;

class SendMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public int $messageLogId) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [new RateLimited('messaging')];
    }

    public function handle(MessageProviderInterface $provider): void
    {
        $log = MessageLog::withoutGlobalScope('company')->find($this->messageLogId);
        if (! $log || $log->status === 'sent' || $log->status === 'delivered') {
            return;
        }

        $payload = $log->payload ?? [];
        $body = (string) ($payload['body'] ?? '');
        $res = $provider->send($log->channel, $log->recipient, $body, $payload);

        $attempts = $log->attempts + 1;

        if ($res['success']) {
            $log->update([
                'status' => 'sent',
                'error' => null,
                'attempts' => $attempts,
                'sent_at' => now(),
                'payload' => array_merge($payload, ['message_id' => $res['message_id'] ?? null]),
            ]);

            return;
        }

        $log->update([
            'status' => 'failed',
            'error' => $res['error'] ?? 'Provider error',
            'attempts' => $attempts,
        ]);

        if ($attempts < $this->tries) {
            throw new \RuntimeException($res['error'] ?? 'Provider error');
        }
    }
}
