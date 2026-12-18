<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('m09_m25.daily_consolidated') }} - {{ $customer->name }}</title>
    <style>
        {!! $fontCss ?? '' !!}
        body { font-family: 'MandiDevanagari', 'MandiLatin', DejaVu Sans, system-ui, sans-serif; font-size: 12px; color: #0f172a; margin: 0; padding: 12px; }
        .sheet { max-width: 185mm; margin: 0 auto; border: 1px solid #cbd5e1; padding: 14px; }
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
        <div style="border-bottom:2px solid #0f172a;padding-bottom:6px;">
            <div class="bold" style="font-size:16px;">{{ $company?->localizedName() ?? __('app.app_name') }}</div>
            <div class="bold">{{ __('m09_m25.daily_consolidated') }} — {{ dmy($date) }}</div>
            <div>{{ __('m06.customer') }}: <strong>{{ $customer->code }} - {{ $customer->name }}</strong> ({{ $customer->mobile }})</div>
        </div>

        <table>
            <thead><tr><th>Bill No</th><th>Items</th><th class="right">Total</th><th class="right">Paid</th></tr></thead>
            <tbody>
                @foreach($sales as $s)
                    <tr>
                        <td class="bold">{{ $s->bill_no }}</td>
                        <td>{{ $s->lines->map(fn($l) => ($l->item?->name ?? '') . ' (' . number_format((float)$l->qty,0) . ')')->implode(', ') }}</td>
                        <td class="right">Rs. {{ money($s->total) }}</td>
                        <td class="right">Rs. {{ money($s->paid_amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table>
            <tr><td>{{ __('m09_m25.previous_balance') }}</td><td class="right">Rs. {{ money($prev_balance) }}</td></tr>
            <tr><td>{{ __('m09_m25.today_bill') }}</td><td class="right">Rs. {{ money($today_bill) }}</td></tr>
            <tr><td>{{ __('m09_m25.payments_received') }}</td><td class="right">Rs. {{ money($today_paid) }}</td></tr>
            <tr><td class="bold">{{ __('m09_m25.closing_balance') }}</td><td class="right bold">Rs. {{ money($closing_balance) }}</td></tr>
            <tr><td>{{ __('m06.crate_balance') }}</td><td class="right bold">{{ number_format((float)$crate_balance, 0) }}</td></tr>
        </table>

        <div style="margin-top:8px;font-size:11px;">
            <div><strong>{{ __('m09_m25.amount_in_words') }} (EN):</strong> {{ $wordsEn }}</div>
            <div><strong>शब्दों में (HI):</strong> {{ $wordsHi }}</div>
        </div>
    </div>
</body>
</html>
