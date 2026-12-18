<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $sale->bill_no }}</title>
    <style>
        body { font-family: system-ui, -apple-system, 'Noto Sans', 'Noto Sans Devanagari', sans-serif; color: #0f172a; margin: 0; padding: 10px; }
        .sheet { margin: 0 auto; border: 1px solid #cbd5e1; padding: {{ $format === '80mm' ? '8px' : '16px' }}; width: {{ $format === '80mm' ? '76mm' : '148mm' }}; font-size: {{ $format === '80mm' ? '11px' : '13px' }}; }
        .row { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
        .bold { font-weight: 700; }
        .right { text-align: right; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #94a3b8; padding: {{ $format === '80mm' ? '3px' : '5px' }}; }
        @media print { .no-print { display: none; } .sheet { border: none; } @page { size: {{ $format === '80mm' ? '80mm auto' : 'A5 portrait' }}; margin: 4mm; } }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:center;margin-bottom:8px;">
        <button onclick="window.print()" style="padding:8px 16px;font-weight:700;">{{ __('app.print') }} ({{ strtoupper($format) }})</button>
    </div>
    <div class="sheet">
        <div class="row" style="border-bottom:2px solid #0f172a;padding-bottom:6px;">
            <div>
                <div class="bold" style="font-size:15px;">{{ $sale->company?->localizedName() ?? __('app.app_name') }}</div>
                <div>{{ __('m06.bill_no') }}: <strong>{{ $sale->bill_no }}</strong> | {{ dmy($sale->date) }}</div>
                <div>{{ __('m06.customer') }}: {{ $sale->customer?->localizedName() ?? $sale->walk_in_name ?? 'Cash' }}</div>
                @if($sale->customer_id)
                    <div>{{ __('m06.crate_balance') }}: <strong>{{ number_format(app(\App\Services\CrateService::class)->getPartyCrateBalance($sale->customer_id, $sale->company_id), 0) }}</strong></div>
                @endif
            </div>
            <div>{!! $qrSvg !!}</div>
        </div>
        <table>
            <thead>
                <tr><th>{{ __('m06.item') }}</th><th class="right">{{ __('m06.qty') }}</th><th class="right">{{ __('m06.weight') }}</th><th class="right">{{ __('m06.rate') }}</th><th class="right">{{ __('m06.amount') }}</th></tr>
            </thead>
            <tbody>
                @foreach($sale->lines as $l)
                    <tr>
                        <td>{{ $l->item?->localizedName() }} @if($l->is_return) (RET) @endif</td>
                        <td class="right">{{ number_format((float)$l->qty, 0) }}</td>
                        <td class="right">{{ weight($l->weight) }}</td>
                        <td class="right">{{ money($l->rate) }}</td>
                        <td class="right">{{ money($l->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                @foreach($sale->charges as $c)
                    <tr><td colspan="4" class="right">{{ $c->charge?->localizedName() }}</td><td class="right">{{ money($c->amount) }}</td></tr>
                @endforeach
                <tr><th colspan="4" class="right">{{ __('m06.grand_total') }}</th><th class="right">Rs. {{ money($sale->total) }}</th></tr>
            </tfoot>
        </table>
    </div>
</body>
</html>
