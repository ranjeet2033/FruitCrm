<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('m09_m25.customer_statement') }} - {{ $customer->name }}</title>
    <style>
        {!! $fontCss ?? '' !!}
        body { font-family: 'MandiDevanagari', 'MandiLatin', DejaVu Sans, system-ui, sans-serif; font-size: 12px; color: #0f172a; margin: 0; padding: 12px; }
        .sheet { max-width: 190mm; margin: 0 auto; border: 1px solid #cbd5e1; padding: 14px; }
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
        <div class="no-print" style="text-align:center;margin-bottom:8px;">
            <button onclick="window.print()" style="padding:8px 16px;font-weight:700;">{{ __('app.print') }}</button>
            <a href="{{ $whatsapp_url }}" target="_blank" style="padding:8px 16px;background:#059669;color:#fff;text-decoration:none;font-weight:700;border-radius:6px;">WhatsApp</a>
        </div>
    @endif
    <div class="sheet">
        <div style="border-bottom:2px solid #0f172a;padding-bottom:6px;">
            <div class="bold" style="font-size:16px;">{{ $company?->localizedName() ?? __('app.app_name') }}</div>
            <div class="bold">{{ __('m09_m25.customer_statement') }} ({{ dmy($from_date) }} - {{ dmy($to_date) }})</div>
            <div>{{ __('m06.customer') }}: <strong>{{ $customer->code }} - {{ $customer->name }}</strong> | Crate Balance: <strong>{{ number_format((float)$crate_balance, 0) }}</strong></div>
        </div>

        <table>
            <thead><tr><th>Date</th><th>Voucher</th><th>Narration</th><th class="right">Debit</th><th class="right">Credit</th><th class="right">Balance</th></tr></thead>
            <tbody>
                @php
                    $openDrCr = is_object($report['opening_dr_cr']) ? $report['opening_dr_cr']->value : ($report['opening_dr_cr'] ?? 'dr');
                    $closeDrCr = is_object($report['closing_dr_cr']) ? $report['closing_dr_cr']->value : ($report['closing_dr_cr'] ?? 'dr');
                @endphp
                <tr><td colspan="5" class="bold">Opening Balance</td><td class="right bold">Rs. {{ money($report['opening_balance']) }} {{ strtoupper($openDrCr) }}</td></tr>
                @foreach(($report['entries'] ?? []) as $row)
                    <tr>
                        <td>{{ $row['date'] }}</td>
                        <td>{{ $row['voucher_no'] }}</td>
                        <td>{{ $row['narration'] }}</td>
                        <td class="right">{{ (float)$row['debit'] > 0 ? money($row['debit']) : '-' }}</td>
                        <td class="right">{{ (float)$row['credit'] > 0 ? money($row['credit']) : '-' }}</td>
                        <td class="right bold">Rs. {{ money($row['running_balance']) }} {{ strtoupper($row['running_dr_cr']) }}</td>
                    </tr>
                @endforeach
                <tr><td colspan="5" class="bold">Closing Balance</td><td class="right bold">Rs. {{ money($report['closing_balance']) }} {{ strtoupper($closeDrCr) }}</td></tr>
            </tbody>
        </table>
    </div>
</body>
</html>
