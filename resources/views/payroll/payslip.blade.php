<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('m17_m18.payslip_title') }}</title>
    <style>
        {!! $fontCss ?? '' !!}
        body { font-family: 'MandiDevanagari', 'MandiLatin', DejaVu Sans, sans-serif; font-size: 12px; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #94a3b8; padding: 6px; text-align: left; }
        .right { text-align: right; }
        .bold { font-weight: 700; }
    </style>
</head>
<body>
    <h3>{{ $run->company?->localizedName() ?? __('app.app_name') }}</h3>
    <div><strong>{{ __('m17_m18.payslip_title') }}:</strong> {{ $run->month }}/{{ $run->year }}</div>
    <div><strong>Employee:</strong> {{ $run->employee?->emp_code }} - {{ $run->employee?->name }} ({{ $run->employee?->designation }})</div>

    <table>
        <tr><td>Total Days / Present / Absent</td><td class="right">{{ $run->total_days }} / {{ $run->present_days }} / {{ $run->absent_days }}</td></tr>
        <tr><td>Gross Salary</td><td class="right">Rs. {{ money($run->gross_salary) }}</td></tr>
        <tr><td>(+) Bonus</td><td class="right">Rs. {{ money($run->bonus) }}</td></tr>
        <tr><td>(-) Deductions</td><td class="right">Rs. {{ money($run->deductions) }}</td></tr>
        <tr><td>(-) Advance Recovery</td><td class="right">Rs. {{ money($run->advance_recovery) }}</td></tr>
        <tr><th class="bold">Net Payable</th><th class="right bold">Rs. {{ money($run->net_salary) }}</th></tr>
    </table>
</body>
</html>
