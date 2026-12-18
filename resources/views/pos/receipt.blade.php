<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $sale->bill_no }}</title>
    <style>
        body {
            font-family: 'Noto Sans', 'Noto Sans Devanagari', sans-serif;
            margin: 0 auto;
            padding: 8px;
            color: #111;
            width: {{ $format === '58mm' ? '58mm' : ($format === '80mm' ? '80mm' : '190mm') }};
            font-size: {{ $format === '58mm' ? '11px' : '12px' }};
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: 700; }
        .hr { border-top: 1px dashed #444; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 3px 2px; vertical-align: top; }
        th { border-bottom: 1px dashed #444; text-align: left; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print" style="margin-bottom:8px;">
        <button onclick="window.print()">Print</button>
    </div>

    <div class="center">
        <div class="bold" style="font-size:15px;">{{ $company?->name ?? 'Mandi ERP' }}</div>
        @if ($company?->address)
            <div>{{ $company->address }}, {{ $company->city }}</div>
        @endif
        @if ($format === 'gst' && $company?->gstin)
            <div class="bold">GSTIN: {{ $company->gstin }}</div>
        @endif
        <div class="bold" style="margin-top:4px;">
            {{ $format === 'gst' ? __('m15.gst_invoice') : __('m15.retail_receipt') }}
        </div>
    </div>

    <div class="hr"></div>
    <div>
        <div><span class="bold">Bill:</span> {{ $sale->bill_no }} | <span class="bold">Date:</span> {{ dmy($sale->date) }}</div>
        <div><span class="bold">{{ __('m15.customer') }}:</span> {{ $sale->customer?->display_name ?? $sale->walk_in_name ?? __('m15.walk_in_customer') }}</div>
    </div>
    <div class="hr"></div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th class="right">Wt/Qty</th>
                <th class="right">Rate</th>
                <th class="right">Amt</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->lines as $line)
                <tr>
                    <td>{{ $line->item?->name }}</td>
                    <td class="right">{{ (float)$line->weight > 0 ? weight($line->weight) : (float)$line->qty }}</td>
                    <td class="right">{{ money($line->rate) }}</td>
                    <td class="right">{{ money($line->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="hr"></div>
    <table>
        <tr><td>{{ __('m15.sub_total') }}</td><td class="right">{{ money($sale->sub_total) }}</td></tr>
        @if ((float)$sale->item_discount_total + (float)$sale->bill_discount > 0)
            <tr><td>{{ __('m15.discount') }}</td><td class="right">-{{ money((float)$sale->item_discount_total + (float)$sale->bill_discount) }}</td></tr>
        @endif
        @if ((float)$sale->gst_amount > 0)
            <tr><td>{{ __('m15.gst') }}</td><td class="right">{{ money($sale->gst_amount) }}</td></tr>
        @endif
        <tr class="bold" style="font-size:14px;">
            <td>{{ __('m15.grand_total') }}</td>
            <td class="right">Rs {{ money($sale->total) }}</td>
        </tr>
    </table>

    <div class="hr"></div>
    <div style="font-size:11px;">
        @if ((float)$sale->cash_paid > 0) Cash: Rs {{ money($sale->cash_paid) }} | @endif
        @if ((float)$sale->upi_paid > 0) UPI: Rs {{ money($sale->upi_paid) }} | @endif
        @if ((float)$sale->card_paid > 0) Card: Rs {{ money($sale->card_paid) }} | @endif
        @if ((float)$sale->credit_amount > 0) Credit: Rs {{ money($sale->credit_amount) }} | @endif
        @if ((float)$sale->change_returned > 0) Change: Rs {{ money($sale->change_returned) }} @endif
    </div>

    @if ($upiQr)
        <div class="center" style="margin-top:8px;">
            {!! $upiQr !!}
            <div style="font-size:10px;">{{ __('m15.upi_qr') }}</div>
        </div>
    @endif
</body>
</html>
