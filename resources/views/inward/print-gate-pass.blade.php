<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('m04.gate_pass') }} - {{ $challan->challan_no }}</title>
    <style>
        body {
            font-family: system-ui, -apple-system, 'Noto Sans', 'Noto Sans Devanagari', sans-serif;
            color: #0f172a;
            margin: 0;
            padding: 12px;
            background: #f8fafc;
        }
        .sheet {
            background: #fff;
            margin: 0 auto;
            border: 1px solid #cbd5e1;
            padding: {{ $format === '80mm' ? '8px' : '16px' }};
            width: {{ $format === '80mm' ? '76mm' : '148mm' }};
            font-size: {{ $format === '80mm' ? '11px' : '13px' }};
        }
        .row { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
        .center { text-align: center; }
        .bold { font-weight: 700; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #94a3b8; padding: {{ $format === '80mm' ? '3px' : '5px' }}; text-align: left; }
        th { background: #f1f5f9; }
        .right { text-align: right; }
        .no-print { text-align: center; margin-bottom: 10px; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { border: none; width: {{ $format === '80mm' ? '76mm' : '100%' }}; }
            .no-print { display: none; }
            @page {
                size: {{ $format === '80mm' ? '80mm auto' : 'A5 portrait' }};
                margin: {{ $format === '80mm' ? '2mm' : '8mm' }};
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding:8px 16px;font-weight:700;cursor:pointer;">
            {{ __('app.print') }} ({{ strtoupper($format) }})
        </button>
    </div>

    <div class="sheet">
        <div class="row" style="border-bottom:2px solid #0f172a;padding-bottom:8px;">
            <div>
                <div class="bold" style="font-size:{{ $format === '80mm' ? '14px' : '17px' }};">
                    {{ $challan->company?->localizedName() ?? __('app.app_name') }}
                </div>
                <div>{{ $challan->company?->city }} {{ $challan->company?->mobile ? '• ' . $challan->company->mobile : '' }}</div>
                <div class="bold" style="margin-top:4px;">{{ __('m04.gate_pass') }}</div>
            </div>
            <div>{!! $qrSvg !!}</div>
        </div>

        <div class="row" style="margin-top:8px;">
            <div>
                <div><span class="bold">{{ __('m04.challan_no') }}:</span> {{ $challan->challan_no }}</div>
                <div><span class="bold">{{ __('m04.date') }}:</span> {{ dmy($challan->date) }} {{ $challan->time ? substr((string) $challan->time, 0, 5) : '' }}</div>
                <div><span class="bold">{{ __('m04.source_place') }}:</span> {{ $challan->source_place ?? '-' }}</div>
            </div>
            <div>
                <div><span class="bold">{{ __('m04.vehicle') }}:</span> {{ $challan->vehicle?->number ?? '-' }}</div>
                <div><span class="bold">{{ __('m04.driver_name') }}:</span> {{ $challan->driver_name ?? '-' }}</div>
                <div><span class="bold">{{ __('m04.freight_amount') }}:</span> Rs. {{ money($challan->freight_amount) }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>{{ __('m04.lot_no') }}</th>
                    <th>{{ __('m04.supplier') }}</th>
                    <th>{{ __('m04.item') }}</th>
                    <th class="right">{{ __('m04.qty_units') }}</th>
                    <th class="right">{{ __('m04.net_weight') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($challan->lines as $line)
                    <tr>
                        <td>{{ $line->lot?->lot_no ?? '-' }}</td>
                        <td>{{ $line->supplier?->localizedName() }}</td>
                        <td>{{ $line->item?->localizedName() }} @if($line->grade) ({{ $line->grade->name }}) @endif</td>
                        <td class="right">{{ number_format((float) $line->qty_units, 0) }}</td>
                        <td class="right">{{ weight($line->net_weight) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" class="right">{{ __('app.total') }}</th>
                    <th class="right">{{ number_format((float) $challan->total_crates, 0) }}</th>
                    <th class="right">{{ weight($challan->total_net_weight) }} kg</th>
                </tr>
            </tfoot>
        </table>

        @if($challan->crateEntries->isNotEmpty())
            <div style="margin-top:8px;">
                <span class="bold">{{ __('m04.crates_received_title') }}:</span>
                @foreach($challan->crateEntries as $ce)
                    {{ $ce->crateType?->name }}: {{ number_format((float) $ce->qty_received, 0) }}@if(!$loop->last), @endif
                @endforeach
            </div>
        @endif

        <div class="center" style="margin-top:12px;font-size:10px;color:#475569;">
            {{ $challan->challan_no }} • {{ __('app.app_name') }}
        </div>
    </div>
</body>
</html>
