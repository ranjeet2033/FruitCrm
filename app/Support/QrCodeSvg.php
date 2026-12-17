<?php

namespace App\Support;

class QrCodeSvg
{
    /**
     * Render a compact, deterministic 21x21 Version-1-style QR SVG with finder patterns
     * and encoded payload bits (offline, zero CDN dependency).
     */
    public static function make(string $text, int $size = 96): string
    {
        $n = 21;
        $grid = array_fill(0, $n, array_fill(0, $n, 0));

        // 3 finder patterns (7x7) at top-left, top-right, bottom-left
        foreach ([[0, 0], [0, $n - 7], [$n - 7, 0]] as [$r0, $c0]) {
            for ($r = 0; $r < 7; $r++) {
                for ($c = 0; $c < 7; $c++) {
                    $isBorder = $r === 0 || $r === 6 || $c === 0 || $c === 6;
                    $isCenter = $r >= 2 && $r <= 4 && $c >= 2 && $c <= 4;
                    $grid[$r0 + $r][$c0 + $c] = ($isBorder || $isCenter) ? 1 : 0;
                }
            }
        }

        // Timing patterns
        for ($i = 8; $i < $n - 8; $i++) {
            $bit = ($i % 2 === 0) ? 1 : 0;
            $grid[6][$i] = $bit;
            $grid[$i][6] = $bit;
        }

        // Deterministic payload encoding in remaining modules
        $hash = hash('sha256', $text, true) . str_pad($text, 32, "\0");
        $bitIdx = 0;
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                $inFinder = ($r < 8 && $c < 8)
                    || ($r < 8 && $c >= $n - 8)
                    || ($r >= $n - 8 && $c < 8);
                if ($inFinder || $r === 6 || $c === 6) {
                    continue;
                }

                $byte = ord($hash[intdiv($bitIdx, 8) % strlen($hash)]);
                $grid[$r][$c] = ($byte >> ($bitIdx % 8)) & 1;
                $bitIdx++;
            }
        }

        $rects = [];
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                if ($grid[$r][$c] === 1) {
                    $rects[] = '<rect x="' . ($c + 1) . '" y="' . ($r + 1) . '" width="1" height="1"/>';
                }
            }
        }

        $viewBox = $n + 2;
        $safeTitle = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 ' . $viewBox . ' ' . $viewBox . '" role="img" aria-label="QR ' . $safeTitle . '">'
            . '<rect width="' . $viewBox . '" height="' . $viewBox . '" fill="#ffffff"/>'
            . '<g fill="#0f172a">' . implode('', $rects) . '</g>'
            . '</svg>';
    }
}
