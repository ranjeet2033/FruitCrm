<div class="space-y-6">
    {{-- Hero Header --}}
    <div class="rounded-2xl bg-gradient-to-br from-emerald-800 via-emerald-700 to-teal-700 text-white p-5 sm:p-6 shadow-md flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="space-y-1.5">
            <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider bg-white/15 px-3 py-1 rounded-full">
                <span class="w-2 h-2 rounded-full bg-emerald-300"></span>
                <span>{{ $company?->localizedName() ?? __('app.app_name') }}</span>
                @if($branch)
                    <span>• {{ $branch->name }}</span>
                @endif
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                {{ __('app.welcome_back') }}, {{ auth()->user()->name }}
            </h1>
            <p class="text-emerald-50/90 text-sm sm:text-base">
                {{ __('app.dashboard_subtitle') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="rounded-xl bg-white/15 backdrop-blur px-3.5 py-2 text-sm">
                <div class="text-emerald-100 text-[11px] uppercase font-semibold">{{ __('app.today_date') }}</div>
                <div class="font-bold tabular-nums">{{ dmy(now()) }}</div>
            </div>
            @if($financialYear)
                <div class="rounded-xl bg-white/15 backdrop-blur px-3.5 py-2 text-sm">
                    <div class="text-emerald-100 text-[11px] uppercase font-semibold">{{ __('app.financial_year') }}</div>
                    <div class="font-bold">{{ $financialYear->name }}</div>
                </div>
            @endif
            <button type="button" wire:click="toggleDemoMode" class="min-h-[42px] px-3.5 py-2 rounded-xl bg-white/20 hover:bg-white/30 text-white text-sm font-bold transition no-print">
                {{ $demoMode ? '✓ ' : '' }}{{ __('ui_polish.demo_mode') }}
            </button>
            <x-mandi.print-button class="!bg-white !text-emerald-900 !border-white hover:!bg-emerald-50" />
        </div>
    </div>

    {{-- Demo Guided Tour Banner --}}
    @if ($demoMode)
        <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 p-4 flex flex-wrap items-center justify-between gap-3 no-print">
            <div class="font-bold text-amber-900 dark:text-amber-200 text-sm">{{ __('ui_polish.demo_tour_banner') }}</div>
            <div class="flex flex-wrap gap-2 text-xs font-bold">
                @can('inward.view')
                    <a href="{{ route('inward.challans.create') }}" class="px-3 py-1.5 rounded-lg bg-amber-200 text-amber-950 hover:bg-amber-300">1. Challan →</a>
                @endcan
                @can('sales.view')
                    <a href="{{ route('sales.pos') }}" class="px-3 py-1.5 rounded-lg bg-amber-200 text-amber-950 hover:bg-amber-300">2. Sale →</a>
                @endcan
                @can('patti.view')
                    <a href="/admin/patti-manager-page" class="px-3 py-1.5 rounded-lg bg-amber-200 text-amber-950 hover:bg-amber-300">3. Patti →</a>
                @endcan
                @can('collection.view')
                    <a href="{{ route('collection.receipt') }}" class="px-3 py-1.5 rounded-lg bg-amber-200 text-amber-950 hover:bg-amber-300">4. Collection</a>
                @endcan
            </div>
        </div>
    @endif

    {{-- 4 KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('app.kpi_today_inward') }}</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ weight($todayInwardKg, 3, true) }}</div>
                <div class="mt-1 text-xs font-semibold text-emerald-700 dark:text-emerald-400">{{ $todayChallanCount }} {{ __('menu.inward') }}</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-xl">🚛</div>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('app.kpi_today_sales') }}</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ money($todaySalesRs, true) }}</div>
                <div class="mt-1 text-xs font-semibold text-blue-700 dark:text-blue-400">{{ $todayBillCount }} Bills • {{ __('menu.collection') }}: {{ money($todayReceiptsRs, true) }}</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-blue-100 dark:bg-blue-950 text-blue-700 dark:text-blue-300 flex items-center justify-center text-xl">🧾</div>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('app.kpi_pending_ugrahi') }}</div>
                <div class="mt-2 text-2xl font-extrabold text-amber-700 dark:text-amber-400 tabular-nums">{{ money($pendingUgrahiRs, true) }}</div>
                <div class="mt-1 text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('menu.collection') }}</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-100 dark:bg-amber-950 text-amber-700 dark:text-amber-300 flex items-center justify-center text-xl">💰</div>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('app.kpi_crates_balance') }}</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ (int) $crateBalance }}</div>
                <div class="mt-1 text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('menu.crates') }}</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-violet-100 dark:bg-violet-950 text-violet-700 dark:text-violet-300 flex items-center justify-center text-xl">📦</div>
        </div>
    </div>

    {{-- Quick Actions (Max 2 Clicks) --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs no-print">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('app.quick_actions') }}</h2>
            <a href="{{ route('help') }}" class="text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:underline">❓ {{ __('ui_polish.help_title') }}</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach([\App\Enums\ModuleKey::INWARD, \App\Enums\ModuleKey::SALES, \App\Enums\ModuleKey::PATTI, \App\Enums\ModuleKey::COLLECTION, \App\Enums\ModuleKey::MASTERS, \App\Enums\ModuleKey::CRATES] as $quickModule)
                @can($quickModule->permission())
                    <a href="{{ $quickModule->url() }}"
                       class="flex items-center justify-between gap-2 min-h-[52px] px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 font-bold text-sm hover:border-emerald-500 hover:bg-emerald-50 dark:hover:bg-emerald-950/50 transition">
                        <span class="truncate">{{ __($quickModule->translationKey()) }}</span>
                        <span class="text-emerald-600 dark:text-emerald-400">→</span>
                    </a>
                @endcan
            @endforeach
        </div>
    </div>

    {{-- 2-Column Middle: 7-Day Sales Trend + Onboarding & Alerts --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- 7-Day Sales Chart --}}
        <div class="lg:col-span-7 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">7-Day Sales Trend ({{ __('app.currency_rs') }})</h2>
                <span class="text-xs text-slate-500 dark:text-slate-400">Last 7 days</span>
            </div>
            <div class="grid grid-cols-7 gap-2 items-end h-44 pt-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                @foreach ($salesTrend as $bar)
                    <div class="flex flex-col items-center justify-end h-full gap-1.5 group" title="{{ $bar['date'] }}: Rs {{ money($bar['total']) }}">
                        <div class="text-[10px] font-bold text-slate-500 dark:text-slate-400 tabular-nums opacity-0 group-hover:opacity-100 transition">
                            {{ $bar['total'] > 0 ? money($bar['total']) : '' }}
                        </div>
                        <div class="w-full max-w-[40px] rounded-t-lg bg-emerald-500/85 dark:bg-emerald-500 hover:bg-emerald-600 transition-all" style="height: {{ $bar['pct'] }}%"></div>
                        <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-400 tabular-nums">{{ $bar['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- First 10 Minutes Onboarding + Alerts --}}
        <div class="lg:col-span-5 space-y-4">
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs no-print">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('ui_polish.onboarding_title') }}</h2>
                    <span class="text-xs font-extrabold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">{{ $onboardingPercent }}%</span>
                </div>
                <div class="w-full h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden mb-3">
                    <div class="h-full bg-emerald-600 transition-all" style="width: {{ $onboardingPercent }}%"></div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach ($onboardingSteps as $step)
                        <a href="{{ $step['url'] }}" class="flex items-center gap-2 p-2 rounded-xl border {{ $step['done'] ? 'bg-emerald-50/60 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200' : 'bg-slate-50 dark:bg-slate-800/50 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300' }} text-xs font-semibold hover:border-emerald-500">
                            <span class="w-5 h-5 rounded-full flex-shrink-0 flex items-center justify-center text-[11px] font-bold {{ $step['done'] ? 'bg-emerald-600 text-white' : 'bg-slate-200 dark:bg-slate-700' }}">
                                {{ $step['done'] ? '✓' : '•' }}
                            </span>
                            <span class="truncate">{{ $step['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            @if ($ageingLotsCount > 0 || $expiringLicencesCount > 0)
                <div class="rounded-2xl border border-amber-200 dark:border-amber-800 bg-amber-50/70 dark:bg-amber-950/30 p-4 text-sm space-y-1">
                    <div class="font-bold text-amber-900 dark:text-amber-200">⚠️ Attention Needed</div>
                    @if ($ageingLotsCount > 0)
                        <div class="text-xs text-amber-800 dark:text-amber-300">• {{ $ageingLotsCount }} open lots are 4+ days old.</div>
                    @endif
                    @if ($expiringLicencesCount > 0)
                        <div class="text-xs text-amber-800 dark:text-amber-300">• {{ $expiringLicencesCount }} compliance licence(s) expiring within 30 days.</div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- Recent Activity Snapshots (Permission-Gated) --}}
    @if ($recentSales->isNotEmpty() || $recentChallans->isNotEmpty())
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            @can('sales.view')
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Recent Sales</h2>
                        <a href="{{ route('sales.index') }}" class="text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:underline">View all →</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="text-xs text-slate-500 border-b border-slate-100 dark:border-slate-800">
                                <tr><th class="py-2 text-left">Bill</th><th class="py-2 text-left">Party</th><th class="py-2 text-right">Total</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse ($recentSales as $rs)
                                    <tr>
                                        <td class="py-2 font-mono text-xs font-bold">{{ $rs->bill_no }}</td>
                                        <td class="py-2">{{ $rs->customer?->name ?? $rs->walk_in_name ?? 'Walk-in' }}</td>
                                        <td class="py-2 text-right font-bold tabular-nums">{{ money($rs->total, true) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="py-4 text-center text-slate-400">No sales yet</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endcan

            @can('inward.view')
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Recent Inward Challans</h2>
                        <a href="{{ route('inward.challans.index') }}" class="text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:underline">View all →</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="text-xs text-slate-500 border-b border-slate-100 dark:border-slate-800">
                                <tr><th class="py-2 text-left">Challan</th><th class="py-2 text-left">Vehicle</th><th class="py-2 text-right">Net Wt</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse ($recentChallans as $rc)
                                    <tr>
                                        <td class="py-2 font-mono text-xs font-bold">{{ $rc->challan_no }}</td>
                                        <td class="py-2">{{ $rc->vehicle?->number ?? '-' }}</td>
                                        <td class="py-2 text-right font-bold tabular-nums">{{ weight($rc->total_net_weight, 3, true) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="py-4 text-center text-slate-400">No challans yet</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endcan
        </div>
    @endif
</div>
