<?php

namespace App\Services\Tax;

use App\Contracts\GspClientInterface;

class FakeGspClient implements GspClientInterface
{
    public function providerName(): string
    {
        return 'sandbox';
    }

    public function generateEinvoice(array $payload, array $credentials = []): array
    {
        if (! empty($payload['simulate_failure'])) {
            return [
                'success' => false,
                'error' => 'Simulated GSP sandbox timeout',
                'raw' => ['status' => 0, 'error' => 'Simulated GSP sandbox timeout'],
            ];
        }

        $docNo = (string) ($payload['doc_no'] ?? 'DOC');
        $hash = hash('sha256', $docNo . '|' . ($payload['seller_gstin'] ?? ''));
        $irn = 'SANDBOX-IRN-' . strtoupper(substr($hash, 0, 32));
        $ackNo = 'SANDBOX-ACK-' . substr(preg_replace('/\D/', '', $hash) ?: '1234567890', 0, 10);

        return [
            'success' => true,
            'irn' => $irn,
            'ack_no' => $ackNo,
            'raw' => [
                'status' => 1,
                'is_sandbox' => true,
                'configuration_required' => true,
                'warning' => 'SANDBOX / SYNTHETIC — Live GSP integration requires configuration.',
                'Irn' => $irn,
                'AckNo' => $ackNo,
            ],
        ];
    }

    public function generateEwayBill(array $payload, array $credentials = []): array
    {
        if (! empty($payload['simulate_failure'])) {
            return [
                'success' => false,
                'error' => 'Simulated E-Way Bill GSP error',
                'raw' => ['status' => 0, 'error' => 'Simulated E-Way Bill GSP error'],
            ];
        }

        $ewb = 'SANDBOX-EWB-' . strtoupper(substr(md5((string) ($payload['doc_no'] ?? microtime())), 0, 10));

        return [
            'success' => true,
            'eway_bill_no' => $ewb,
            'valid_upto' => now()->addDays(2)->toDateTimeString(),
            'raw' => [
                'status' => 1,
                'is_sandbox' => true,
                'configuration_required' => true,
                'warning' => 'SANDBOX / SYNTHETIC — Live GSP integration requires configuration.',
                'ewayBillNo' => $ewb,
            ],
        ];
    }
}
