<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Top Banner --}}
        <div class="rounded-2xl bg-gradient-to-r from-emerald-800 to-teal-700 text-white p-5 shadow flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-xs uppercase font-bold tracking-wider text-emerald-200">
                    {{ $company?->localizedName() ?? __('app.app_name') }}
                    @if ($financialYear) • FY {{ $financialYear->name }} @endif
                </div>
                <h2 class="text-2xl font-extrabold mt-0.5">{{ __('app.welcome_back') }}, {{ auth()->user()->name }}</h2>
                <p class="text-sm text-emerald-100 mt-0.5">{{ __('app.dashboard_subtitle') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-sm font-bold">← {{ __('menu.dashboard') }}</a>
                <a href="{{ route('sales.pos') }}" class="px-4 py-2 rounded-xl bg-white text-emerald-900 hover:bg-emerald-50 text-sm font-extrabold">+ {{ __('m06.quick_sale') }}</a>
            </div>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <a href="{{ route('inward.challans.index') }}" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs hover:border-emerald-500 transition">
                <div class="text-xs font-bold uppercase text-slate-500">{{ __('app.kpi_today_inward') }}</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ weight($todayInwardKg, 3, true) }}</div>
                <div class="mt-1 text-xs font-semibold text-emerald-700">{{ $todayChallans }} Challans Today →</div>
            </a>

            <a href="{{ route('sales.index') }}" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs hover:border-blue-500 transition">
                <div class="text-xs font-bold uppercase text-slate-500">{{ __('app.kpi_today_sales') }}</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ money($todayTotalSales, true) }}</div>
                <div class="mt-1 text-xs font-semibold text-blue-700">{{ $todayBills }} Bills • POS: {{ money($todayRetailSales, true) }} →</div>
            </a>

            <a href="/admin/ugrahi-dashboard-page" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs hover:border-amber-500 transition">
                <div class="text-xs font-bold uppercase text-slate-500">{{ __('app.kpi_pending_ugrahi') }}</div>
                <div class="mt-2 text-2xl font-extrabold text-amber-700 tabular-nums">{{ money($pendingUgrahi, true) }}</div>
                <div class="mt-1 text-xs font-semibold text-slate-500">Collected Today: {{ money($todayCollection, true) }} →</div>
            </a>

            <a href="/admin/patti-manager-page" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs hover:border-violet-500 transition">
                <div class="text-xs font-bold uppercase text-slate-500">Pending Pattis &amp; Crates</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ $unpaidPattis }} Pattis</div>
                <div class="mt-1 text-xs font-semibold text-violet-700">Crates Balance: {{ $crateBalance }} →</div>
            </a>
        </div>

        {{-- 7-Day Trend + System Health & Alerts --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-7 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold">7-Day Sales Trend ({{ __('app.currency_rs') }})</h3>
                    <a href="/admin/report-centre-page" class="text-xs font-bold text-emerald-700 hover:underline">Open Report Centre →</a>
                </div>
                <div class="grid grid-cols-7 gap-2 items-end h-40 pt-3 border-b border-slate-100 dark:border-slate-800 pb-2">
                    @foreach ($salesTrend as $bar)
                        <div class="flex flex-col items-center justify-end h-full gap-1 group" title="{{ $bar['date'] }}: Rs {{ money($bar['total']) }}">
                            <div class="w-full max-w-[38px] rounded-t-lg bg-emerald-500/85 hover:bg-emerald-600 transition-all" style="height: {{ $bar['pct'] }}%"></div>
                            <div class="text-[11px] font-semibold text-slate-500 tabular-nums">{{ $bar['label'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-3">
                <h3 class="text-base font-bold">System Health &amp; Alerts</h3>
                <div class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                    <a href="/admin/lot-management-page" class="py-2 flex items-center justify-between hover:text-emerald-700">
                        <span>Ageing Lots (4+ days)</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $ageingLots > 0 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">{{ $ageingLots }}</span>
                    </a>
                    <a href="/admin/gst-and-mandi-compliance-page" class="py-2 flex items-center justify-between hover:text-emerald-700">
                        <span>Licences Expiring (30d)</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $expiringLicences > 0 ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">{{ $expiringLicences }}</span>
                    </a>
                    <a href="/admin/messaging-center-page" class="py-2 flex items-center justify-between hover:text-emerald-700">
                        <span>Failed Messages</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $failedMessages > 0 ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">{{ $failedMessages }}</span>
                    </a>
                    <a href="/admin/settings-centre-page" class="py-2 flex items-center justify-between hover:text-emerald-700">
                        <span>Last Backup</span>
                        <span class="text-xs font-bold">{{ $lastBackup ? ucfirst($lastBackup->status) . ' (' . dmy($lastBackup->created_at) . ')' : 'Not run yet' }}</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- Connected Modules Hub --}}
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <h3 class="text-base font-bold">All Connected Modules</h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 text-sm font-semibold">
                @php
                    $moduleLinks = [
                        ['Parties', route('masters.parties')],
                        ['Items', '/admin/items'],
                        ['Inward Challans', route('inward.challans.index')],
                        ['Quick Sale', route('sales.pos')],
                        ['Retail POS', route('pos.index')],
                        ['Patti Manager', '/admin/patti-manager-page'],
                        ['Fast Receipt', route('collection.receipt')],
                        ['Lot & Stock', '/admin/lot-management-page'],
                        ['Crates', '/admin/crate-management-page'],
                        ['Vouchers', '/admin/voucher-entry-page'],
                        ['Expenses', '/admin/expense-manager-page'],
                        ['Staff & Payroll', '/admin/staff-and-labour-page'],
                        ['GST & Mandi Fee', '/admin/gst-and-mandi-compliance-page'],
                        ['Report Centre', '/admin/report-centre-page'],
                        ['Settings & Backup', '/admin/settings-centre-page'],
                    ];
                @endphp
                @foreach ($moduleLinks as [$label, $url])
                    <a href="{{ $url }}" class="px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-emerald-500 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 flex items-center justify-between">
                        <span class="truncate">{{ $label }}</span>
                        <span class="text-emerald-600">→</span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Recent Sales & Challans --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-base font-bold">Recent Sales</h3>
                    <a href="{{ route('sales.index') }}" class="text-xs font-bold text-emerald-700 hover:underline">View all →</a>
                </div>
                <table class="w-full text-sm">
                    <thead class="text-xs text-slate-500 border-b"><tr><th class="py-2 text-left">Bill</th><th class="py-2 text-left">Party</th><th class="py-2 text-right">Total</th></tr></thead>
                    <tbody class="divide-y">
                        @forelse ($recentSales as $rs)
                            <tr><td class="py-2 font-mono text-xs font-bold">{{ $rs->bill_no }}</td><td class="py-2">{{ $rs->customer?->name ?? $rs->walk_in_name ?? 'Walk-in' }}</td><td class="py-2 text-right font-bold">{{ money($rs->total, true) }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="py-4 text-center text-slate-400">No sales yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-base font-bold">Recent Inward Challans</h3>
                    <a href="{{ route('inward.challans.index') }}" class="text-xs font-bold text-emerald-700 hover:underline">View all →</a>
                </div>
                <table class="w-full text-sm">
                    <thead class="text-xs text-slate-500 border-b"><tr><th class="py-2 text-left">Challan</th><th class="py-2 text-left">Vehicle</th><th class="py-2 text-right">Net Wt</th></tr></thead>
                    <tbody class="divide-y">
                        @forelse ($recentChallans as $rc)
                            <tr><td class="py-2 font-mono text-xs font-bold">{{ $rc->challan_no }}</td><td class="py-2">{{ $rc->vehicle?->number ?? '-' }}</td><td class="py-2 text-right font-bold">{{ weight($rc->total_net_weight, 3, true) }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="py-4 text-center text-slate-400">No challans yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
