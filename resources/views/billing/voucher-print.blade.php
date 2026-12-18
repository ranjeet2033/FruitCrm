<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $voucher->voucher_no }}</title>
    <style>
        {!! $fontCss ?? '' !!}
        body { font-family: 'MandiDevanagari', 'MandiLatin', DejaVu Sans, system-ui, sans-serif; font-size: 12px; color: #0f172a; margin: 0; padding: 12px; }
        .sheet { position: relative; max-width: 145mm; margin: 0 auto; border: 1px solid #cbd5e1; padding: 14px; }
        .watermark { position: absolute; top: 38%; left: 15%; font-size: 24px; font-weight: 800; color: rgba(225,29,72,0.22); transform: rotate(-20deg); border: 2px solid rgba(225,29,72,0.22); padding: 4px 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #94a3b8; padding: 5px; }
        th { background: #f1f5f9; text-align: left; }
        .right { text-align: right; }
        .bold { font-weight: 700; }
        @media print { .no-print { display: none; } .sheet { border: none; } }
    </style>
</head>
<body>
    @if(! $isPdf)
        <div class="no-print" style="text-align:center;margin-bottom:8px;"><button onclick="window.print()" style="padding:8px 16px;font-weight:700;">{{ __('app.print') }}</button></div>
    @endif
    <div class="sheet">
        @if($isDuplicate)<div class="watermark">{{ __('m09_m25.duplicate_watermark') }}</div>@endif
        <div style="border-bottom:2px solid #0f172a;padding-bottom:6px;display:flex;justify-content:space-between;">
            <div>
                <div class="bold" style="font-size:15px;">{{ $voucher->company?->localizedName() ?? __('app.app_name') }}</div>
                <div class="bold">{{ $voucher->type?->label() }} — {{ $voucher->voucher_no }}</div>
                <div>Date: {{ dmy($voucher->date) }}</div>
            </div>
            @if(! $isPdf)<div>{!! $qrSvg !!}</div>@endif
        </div>
        <table>
            <thead><tr><th>Account</th><th>Narration</th><th class="right">Debit</th><th class="right">Credit</th></tr></thead>
            <tbody>
                @foreach($voucher->lines as $l)
                    <tr>
                        <td>{{ $l->account?->localizedName() }}</td>
                        <td>{{ $l->narration }}</td>
                        <td class="right">{{ (float)$l->debit > 0 ? money($l->debit) : '-' }}</td>
                        <td class="right">{{ (float)$l->credit > 0 ? money($l->credit) : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div style="margin-top:8px;font-size:11px;">
            <div><strong>{{ __('m09_m25.amount_in_words') }} (EN):</strong> {{ $wordsEn }}</div>
            <div><strong>शब्दों में (HI):</strong> {{ $wordsHi }}</div>
        </div>
    </div>
</body>
</html>
