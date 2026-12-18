<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Cheque Print - {{ $layout->bank_name }}</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 12px; }
        .cheque {
            position: relative;
            width: {{ $layout->width_mm }}mm;
            height: {{ $layout->height_mm }}mm;
            border: 1px dashed #94a3b8;
            background: #fff;
            margin: 0 auto;
        }
        .field { position: absolute; font-weight: 700; font-size: 13px; }
        @media print { .no-print { display: none; } .cheque { border: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:center;margin-bottom:8px;">
        <button onclick="window.print()" style="padding:8px 16px;font-weight:700;">Print Cheque ({{ $layout->bank_name }})</button>
    </div>
    <div class="cheque">
        @if($layout->is_ac_payee)
            <div class="field" style="top:4mm;left:6mm;font-size:10px;border-top:1px solid #000;border-bottom:1px solid #000;">A/C PAYEE ONLY</div>
        @endif
        <div class="field" style="left:{{ $layout->date_x_mm }}mm;top:{{ $layout->date_y_mm }}mm;letter-spacing:3px;">{{ $date }}</div>
        <div class="field" style="left:{{ $layout->payee_x_mm }}mm;top:{{ $layout->payee_y_mm }}mm;">{{ $payee }}</div>
        <div class="field" style="left:{{ $layout->words_x_mm }}mm;top:{{ $layout->words_y_mm }}mm;max-width:115mm;font-size:11px;">{{ $wordsEn }}</div>
        <div class="field" style="left:{{ $layout->amount_x_mm }}mm;top:{{ $layout->amount_y_mm }}mm;">**{{ money($amount) }}**</div>
    </div>
</body>
</html>
