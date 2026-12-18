<?php

use App\Enums\ChargeBasis;
use App\Services\ChallanService;
use App\Services\ChargeService;

test('weights and tare calculation handles auto and manual tare accurately', function () {
    $challanService = app(ChallanService::class);
    $res = $challanService->calculateLineWeights(
        qtyUnits: 100,
        grossWeight: 2600.000,
        tarePerUnit: 1.500,
        manualTareWeight: null
    );

    expect($res['tare_weight'])->toBe('150.000')
        ->and($res['net_weight'])->toBe('2450.000');

    $manual = $challanService->calculateLineWeights(
        qtyUnits: 100,
        grossWeight: 2600.000,
        tarePerUnit: 1.500,
        manualTareWeight: 200.000
    );

    expect($manual['tare_weight'])->toBe('200.000')
        ->and($manual['net_weight'])->toBe('2400.000');
});

test('charge service computes percent, per_kg, per_crate, and fixed bases accurately', function () {
    $chargeService = app(ChargeService::class);

    expect($chargeService->calculate(ChargeBasis::PERCENT_OF_AMOUNT, 6.00, 100, 2380.000, 45220.00))->toBe('2713.20')
        ->and($chargeService->calculate(ChargeBasis::PER_CRATE, 2.00, 100, 2380.000, 45220.00))->toBe('200.00')
        ->and($chargeService->calculate(ChargeBasis::PER_KG, 0.50, 100, 2380.000, 45220.00))->toBe('1190.00')
        ->and($chargeService->calculate(ChargeBasis::FIXED, 500.00, 100, 2380.000, 45220.00))->toBe('500.00');
});

test('amountInWords formats Indian rupees and paise in English and Hindi', function () {
    expect(amountInWords(38854.60, 'en'))->toContain('Thirty Eight Thousand Eight Hundred Fifty Four')
        ->and(amountInWords(1250.00, 'hi'))->not->toBeEmpty();
});
