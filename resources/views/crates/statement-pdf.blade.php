<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('m10.statement_title') }} - {{ $party->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111827; }
        h2 { margin: 0 0 4px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #9ca3af; padding: 6px; text-align: left; }
        th { background: #f3f4f6; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <h2>{{ __('m10.statement_title') }}</h2>
    <div><strong>{{ __('m10.party') }}:</strong> {{ $party->code }} - {{ $party->name }} ({{ $party->mobile }})</div>
    <div><strong>{{ __('m10.running_balance') }}:</strong> {{ number_format($balance, 0) }} crates</div>

    <table>
        <thead>
            <tr>
                <th>{{ __('m04.date') }}</th>
                <th>{{ __('app.type') }}</th>
                <th>{{ __('m10.crate_type') }}</th>
                <th class="right">{{ __('m10.issue_out') }}</th>
                <th class="right">{{ __('m10.receive_in') }}</th>
                <th class="right">{{ __('m10.running_balance') }}</th>
                <th>{{ __('m10.remarks') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($ledger as $row)
                <tr>
                    <td>{{ dmy($row['date']) }}</td>
                    <td>{{ $row['type'] }}</td>
                    <td>{{ $row['crate_type'] }}</td>
                    <td class="right">{{ number_format((float)$row['issued'], 0) }}</td>
                    <td class="right">{{ number_format((float)$row['received'], 0) }}</td>
                    <td class="right"><strong>{{ number_format((float)$row['balance'], 0) }}</strong></td>
                    <td>{{ $row['remarks'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
