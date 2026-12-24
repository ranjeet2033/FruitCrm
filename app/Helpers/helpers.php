<?php

use Carbon\Carbon;
use Carbon\CarbonInterface;

if (! function_exists('format_indian_number')) {
    /**
     * Format a numeric value in the Indian numbering system without float precision loss.
     */
    function format_indian_number(float|int|string|null $value, int $decimals = 2): string
    {
        if ($value === null || $value === '') {
            $normalized = '0';
        } else {
            $normalized = str_replace([',', ' '], '', trim((string) $value));
        }

        if (! is_numeric($normalized)) {
            $normalized = '0';
        }

        $isNegative = str_starts_with($normalized, '-');
        $unsigned = ltrim($normalized, '+-');

        // Round accurately using bcmath when available, otherwise fallback to sprintf/number_format.
        if (str_contains($unsigned, '.')) {
            [$whole, $frac] = explode('.', $unsigned, 2);
        } else {
            $whole = $unsigned;
            $frac = '';
        }

        $whole = ltrim($whole, '0');
        $whole = $whole === '' ? '0' : $whole;

        if ($decimals === 0) {
            if ($frac !== '' && (int) substr($frac . '0', 0, 1) >= 5) {
                $whole = function_exists('bcadd') ? bcadd($whole, '1', 0) : (string) ((int) $whole + 1);
            }
            $decimalPart = '';
        } else {
            $paddedFrac = str_pad($frac, $decimals + 1, '0');
            $keepFrac = substr($paddedFrac, 0, $decimals);
            $nextDigit = (int) substr($paddedFrac, $decimals, 1);

            if ($nextDigit >= 5) {
                $scaled = $whole . $keepFrac;
                if (function_exists('bcadd')) {
                    $roundedScaled = bcadd($scaled, '1', 0);
                } else {
                    $roundedScaled = (string) ((int) $scaled + 1);
                }
                $roundedScaled = str_pad($roundedScaled, $decimals + 1, '0', STR_PAD_LEFT);
                $whole = substr($roundedScaled, 0, -$decimals);
                $keepFrac = substr($roundedScaled, -$decimals);
            }

            $decimalPart = '.' . $keepFrac;
        }

        $len = strlen($whole);
        if ($len > 3) {
            $lastThree = substr($whole, -3);
            $rest = substr($whole, 0, -3);
            $restGrouped = strrev(implode(',', str_split(strrev($rest), 2)));
            $formattedWhole = $restGrouped . ',' . $lastThree;
        } else {
            $formattedWhole = $whole;
        }

        $isZeroResult = $formattedWhole === '0' && ($decimalPart === '' || ltrim($decimalPart, '.0') === '');
        $sign = ($isNegative && ! $isZeroResult) ? '-' : '';

        return $sign . $formattedWhole . $decimalPart;
    }
}

if (! function_exists('money')) {
    /**
     * Format an amount in Indian Rupee grouping (e.g. 1,23,45,678.50).
     */
    function money(float|int|string|null $amount, bool $withSymbol = false, int $decimals = 2): string
    {
        $formatted = format_indian_number($amount, $decimals);

        return $withSymbol ? 'Rs. ' . $formatted : $formatted;
    }
}

if (! function_exists('weight')) {
    /**
     * Format a weight value with 3 decimal places (decimal(12,3)).
     */
    function weight(float|int|string|null $kg, int $decimals = 3, bool $withUnit = false): string
    {
        $formatted = format_indian_number($kg, $decimals);

        if (! $withUnit) {
            return $formatted;
        }

        $unit = match (app()->getLocale()) {
            'hi' => 'किग्रा',
            'ur' => 'کلوگرام',
            default => 'kg',
        };

        return $formatted . ' ' . $unit;
    }
}

if (! function_exists('dmy')) {
    /**
     * Format a date into dd-mm-yyyy format.
     */
    function dmy(CarbonInterface|DateTimeInterface|string|null $date, string $fallback = '-'): string
    {
        if ($date === null || $date === '') {
            return $fallback;
        }

        try {
            if ($date instanceof DateTimeInterface) {
                return $date->format('d-m-Y');
            }

            return Carbon::parse($date)->format('d-m-Y');
        } catch (Throwable) {
            return $fallback;
        }
    }
}

if (! function_exists('parse_dmy')) {
    /**
     * Parse dd-mm-yyyy (or ISO Y-m-d) into a Carbon instance.
     */
    function parse_dmy(?string $date): ?Carbon
    {
        if ($date === null || trim($date) === '') {
            return null;
        }

        $trimmed = trim($date);
        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $trimmed) === 1) {
            return Carbon::createFromFormat('d-m-Y', $trimmed)?->startOfDay();
        }

        if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $trimmed) === 1) {
            return Carbon::createFromFormat('d/m/Y', $trimmed)?->startOfDay();
        }

        return Carbon::parse($trimmed);
    }
}

if (! function_exists('amountInWords')) {
    /**
     * Convert a monetary amount into Indian numbering words in English or Hindi.
     */
    function amountInWords(float|int|string $amount, ?string $locale = null): string
    {
        $resolvedLocale = $locale ?? app()->getLocale();
        $isHindi = str_starts_with(strtolower($resolvedLocale), 'hi');

        $raw = str_replace([',', ' '], '', trim((string) $amount));
        if (! is_numeric($raw)) {
            $raw = '0';
        }

        $isNegative = str_starts_with($raw, '-');
        $unsigned = ltrim($raw, '+-');

        if (str_contains($unsigned, '.')) {
            [$rupeesStr, $paiseRaw] = explode('.', $unsigned, 2);
        } else {
            $rupeesStr = $unsigned;
            $paiseRaw = '';
        }

        $rupeesStr = ltrim($rupeesStr, '0');
        $rupeesStr = $rupeesStr === '' ? '0' : $rupeesStr;

        $paddedPaise = str_pad($paiseRaw, 3, '0');
        $paise = (int) substr($paddedPaise, 0, 2);
        if ((int) substr($paddedPaise, 2, 1) >= 5) {
            $paise++;
            if ($paise >= 100) {
                $paise = 0;
                $rupeesStr = function_exists('bcadd') ? bcadd($rupeesStr, '1', 0) : (string) ((int) $rupeesStr + 1);
            }
        }

        $rupees = (int) $rupeesStr;

        if ($isHindi) {
            $words = convert_indian_integer_to_hindi($rupees);
            $result = ($rupees === 0 && $paise === 0)
                ? 'शून्य रुपये मात्र'
                : ($rupees > 0 ? $words . ' रुपये' : '');

            if ($paise > 0) {
                $paiseWords = convert_indian_integer_to_hindi($paise);
                $result .= ($result !== '' ? ' और ' : '') . $paiseWords . ' पैसे';
            }

            if ($rupees > 0 || $paise > 0) {
                $result .= ' मात्र';
            }

            return ($isNegative && ($rupees > 0 || $paise > 0)) ? 'ऋण ' . $result : $result;
        }

        if ($rupees === 0 && $paise === 0) {
            return 'Rupees Zero Only';
        }

        $parts = [];
        if ($rupees > 0) {
            $parts[] = 'Rupees ' . convert_indian_integer_to_english($rupees);
        }
        if ($paise > 0) {
            $parts[] = ($rupees > 0 ? 'and ' : '') . convert_indian_integer_to_english($paise) . ' Paise';
        }

        $text = implode(' ', $parts) . ' Only';

        return $isNegative ? 'Minus ' . $text : $text;
    }
}

if (! function_exists('convert_indian_integer_to_english')) {
    function convert_indian_integer_to_english(int $number): string
    {
        if ($number === 0) {
            return 'Zero';
        }

        $ones = [
            0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four',
            5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine',
            10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen',
            15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen',
        ];
        $tens = [
            2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty',
            6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety',
        ];

        $twoDigits = static function (int $n) use ($ones, $tens): string {
            if ($n < 20) {
                return $ones[$n];
            }
            $ten = intdiv($n, 10);
            $unit = $n % 10;

            return trim($tens[$ten] . ($unit > 0 ? ' ' . $ones[$unit] : ''));
        };

        $chunks = [];

        $crore = intdiv($number, 10000000);
        if ($crore > 0) {
            $chunks[] = ($crore >= 100 ? convert_indian_integer_to_english($crore) : $twoDigits($crore)) . ' Crore';
            $number %= 10000000;
        }

        $lakh = intdiv($number, 100000);
        if ($lakh > 0) {
            $chunks[] = $twoDigits($lakh) . ' Lakh';
            $number %= 100000;
        }

        $thousand = intdiv($number, 1000);
        if ($thousand > 0) {
            $chunks[] = $twoDigits($thousand) . ' Thousand';
            $number %= 1000;
        }

        $hundred = intdiv($number, 100);
        if ($hundred > 0) {
            $chunks[] = $ones[$hundred] . ' Hundred';
            $number %= 100;
        }

        if ($number > 0) {
            $chunks[] = $twoDigits($number);
        }

        return trim(implode(' ', $chunks));
    }
}

if (! function_exists('convert_indian_integer_to_hindi')) {
    function convert_indian_integer_to_hindi(int $number): string
    {
        if ($number === 0) {
            return 'शून्य';
        }

        $words = [
            0 => '', 1 => 'एक', 2 => 'दो', 3 => 'तीन', 4 => 'चार', 5 => 'पांच',
            6 => 'छह', 7 => 'सात', 8 => 'आठ', 9 => 'नौ', 10 => 'दस',
            11 => 'ग्यारह', 12 => 'बारह', 13 => 'तेरह', 14 => 'चौदह', 15 => 'पंद्रह',
            16 => 'सोलह', 17 => 'सत्रह', 18 => 'अठारह', 19 => 'उन्नीस', 20 => 'बीस',
            21 => 'इक्कीस', 22 => 'बाईस', 23 => 'तेईस', 24 => 'चौबीस', 25 => 'पच्चीस',
            26 => 'छब्बीस', 27 => 'सत्ताईस', 28 => 'अट्ठाईस', 29 => 'उनतीस', 30 => 'तीस',
            31 => 'इकतीस', 32 => 'बत्तीस', 33 => 'तैंतीस', 34 => 'चौंतीस', 35 => 'पैंतीस',
            36 => 'छत्तीस', 37 => 'सैंतीस', 38 => 'अड़तीस', 39 => 'उनतालीस', 40 => 'चालीस',
            41 => 'इकतालीस', 42 => 'बयालीस', 43 => 'तैंतालीस', 44 => 'चौवालीस', 45 => 'पैंतालीस',
            46 => 'छियालीस', 47 => 'सैंतालीस', 48 => 'अड़तालीस', 49 => 'उनचास', 50 => 'पचास',
            51 => 'इक्यावन', 52 => 'बावन', 53 => 'तिरपन', 54 => 'चौवन', 55 => 'पचपन',
            56 => 'छप्पन', 57 => 'सत्तावन', 58 => 'अट्ठावन', 59 => 'उनसठ', 60 => 'साठ',
            61 => 'इकसठ', 62 => 'बासठ', 63 => 'तिरसठ', 64 => 'चौंसठ', 65 => 'पैंसठ',
            66 => 'छियासठ', 67 => 'सड़सठ', 68 => 'अड़सठ', 69 => 'उनहत्तर', 70 => 'सत्तर',
            71 => 'इकहत्तर', 72 => 'बहत्तर', 73 => 'तिहत्तर', 74 => 'चौहत्तर', 75 => 'पचहत्तर',
            76 => 'छिहत्तर', 77 => 'सतहत्तर', 78 => 'अठहत्तर', 79 => 'उनासी', 80 => 'अस्सी',
            81 => 'इक्यासी', 82 => 'बयासी', 83 => 'तिरासी', 84 => 'चौरासी', 85 => 'पचासी',
            86 => 'छियासी', 87 => 'सत्तासी', 88 => 'अठासी', 89 => 'नवासी', 90 => 'नब्बे',
            91 => 'इक्यानवे', 92 => 'बानवे', 93 => 'तिरानवे', 94 => 'चौरानवे', 95 => 'पचानवे',
            96 => 'छियानवे', 97 => 'सत्तानवे', 98 => 'अट्ठानवे', 99 => 'निन्यानवे',
        ];

        $chunks = [];

        $crore = intdiv($number, 10000000);
        if ($crore > 0) {
            $chunks[] = ($crore >= 100 ? convert_indian_integer_to_hindi($crore) : $words[$crore]) . ' करोड़';
            $number %= 10000000;
        }

        $lakh = intdiv($number, 100000);
        if ($lakh > 0) {
            $chunks[] = $words[$lakh] . ' लाख';
            $number %= 100000;
        }

        $thousand = intdiv($number, 1000);
        if ($thousand > 0) {
            $chunks[] = $words[$thousand] . ' हज़ार';
            $number %= 1000;
        }

        $hundred = intdiv($number, 100);
        if ($hundred > 0) {
            $chunks[] = $words[$hundred] . ' सौ';
            $number %= 100;
        }

        if ($number > 0) {
            $chunks[] = $words[$number];
        }

        return trim(implode(' ', $chunks));
    }
}

if (! function_exists('partyCode')) {
    /**
     * Generate a standardized party code (e.g. PTY-0001 or incrementing PTY-0019 -> PTY-0020).
     */
    function partyCode(string $prefix = 'PTY', int|string|null $sequenceOrLastCode = 1, int $padLength = 4): string
    {
        $cleanPrefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $prefix) ?: 'PTY');

        if ($sequenceOrLastCode === null || $sequenceOrLastCode === '') {
            $sequence = 1;
        } elseif (is_int($sequenceOrLastCode) || ctype_digit((string) $sequenceOrLastCode)) {
            $sequence = max(1, (int) $sequenceOrLastCode);
        } else {
            preg_match('/(\d+)$/', (string) $sequenceOrLastCode, $matches);
            $sequence = isset($matches[1]) ? ((int) $matches[1] + 1) : 1;
        }

        return $cleanPrefix . '-' . str_pad((string) $sequence, $padLength, '0', STR_PAD_LEFT);
    }
}
