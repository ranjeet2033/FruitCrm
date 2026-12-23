@php
    $sevenDayTotal = collect($salesTrend)->sum('total');
@endphp

<div class="space-y-4 sm:space-y-6">
    {{-- Admin Panel Top Welcome & Action Bar --}}
    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 p-4 sm:p-6 shadow-xs flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
        <div class="flex items-start gap-3 sm:gap-4 min-w-0">
            <div class="hidden sm:flex w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-700 text-white items-center justify-center font-extrabold text-xl shadow-sm shrink-0">
                {{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'A', 0, 1)) }}
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 font-bold max-w-full truncate">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                        <span class="truncate">{{ $company?->localizedName() ?? __('app.app_name') }}</span>
                    </span>
                    @if($branch)
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800">{{ $branch->name }}</span>
                    @endif
                    @if($financialYear)
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800">FY {{ $financialYear->name }}</span>
                    @endif
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 tabular-nums">{{ dmy(now()) }}</span>
                </div>
                <h1 class="mt-2 text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white truncate">
                    {{ __('app.welcome_back') }}, {{ auth()->user()->name }}
                </h1>
                <p class="mt-0.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    {{ __('app.dashboard_subtitle') }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 shrink-0 no-print">
            @can('inward.view')
                <a href="{{ route('inward.challans.create') }}" class="inline-flex items-center justify-center gap-1.5 min-h-[42px] px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-slate-800 dark:hover:bg-slate-700 text-white text-xs font-bold shadow-xs transition text-center">
                    <span>+ {{ __('m04.challan_entry') }}</span>
                </a>
            @endcan
            @can('sales.view')
                <a href="{{ route('sales.pos') }}" class="inline-flex items-center justify-center gap-1.5 min-h-[42px] px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition text-center">
                    <span>+ {{ __('m06.quick_sale') }}</span>
                </a>
            @endcan
            @can('collection.view')
                <a href="{{ route('collection.receipt') }}" class="inline-flex items-center justify-center gap-1.5 min-h-[42px] px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-xs transition text-center">
                    <span>+ {{ __('m11.fast_receipt') }}</span>
                </a>
            @endcan
            <button type="button" wire:click="toggleDemoMode" class="inline-flex items-center justify-center min-h-[42px] px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                {{ $demoMode ? '✓ ' : '' }}{{ __('ui_polish.demo_mode') }}
            </button>
            <div class="col-span-2 sm:col-span-1 flex justify-stretch sm:justify-start">
                <x-mandi.print-button class="w-full sm:w-auto justify-center" />
            </div>
        </div>
    </div>

    {{-- Demo Guided Tour Banner --}}
    @if ($demoMode)
        <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 no-print">
            <div class="font-bold text-amber-900 dark:text-amber-200 text-sm">{{ __('ui_polish.demo_tour_banner') }}</div>
            <div class="flex flex-wrap gap-2 text-xs font-bold">
                @can('inward.view')
                    <a href="{{ route('inward.challans.create') }}" class="px-3 py-1.5 rounded-lg bg-amber-200 text-amber-950 hover:bg-amber-300">1. Challan →</a>
                @endcan
                @can('sales.view')
                    <a href="{{ route('sales.pos') }}" class="px-3 py-1.5 rounded-lg bg-amber-200 text-amber-950 hover:bg-amber-300">2. Sale →</a>
                @endcan
                @can('patti.view')
                    <a href="{{ route('patti.manager') }}" class="px-3 py-1.5 rounded-lg bg-amber-200 text-amber-950 hover:bg-amber-300">3. Patti →</a>
                @endcan
                @can('collection.view')
                    <a href="{{ route('collection.receipt') }}" class="px-3 py-1.5 rounded-lg bg-amber-200 text-amber-950 hover:bg-amber-300">4. Collection</a>
                @endcan
            </div>
        </div>
    @endif

    {{-- Primary 4 KPI Stat Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
        <a href="{{ route('inward.challans.index') }}" class="group rounded-2xl border border-slate-200/90 dark:border-slate-800 border-l-4 border-l-emerald-500 bg-white dark:bg-slate-900 p-4 sm:p-5 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 truncate">{{ __('app.kpi_today_inward') }}</div>
                <div class="mt-2 text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums truncate">{{ weight($todayInwardKg, 3, true) }}</div>
                <div class="mt-1 text-xs font-semibold text-emerald-700 dark:text-emerald-400 truncate">{{ $todayChallanCount }} {{ __('menu.inward') }}</div>
            </div>
            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/70 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                </svg>
            </div>
        </a>

        <a href="{{ route('sales.index') }}" class="group rounded-2xl border border-slate-200/90 dark:border-slate-800 border-l-4 border-l-sky-500 bg-white dark:bg-slate-900 p-4 sm:p-5 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 truncate">{{ __('app.kpi_today_sales') }}</div>
                <div class="mt-2 text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums truncate">{{ money($todaySalesRs, true) }}</div>
                <div class="mt-1 text-xs font-semibold text-sky-700 dark:text-sky-400 truncate">{{ $todayBillCount }} Bills • {{ money($todayReceiptsRs, true) }}</div>
            </div>
            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-sky-50 dark:bg-sky-950/70 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/>
                </svg>
            </div>
        </a>

        <a href="{{ route('collection.dashboard') }}" class="group rounded-2xl border border-slate-200/90 dark:border-slate-800 border-l-4 border-l-amber-500 bg-white dark:bg-slate-900 p-4 sm:p-5 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 truncate">{{ __('app.kpi_pending_ugrahi') }}</div>
                <div class="mt-2 text-xl sm:text-2xl font-extrabold text-amber-600 dark:text-amber-400 tabular-nums truncate">{{ money($pendingUgrahiRs, true) }}</div>
                <div class="mt-1 text-xs font-semibold text-slate-500 dark:text-slate-400 truncate">{{ __('menu.collection') }}</div>
            </div>
            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-amber-50 dark:bg-amber-950/70 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
            </div>
        </a>

        <a href="{{ route('crates.manager') }}" class="group rounded-2xl border border-slate-200/90 dark:border-slate-800 border-l-4 border-l-violet-500 bg-white dark:bg-slate-900 p-4 sm:p-5 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 truncate">{{ __('app.kpi_crates_balance') }}</div>
                <div class="mt-2 text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums truncate">{{ (int) $crateBalance }}</div>
                <div class="mt-1 text-xs font-semibold text-violet-600 dark:text-violet-400 truncate">{{ __('menu.crates') }}</div>
            </div>
            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-violet-50 dark:bg-violet-950/70 text-violet-600 dark:text-violet-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                </svg>
            </div>
        </a>
    </div>

    {{-- Secondary Entity Overview Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ route('masters.parties') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-3.5 sm:px-4 py-3 flex items-center justify-between gap-2 hover:border-emerald-400 transition">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase text-slate-400 truncate">{{ __('m03.parties') }}</div>
                <div class="text-lg font-extrabold text-slate-900 dark:text-white tabular-nums">{{ $totalParties }}</div>
            </div>
            <span class="text-xs font-semibold text-emerald-600 shrink-0">View →</span>
        </a>
        <a href="{{ route('masters.items') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-3.5 sm:px-4 py-3 flex items-center justify-between gap-2 hover:border-sky-400 transition">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase text-slate-400 truncate">{{ __('m03.items') }}</div>
                <div class="text-lg font-extrabold text-slate-900 dark:text-white tabular-nums">{{ $totalItems }}</div>
            </div>
            <span class="text-xs font-semibold text-sky-600 shrink-0">View →</span>
        </a>
        <a href="{{ route('stock.lots') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-3.5 sm:px-4 py-3 flex items-center justify-between gap-2 hover:border-amber-400 transition">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase text-slate-400 truncate">Open Stock Lots</div>
                <div class="text-lg font-extrabold text-slate-900 dark:text-white tabular-nums">{{ $openLotsCount }}</div>
            </div>
            <span class="text-xs font-semibold text-amber-600 shrink-0">Manage →</span>
        </a>
        <a href="{{ route('patti.manager') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-3.5 sm:px-4 py-3 flex items-center justify-between gap-2 hover:border-violet-400 transition">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase text-slate-400 truncate">Pending Pattis</div>
                <div class="text-lg font-extrabold text-slate-900 dark:text-white tabular-nums">{{ $pendingPattisCount }}</div>
            </div>
            <span class="text-xs font-semibold text-violet-600 shrink-0">Open →</span>
        </a>
    </div>

    {{-- Module Quick-Access Directory --}}
    <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-5 shadow-xs no-print">
        <div class="flex items-center justify-between gap-2 mb-3">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('app.quick_actions') }}</h2>
            <a href="{{ route('help') }}" class="text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:underline shrink-0">{{ __('ui_polish.help_title') }} →</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-2.5 sm:gap-3">
            @foreach([\App\Enums\ModuleKey::INWARD, \App\Enums\ModuleKey::SALES, \App\Enums\ModuleKey::PATTI, \App\Enums\ModuleKey::COLLECTION, \App\Enums\ModuleKey::MASTERS, \App\Enums\ModuleKey::CRATES] as $quickModule)
                @can($quickModule->permission())
                    <a href="{{ $quickModule->url() }}"
                       class="flex items-center justify-between gap-2 min-h-[48px] px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/80 dark:border-slate-700 text-slate-800 dark:text-slate-100 font-bold text-xs sm:text-sm hover:border-emerald-500 hover:bg-emerald-50/70 dark:hover:bg-emerald-950/50 transition">
                        <span class="truncate">{{ __($quickModule->translationKey()) }}</span>
                        <span class="text-emerald-600 dark:text-emerald-400 shrink-0">→</span>
                    </a>
                @endcan
            @endforeach
        </div>
    </div>

    {{-- 2-Column Middle: 7-Day Sales Trend + Onboarding & Alerts --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5">
        {{-- 7-Day Sales Chart --}}
        <div class="lg:col-span-7 rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-5 shadow-xs flex flex-col justify-between">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">7-Day Sales Trend ({{ __('app.currency_rs') }})</h2>
                    <p class="text-xs text-slate-400">Daily active bill totals</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-extrabold px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 tabular-nums">
                        Total: {{ money($sevenDayTotal, true) }}
                    </span>
                    <span class="hidden sm:inline-block text-xs font-semibold px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">Last 7 days</span>
                </div>
            </div>
            <div class="grid grid-cols-7 gap-1 sm:gap-3 pt-2 border-b border-slate-100 dark:border-slate-800 pb-2">
                @foreach ($salesTrend as $bar)
                    <div class="flex flex-col items-center gap-1 group min-w-0" title="{{ $bar['date'] }}: Rs {{ money($bar['total']) }}">
                        <div class="h-4 text-[10px] font-bold text-slate-500 dark:text-slate-400 tabular-nums opacity-0 group-hover:opacity-100 transition truncate max-w-full">
                            {{ $bar['total'] > 0 ? money($bar['total']) : '0' }}
                        </div>
                        <div class="w-full h-32 sm:h-36 bg-slate-50 dark:bg-slate-800/50 rounded-lg flex items-end justify-center p-0.5 sm:p-1">
                            <div class="w-full max-w-[36px] rounded-t-md {{ $bar['total'] > 0 ? 'bg-gradient-to-t from-emerald-600 to-teal-400' : 'bg-slate-200 dark:bg-slate-700' }} transition-all" style="height: {{ $bar['pct'] }}%"></div>
                        </div>
                        <div class="text-[10px] sm:text-[11px] font-semibold text-slate-600 dark:text-slate-400 tabular-nums">{{ $bar['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- First 10 Minutes Onboarding + Alerts --}}
        <div class="lg:col-span-5 space-y-4">
            <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-5 shadow-xs no-print">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('ui_polish.onboarding_title') }}</h2>
                    <span class="text-xs font-extrabold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 shrink-0">{{ $onboardingPercent }}%</span>
                </div>
                <div class="w-full h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden mb-3">
                    <div class="h-full bg-emerald-600 transition-all" style="width: {{ $onboardingPercent }}%"></div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach ($onboardingSteps as $step)
                        <a href="{{ $step['url'] }}" class="flex items-center gap-2 p-2.5 rounded-xl border {{ $step['done'] ? 'bg-emerald-50/60 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200' : 'bg-slate-50 dark:bg-slate-800/50 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300' }} text-xs font-semibold hover:border-emerald-500 transition min-w-0">
                            <span class="w-5 h-5 rounded-full flex-shrink-0 flex items-center justify-center text-[11px] font-bold {{ $step['done'] ? 'bg-emerald-600 text-white' : 'bg-slate-200 dark:bg-slate-700' }}">
                                {{ $step['done'] ? '✓' : '•' }}
                            </span>
                            <span class="truncate">{{ $step['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            @if ($ageingLotsCount > 0 || $expiringLicencesCount > 0)
                <div class="rounded-2xl border border-amber-200 dark:border-amber-800 bg-amber-50/80 dark:bg-amber-950/30 p-4 text-sm space-y-1">
                    <div class="font-bold text-amber-900 dark:text-amber-200">Attention Needed</div>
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
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5">
            @can('sales.view')
                <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-5 shadow-xs">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Recent Sales</h2>
                        <a href="{{ route('sales.index') }}" class="text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:underline">View all →</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[380px] text-sm">
                            <thead class="text-xs text-slate-500 border-b border-slate-100 dark:border-slate-800">
                                <tr><th class="py-2 text-left">Bill</th><th class="py-2 text-left">Party</th><th class="py-2 text-right">Total</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse ($recentSales as $rs)
                                    <tr>
                                        <td class="py-2.5 pr-3 font-mono text-xs font-bold whitespace-nowrap">{{ $rs->bill_no }}</td>
                                        <td class="py-2.5 pr-3 truncate max-w-[180px]">{{ $rs->customer?->name ?? $rs->walk_in_name ?? 'Walk-in' }}</td>
                                        <td class="py-2.5 text-right font-bold tabular-nums whitespace-nowrap">{{ money($rs->total, true) }}</td>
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
                <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-5 shadow-xs">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Recent Inward Challans</h2>
                        <a href="{{ route('inward.challans.index') }}" class="text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:underline">View all →</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[380px] text-sm">
                            <thead class="text-xs text-slate-500 border-b border-slate-100 dark:border-slate-800">
                                <tr><th class="py-2 text-left">Challan</th><th class="py-2 text-left">Vehicle</th><th class="py-2 text-right">Net Wt</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse ($recentChallans as $rc)
                                    <tr>
                                        <td class="py-2.5 pr-3 font-mono text-xs font-bold whitespace-nowrap">{{ $rc->challan_no }}</td>
                                        <td class="py-2.5 pr-3 truncate max-w-[180px]">{{ $rc->vehicle?->number ?? '-' }}</td>
                                        <td class="py-2.5 text-right font-bold tabular-nums whitespace-nowrap">{{ weight($rc->total_net_weight, 3, true) }}</td>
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
