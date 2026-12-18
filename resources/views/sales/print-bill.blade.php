<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $sale->bill_no }}</title>
    <style>
        {!! $fontCss ?? '' !!}
        body {
            font-family: 'MandiDevanagari', 'MandiLatin', DejaVu Sans, system-ui, sans-serif;
            color: #0f172a;
            margin: 0;
            padding: 8px;
            font-size: {{ $printFormat->font_size ?? ($format === '58mm' ? 10 : ($format === '80mm' ? 11 : 13)) }}px;
        }
        .sheet {
            position: relative;
            margin: 0 auto;
            border: {{ $format === 'dot_matrix' ? '1px dashed #334155' : '1px solid #cbd5e1' }};
            padding: {{ in_array($format, ['58mm', '80mm'], true) ? '6px' : '14px' }};
            width: {{ $format === '58mm' ? '54mm' : ($format === '80mm' ? '76mm' : ($format === 'a5' ? '142mm' : '188mm')) }};
        }
        .watermark {
            position: absolute;
            top: 38%;
            left: 12%;
            font-size: 26px;
            font-weight: 800;
            color: rgba(225, 29, 72, 0.22);
            transform: rotate(-22deg);
            pointer-events: none;
            border: 3px solid rgba(225, 29, 72, 0.22);
            padding: 4px 12px;
        }
        .bold { font-weight: 700; }
        .right { text-align: right; }
        .center { text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px {{ $format === 'dot_matrix' ? 'dashed' : 'solid' }} #94a3b8; padding: {{ in_array($format, ['58mm', '80mm'], true) ? '2px 3px' : '5px' }}; }
        th { background: {{ $format === 'dot_matrix' ? '#fff' : '#f1f5f9' }}; text-align: left; }
        .meta { display: table; width: 100%; border-bottom: 2px solid #0f172a; padding-bottom: 6px; }
        .meta-cell { display: table-cell; vertical-align: top; }
        @media print {
            .no-print { display: none; }
            .sheet { border: none; }
            @page { size: {{ $format === '58mm' ? '58mm auto' : ($format === '80mm' ? '80mm auto' : ($format === 'a5' ? 'A5 portrait' : 'A4 portrait')) }}; margin: 3mm; }
        }
    </style>
</head>
<body>
    @if(! $isPdf)
        <div class="no-print center" style="margin-bottom:8px;">
            <button onclick="window.print()" style="padding:8px 16px;font-weight:700;cursor:pointer;">{{ __('app.print') }} ({{ strtoupper($format) }})</button>
        </div>
    @endif

    <div class="sheet">
        @if($isDuplicate)
            <div class="watermark">{{ __('m09_m25.duplicate_watermark') }}</div>
        @endif

        <div class="meta">
            <div class="meta-cell">
                <div class="bold" style="font-size:15px;">{{ $sale->company?->localizedName() ?? __('app.app_name') }}</div>
                @if($sale->company?->gstin) <div>GSTIN: {{ $sale->company->gstin }}</div> @endif
                @if($sale->company?->mandi_licence_no) <div>Licence: {{ $sale->company->mandi_licence_no }}</div> @endif
                <div>{{ __('m06.bill_no') }}: <strong>{{ $sale->bill_no }}</strong> | {{ dmy($sale->date) }}</div>
                <div>{{ __('m06.customer') }}: <strong>{{ $sale->customer?->localizedName() ?? $sale->walk_in_name ?? 'Cash' }}</strong></div>
            </div>
            @if(! $isPdf)
                <div class="meta-cell right">{!! $qrSvg !!}</div>
            @endif
        </div>

        <table>
            <thead>
                <tr>
                    <th>{{ __('m06.item') }}</th>
                    <th class="right">{{ __('m06.qty') }}</th>
                    <th class="right">{{ __('m06.weight') }}</th>
                    <th class="right">{{ __('m06.rate') }}</th>
                    <th class="right">{{ __('m06.amount') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sale->lines as $l)
                    <tr>
                        <td>{{ $l->item?->name }} @if($l->item?->name_hindi) ({{ $l->item->name_hindi }}) @endif @if($l->is_return) [RET] @endif</td>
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
                <tr><th colspan="4" class="right">{{ __('m09_m25.today_bill') }}</th><th class="right">Rs. {{ money($sale->total) }}</th></tr>
            </tfoot>
        </table>

        <table style="margin-top:6px;">
            <tr><td>{{ __('m09_m25.previous_balance') }}</td><td class="right">Rs. {{ money($balances['prev_balance']) }}</td></tr>
            <tr><td>{{ __('m09_m25.payments_received') }}</td><td class="right">Rs. {{ money($balances['paid_amount']) }}</td></tr>
            <tr><td class="bold">{{ __('m09_m25.closing_balance') }}</td><td class="right bold">Rs. {{ money($balances['closing_balance']) }}</td></tr>
            @if($sale->customer_id)
                <tr><td>{{ __('m06.crate_balance') }}</td><td class="right bold">{{ number_format((float)$balances['crate_balance'], 0) }}</td></tr>
            @endif
        </table>

        <div style="margin-top:6px;font-size:11px;">
            <div><strong>{{ __('m09_m25.amount_in_words') }} (EN):</strong> {{ $wordsEn }}</div>
            <div><strong>शब्दों में (HI):</strong> {{ $wordsHi }}</div>
        </div>

        @if(! $isPdf && ($printFormat->visible_fields['show_upi_qr'] ?? true))
            <div class="center" style="margin-top:8px;">
                <div>{!! $upiQrSvg !!}</div>
                <div style="font-size:10px;">{{ __('m09_m25.upi_scan_pay') }}</div>
            </div>
        @endif

        @if($printFormat->footer_text)
            <div class="center" style="margin-top:6px;font-size:10px;color:#475569;">{{ $printFormat->footer_text }}</div>
        @endif
    </div>
</body>
</html>
