<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $patti->patti_no }}</title>
    <style>
        body { font-family: DejaVu Sans, system-ui, sans-serif; font-size: 12px; color: #0f172a; margin: 0; padding: 12px; }
        .sheet { max-width: {{ $format === '80mm' ? '76mm' : '190mm' }}; margin: 0 auto; border: 1px solid #cbd5e1; padding: 14px; }
        .row { display: flex; justify-content: space-between; gap: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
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
        </div>
    @endif
    <div class="sheet">
        <div class="row" style="border-bottom:2px solid #0f172a;padding-bottom:8px;">
            <div>
                <div class="bold" style="font-size:16px;">{{ $patti->company?->localizedName() ?? __('app.app_name') }}</div>
                <div class="bold">{{ $format === 'nakal' ? 'NAKAL / नकल' : ($format === '10day' ? '10-Day Supplier Ledger / 10-दिन खाता' : 'SALE PATTI / बिक्री पट्टी') }}</div>
                <div>Patti No / पट्टी नं.: <strong>{{ $patti->patti_no }} (v{{ $patti->version }})</strong> | Date / दिनांक: {{ dmy($patti->patti_date) }}</div>
                <div>Supplier / किसान: <strong>{{ $patti->supplier?->name }}</strong> ({{ $patti->supplier?->mobile }})</div>
                <div>Crate Balance / क्रेट शेष: <strong>{{ number_format($crateBalance, 0) }}</strong></div>
            </div>
            @if(! $isPdf)
                <div>{!! $qrSvg !!}</div>
            @endif
        </div>

        @if($format === '10day')
            <table>
                <thead><tr><th>Patti No</th><th>Date</th><th class="right">Gross</th><th class="right">Net Payable</th><th class="right">Paid</th></tr></thead>
                <tbody>
                    @foreach($tenDayLedger as $row)
                        <tr><td>{{ $row->patti_no }}</td><td>{{ dmy($row->patti_date) }}</td><td class="right">{{ money($row->gross_amount) }}</td><td class="right">{{ money($row->net_payable) }}</td><td class="right">{{ money($row->paid_amount) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <table>
                <thead><tr><th>Item / माल</th><th class="right">Qty / नग</th><th class="right">Weight / वजन (kg)</th><th class="right">Rate / भाव</th><th class="right">Amount / रकम</th></tr></thead>
                <tbody>
                    @foreach($patti->lines as $l)
                        <tr>
                            <td>{{ $l->item?->name }} {{ $l->item?->name_hindi ? '/ ' . $l->item->name_hindi : '' }}</td>
                            <td class="right">{{ number_format((float)$l->qty, 0) }}</td>
                            <td class="right">{{ weight($l->weight) }}</td>
                            <td class="right">{{ money($l->rate) }}</td>
                            <td class="right">{{ money($l->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr><th colspan="4" class="right">Gross Total / कुल बिक्री</th><th class="right">Rs. {{ money($patti->gross_amount) }}</th></tr>
                    @foreach($patti->charges as $c)
                        <tr><td colspan="4" class="right">(-) {{ $c->name }}</td><td class="right">{{ money($c->amount) }}</td></tr>
                    @endforeach
                    @if((float)$patti->advance_adjusted > 0)
                        <tr><td colspan="4" class="right">(-) Advance Adjusted / अग्रिम</td><td class="right">{{ money($patti->advance_adjusted) }}</td></tr>
                    @endif
                    @if((float)$patti->other_deductions > 0)
                        <tr><td colspan="4" class="right">(-) Other Deductions / अन्य कटौती</td><td class="right">{{ money($patti->other_deductions) }}</td></tr>
                    @endif
                    <tr><th colspan="4" class="right">Net Payable / शुद्ध देय</th><th class="right">Rs. {{ money($patti->net_payable) }}</th></tr>
                </tfoot>
            </table>
        @endif
    </div>
</body>
</html>
