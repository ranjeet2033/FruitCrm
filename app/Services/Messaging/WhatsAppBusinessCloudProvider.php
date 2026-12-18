<?php

namespace App\Services\Messaging;

use App\Contracts\MessageProviderInterface;
use Illuminate\Support\Facades\Http;

class WhatsAppBusinessCloudProvider implements MessageProviderInterface
{
    public function driverName(): string
    {
        return 'whatsapp_cloud';
    }

    public function send(string $channel, string $recipient, string $body, array $payload = []): array
    {
        $phoneId = (string) config('mandi.whatsapp.phone_number_id');
        $token = (string) config('mandi.whatsapp.access_token');

        if ($phoneId === '' || $token === '') {
            return ['success' => false, 'error' => 'WhatsApp Cloud credentials not configured'];
        }

        $res = Http::withToken($token)
            ->post("https://graph.facebook.com/v19.0/{$phoneId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => preg_replace('/\D/', '', $recipient),
                'type' => 'text',
                'text' => ['body' => $body],
            ]);

        if ($res->successful()) {
            return ['success' => true, 'message_id' => $res->json('messages.0.id', 'WA')];
        }

        return ['success' => false, 'error' => $res->body()];
    }
}
