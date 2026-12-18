<?php

namespace App\Contracts;

interface GspClientInterface
{
    public function providerName(): string;

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $credentials
     * @return array{success: bool, irn?: string, ack_no?: string, eway_bill_no?: string, error?: string, raw?: array<string, mixed>}
     */
    public function generateEinvoice(array $payload, array $credentials = []): array;

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $credentials
     * @return array{success: bool, eway_bill_no?: string, valid_upto?: string, error?: string, raw?: array<string, mixed>}
     */
    public function generateEwayBill(array $payload, array $credentials = []): array;
}
