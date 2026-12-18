<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $report->title() }}</title>
    <style>
        body { font-family: 'Noto Sans', 'Noto Sans Devanagari', sans-serif; font-size: 11px; color: #111; }
        h2 { margin: 0 0 4px 0; font-size: 15px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; }
        th { background: #f1f5f9; text-align: left; font-weight: 700; }
        .right { text-align: right; }
        tfoot td { font-weight: 700; background: #f8fafc; }
    </style>
</head>
<body>
    <h2>{{ $company?->name ?? 'Mandi ERP' }} — {{ $report->title() }}</h2>
    @if (! empty($filters['from_date']) || ! empty($filters['to_date']))
        <div>Period: {{ $filters['from_date'] ?? '-' }} to {{ $filters['to_date'] ?? '-' }}</div>
    @endif

    <table>
        <thead>
            <tr>
                @foreach ($columns as $col)
                    <th class="{{ ($col['align'] ?? '') === 'right' ? 'right' : '' }}">{{ $col['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    @foreach ($columns as $col)
                        @php $val = $row[$col['key']] ?? ''; @endphp
                        <td class="{{ ($col['align'] ?? '') === 'right' ? 'right' : '' }}">
                            @if (($col['type'] ?? '') === 'money' && $val !== '')
                                {{ money($val) }}
                            @elseif (($col['type'] ?? '') === 'weight' && $val !== '')
                                {{ weight($val) }}
                            @elseif (($col['type'] ?? '') === 'date' && $val !== '')
                                {{ dmy($val) }}
                            @else
                                {{ $val }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
        @if ($totals !== [])
            <tfoot>
                <tr>
                    @foreach ($columns as $idx => $col)
                        <td class="{{ ($col['align'] ?? '') === 'right' ? 'right' : '' }}">
                            @if ($idx === 0)
                                {{ __('m21.totals') }}
                            @elseif (isset($totals[$col['key']]))
                                {{ money($totals[$col['key']]) }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>
