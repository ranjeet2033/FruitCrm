<?php

namespace App\Contracts;

interface MessageProviderInterface
{
    public function driverName(): string;

    /**
     * @param  array<string, mixed>  $payload
     * @return array{success: bool, message_id?: string, error?: string}
     */
    public function send(string $channel, string $recipient, string $body, array $payload = []): array;
}
