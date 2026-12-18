<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('m15.daily_rate_board') }}</title>
    <style>
        body { font-family: 'Noto Sans', 'Noto Sans Devanagari', sans-serif; padding: 16px; color: #111; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; font-size: 14px; }
        th { background: #f1f5f9; text-align: left; }
        .right { text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print" style="margin-bottom:10px;"><button onclick="window.print()">Print</button></div>
    <h2 style="margin:0;">{{ $company?->name ?? 'Mandi ERP' }} — {{ __('m15.daily_rate_board') }}</h2>
    <div>Date: {{ dmy($date) }}</div>
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Group</th>
                <th class="right">{{ __('m15.rate_per_kg') }}</th>
                <th class="right">{{ __('m15.rate_per_unit') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rates as $rate)
                <tr>
                    <td>{{ $rate->item?->name }} {{ $rate->item?->name_hindi ? '(' . $rate->item->name_hindi . ')' : '' }}</td>
                    <td>{{ $rate->item?->group?->name }}</td>
                    <td class="right">Rs {{ money($rate->rate_per_kg) }}</td>
                    <td class="right">Rs {{ money($rate->rate_per_unit) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
