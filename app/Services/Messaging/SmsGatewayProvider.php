<?php

namespace App\Services\Messaging;

use App\Contracts\MessageProviderInterface;
use Illuminate\Support\Facades\Http;

class SmsGatewayProvider implements MessageProviderInterface
{
    public function driverName(): string
    {
        return 'sms_gateway';
    }

    public function send(string $channel, string $recipient, string $body, array $payload = []): array
    {
        $endpoint = (string) config('mandi.sms.endpoint');
        $apiKey = (string) config('mandi.sms.api_key');

        if ($endpoint === '' || $apiKey === '') {
            return ['success' => false, 'error' => 'SMS Gateway credentials not configured'];
        }

        $res = Http::post($endpoint, [
            'api_key' => $apiKey,
            'sender' => config('mandi.sms.sender_id', 'MANDI'),
            'to' => preg_replace('/\D/', '', $recipient),
            'message' => $body,
        ]);

        if ($res->successful()) {
            return ['success' => true, 'message_id' => (string) $res->body()];
        }

        return ['success' => false, 'error' => $res->body()];
    }
}
