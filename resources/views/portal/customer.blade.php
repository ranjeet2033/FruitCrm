<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('m24.customer_portal') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 p-4">
    <div class="max-w-3xl mx-auto space-y-4">
        <div class="bg-white rounded-xl p-4 flex justify-between items-center shadow-sm">
            <div>
                <div class="text-xs text-slate-500">{{ __('m24.customer_portal') }}</div>
                <h1 class="text-xl font-bold">{{ $customer->name }}</h1>
                <div class="text-sm text-emerald-700 font-bold">Outstanding: Rs {{ money($snapshot['outstanding'] ?? 0) }} | Crates: {{ $crateBalance }}</div>
            </div>
            <form method="POST" action="{{ route('portal.logout') }}">@csrf<button class="px-3 py-1.5 rounded-lg bg-slate-200 text-sm font-bold">Logout</button></form>
        </div>

        <div class="bg-white rounded-xl p-4 shadow-sm">
            <h2 class="font-bold mb-2">Recent Bills</h2>
            <table class="w-full text-sm">
                <thead class="bg-slate-50"><tr><th class="p-2 text-left">Bill No</th><th class="p-2 text-left">Date</th><th class="p-2 text-right">Total</th></tr></thead>
                <tbody class="divide-y">
                    @foreach ($bills as $b)
                        <tr><td class="p-2">{{ $b->bill_no }}</td><td class="p-2">{{ dmy($b->date) }}</td><td class="p-2 text-right">Rs {{ money($b->total) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
