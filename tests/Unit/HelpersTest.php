<?php

test('money formats numbers in Indian numbering system with 2 decimals', function () {
    expect(money(12345678.5))->toBe('1,23,45,678.50')
        ->and(money(1000))->toBe('1,000.00')
        ->and(money(999))->toBe('999.00')
        ->and(money('123456.789', true))->toBe('Rs. 1,23,456.79')
        ->and(money(-4500.5, true))->toBe('Rs. -4,500.50');
});

test('weight formats weights with 3 decimals', function () {
    expect(weight(1234.5))->toBe('1,234.500')
        ->and(weight('25.1255'))->toBe('25.126');
});

test('dmy formats dates as dd-mm-yyyy', function () {
    expect(dmy('2026-12-18'))->toBe('18-12-2026')
        ->and(dmy(null))->toBe('-');
});

test('amountInWords converts Indian amounts accurately in English and Hindi', function () {
    expect(amountInWords(123456.5, 'en'))
        ->toBe('Rupees One Lakh Twenty Three Thousand Four Hundred Fifty Six and Fifty Paise Only');

    expect(amountInWords(123456.5, 'hi'))
        ->toBe('एक लाख तेईस हज़ार चार सौ छप्पन रुपये और पचास पैसे मात्र');

    expect(amountInWords(12345678.5, 'en'))
        ->toBe('Rupees One Crore Twenty Three Lakh Forty Five Thousand Six Hundred Seventy Eight and Fifty Paise Only');

    expect(amountInWords(12345678.5, 'hi'))
        ->toBe('एक करोड़ तेईस लाख पैंतालीस हज़ार छह सौ अठहत्तर रुपये और पचास पैसे मात्र');

    expect(amountInWords(0, 'en'))->toBe('Rupees Zero Only')
        ->and(amountInWords(0, 'hi'))->toBe('शून्य रुपये मात्र');
});

test('partyCode generates and increments standardized codes', function () {
    expect(partyCode('PTY', 1))->toBe('PTY-0001')
        ->and(partyCode('frm', 'FRM-0019'))->toBe('FRM-0020')
        ->and(partyCode('BUY', 120))->toBe('BUY-0120');
});
