<?php

namespace App\Services\Messaging;

use App\Contracts\MessageProviderInterface;
use Illuminate\Support\Facades\Log;

class LogMessageProvider implements MessageProviderInterface
{
    public function driverName(): string
    {
        return 'log';
    }

    public function send(string $channel, string $recipient, string $body, array $payload = []): array
    {
        if (! empty($payload['simulate_failure'])) {
            return [
                'success' => false,
                'error' => 'Simulated provider delivery failure',
            ];
        }

        Log::info("MandiERP [{$channel}] -> {$recipient}: {$body}");

        return [
            'success' => true,
            'message_id' => 'LOG-' . uniqid(),
        ];
    }
}
