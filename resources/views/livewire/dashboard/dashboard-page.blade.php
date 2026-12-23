@php
    $sevenDayTotal = collect($salesTrend)->sum('total');
    $sevenDayAvg = $sevenDayTotal / 7;
    $roleLabel = auth()->user()?->roles->first()?->name ?? 'User';
@endphp

<div class="space-y-5 sm:space-y-6">
    {{-- Top Admin Welcome & Action Header --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 via-slate-800 to-emerald-950 text-white p-5 sm:p-6 shadow-md">
        <div class="absolute -right-12 -top-12 w-48 h-48 rounded-full bg-emerald-500/10 blur-2xl pointer-events-none"></div>
        <div class="relative flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div class="flex items-start gap-3.5 sm:gap-4 min-w-0">
                <div class="hidden sm:flex w-13 h-13 rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-500 text-slate-950 items-center justify-center font-extrabold text-xl shadow-lg shadow-emerald-950/40 shrink-0">
                    {{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'A', 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 font-bold max-w-full truncate">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 shrink-0"></span>
                            <span class="truncate">{{ $company?->localizedName() ?? __('app.app_name') }}</span>
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-white/10 text-slate-200">{{ $roleLabel }}</span>
                        @if($branch)
                            <span class="px-2 py-0.5 rounded-md bg-white/10 text-slate-200">{{ $branch->name }}</span>
                        @endif
                        @if($financialYear)
                            <span class="px-2 py-0.5 rounded-md bg-white/10 text-slate-200">FY {{ $financialYear->name }}</span>
                        @endif
                        <span class="px-2 py-0.5 rounded-md bg-white/10 text-slate-200 tabular-nums">{{ dmy(now()) }}</span>
                    </div>
                    <h1 class="mt-2 text-xl sm:text-2xl font-extrabold tracking-tight text-white truncate">
                        {{ __('app.welcome_back') }}, {{ auth()->user()->name }}
                    </h1>
                    <p class="mt-0.5 text-xs sm:text-sm text-slate-300">
                        {{ __('app.dashboard_subtitle') }}
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 shrink-0 no-print">
                <input type="date" wire:model.live="selectedDate" aria-label="Dashboard Date"
                       class="!min-h-[42px] !py-1.5 !px-3 !rounded-xl !bg-white/10 !border-white/20 !text-white text-xs font-bold" />
                @can('inward.view')
                    <a href="{{ route('inward.challans.create') }}" class="inline-flex items-center justify-center gap-1.5 min-h-[42px] px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs font-bold transition text-center">
                        <span>+ {{ __('m04.challan_entry') }}</span>
                    </a>
                @endcan
                @can('sales.view')
                    <a href="{{ route('sales.pos') }}" class="inline-flex items-center justify-center gap-1.5 min-h-[42px] px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-extrabold shadow-sm transition text-center">
                        <span>+ {{ __('m06.quick_sale') }}</span>
                    </a>
                @endcan
                @can('collection.view')
                    <a href="{{ route('collection.receipt') }}" class="inline-flex items-center justify-center gap-1.5 min-h-[42px] px-3.5 py-2 rounded-xl bg-sky-500 hover:bg-sky-400 text-slate-950 text-xs font-extrabold shadow-sm transition text-center">
                        <span>+ {{ __('m11.fast_receipt') }}</span>
                    </a>
                @endcan
                <button type="button" wire:click="toggleDemoMode" class="inline-flex items-center justify-center min-h-[42px] px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs font-bold transition">
                    {{ $demoMode ? '✓ ' : '' }}{{ __('ui_polish.demo_mode') }}
                </button>
                <div class="col-span-2 sm:col-span-1 flex justify-stretch sm:justify-start">
                    <x-mandi.print-button class="w-full sm:w-auto justify-center !bg-white !text-slate-900 !border-white hover:!bg-slate-100" />
                </div>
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

    {{-- 4 Primary KPI Stat Cards --}}
    <div wire:loading.class="opacity-60 transition" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        @can('inward.view')
        <a href="{{ route('inward.challans.index') }}" class="group rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs hover:shadow-md hover:border-emerald-300 transition flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ __('app.kpi_today_inward') }}</div>
                <div class="mt-1.5 text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums truncate">{{ weight($todayInwardKg, 3, true) }}</div>
                <div class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-[11px] font-bold text-emerald-700 dark:text-emerald-300">
                    {{ $todayChallanCount }} {{ __('menu.inward') }}
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-md shadow-emerald-500/20 flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                </svg>
            </div>
        </a>
        @endcan

        @can('sales.view')
        <a href="{{ route('sales.index') }}" class="group rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs hover:shadow-md hover:border-sky-300 transition flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ __('app.kpi_today_sales') }}</div>
                <div class="mt-1.5 text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums truncate">{{ money($todaySalesRs, true) }}</div>
                <div class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-sky-50 dark:bg-sky-950/60 text-[11px] font-bold text-sky-700 dark:text-sky-300 truncate max-w-full">
                    {{ $todayBillCount }} Bills • {{ money($todayReceiptsRs, true) }}
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-md shadow-sky-500/20 flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/>
                </svg>
            </div>
        </a>
        @endcan

        @can('collection.view')
        <a href="{{ route('collection.dashboard') }}" class="group rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs hover:shadow-md hover:border-amber-300 transition flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ __('app.kpi_pending_ugrahi') }}</div>
                <div class="mt-1.5 text-xl sm:text-2xl font-extrabold text-amber-600 dark:text-amber-400 tabular-nums truncate">{{ money($pendingUgrahiRs, true) }}</div>
                <div class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/60 text-[11px] font-bold text-amber-700 dark:text-amber-300">
                    {{ __('menu.collection') }}
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-md shadow-amber-500/20 flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
            </div>
        </a>
        @endcan

        @can('crates.view')
        <a href="{{ route('crates.manager') }}" class="group rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs hover:shadow-md hover:border-violet-300 transition flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ __('app.kpi_crates_balance') }}</div>
                <div class="mt-1.5 text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums truncate">{{ (int) $crateBalance }}</div>
                <div class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-violet-50 dark:bg-violet-950/60 text-[11px] font-bold text-violet-700 dark:text-violet-300">
                    {{ __('menu.crates') }}
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-violet-500 to-purple-600 text-white shadow-md shadow-violet-500/20 flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                </svg>
            </div>
        </a>
        @endcan
    </div>

    {{-- Secondary Entity Overview Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @can('masters.view')
        <a href="{{ route('masters.parties') }}" class="rounded-xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3.5 flex items-center justify-between gap-3 hover:border-emerald-400 transition">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
                <div class="min-w-0">
                    <div class="text-[11px] font-bold uppercase text-slate-400 truncate">{{ __('m03.parties') }}</div>
                    <div class="text-lg font-extrabold text-slate-900 dark:text-white tabular-nums">{{ $totalParties }}</div>
                </div>
            </div>
            <span class="text-xs font-bold text-slate-400">→</span>
        </a>

        <a href="{{ route('masters.items') }}" class="rounded-xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3.5 flex items-center justify-between gap-3 hover:border-sky-400 transition">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-950 text-sky-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                </span>
                <div class="min-w-0">
                    <div class="text-[11px] font-bold uppercase text-slate-400 truncate">{{ __('m03.items') }}</div>
                    <div class="text-lg font-extrabold text-slate-900 dark:text-white tabular-nums">{{ $totalItems }}</div>
                </div>
            </div>
            <span class="text-xs font-bold text-slate-400">→</span>
        </a>
        @endcan

        @can('stock.view')
        <a href="{{ route('stock.lots') }}" class="rounded-xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3.5 flex items-center justify-between gap-3 hover:border-amber-400 transition">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </span>
                <div class="min-w-0">
                    <div class="text-[11px] font-bold uppercase text-slate-400 truncate">Open Stock Lots</div>
                    <div class="text-lg font-extrabold text-slate-900 dark:text-white tabular-nums">{{ $openLotsCount }}</div>
                </div>
            </div>
            <span class="text-xs font-bold text-slate-400">→</span>
        </a>
        @endcan

        @can('patti.view')
        <a href="{{ route('patti.manager') }}" class="rounded-xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3.5 flex items-center justify-between gap-3 hover:border-violet-400 transition">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-violet-50 dark:bg-violet-950 text-violet-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </span>
                <div class="min-w-0">
                    <div class="text-[11px] font-bold uppercase text-slate-400 truncate">Pending Pattis</div>
                    <div class="text-lg font-extrabold text-slate-900 dark:text-white tabular-nums">{{ $pendingPattisCount }}</div>
                </div>
            </div>
            <span class="text-xs font-bold text-slate-400">→</span>
        </a>
        @endcan
    </div>

    {{-- Analytics Chart + Onboarding & Alerts --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5">
        {{-- 7-Day Sales Chart --}}
        <div class="lg:col-span-7 rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-col justify-between">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">7-Day Sales Trend ({{ __('app.currency_rs') }})</h2>
                    <p class="text-xs text-slate-400">Daily active bill totals</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-extrabold px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 tabular-nums">
                        Total: {{ money($sevenDayTotal, true) }}
                    </span>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 tabular-nums">
                        Avg: {{ money($sevenDayAvg, true) }}
                    </span>
                </div>
            </div>

            <div class="relative pt-2">
                {{-- Subtle horizontal gridlines --}}
                <div class="pointer-events-none absolute inset-x-0 top-6 bottom-8 flex flex-col justify-between">
                    <div class="border-b border-dashed border-slate-200/80 dark:border-slate-800"></div>
                    <div class="border-b border-dashed border-slate-200/80 dark:border-slate-800"></div>
                    <div class="border-b border-slate-200 dark:border-slate-700"></div>
                </div>
                <div class="relative grid grid-cols-7 gap-1.5 sm:gap-3">
                    @foreach ($salesTrend as $bar)
                        <div class="flex flex-col items-center gap-1.5 group min-w-0" title="{{ $bar['date'] }}: Rs {{ money($bar['total']) }}">
                            <div class="h-4 text-[10px] font-bold text-slate-500 dark:text-slate-400 tabular-nums opacity-0 group-hover:opacity-100 transition truncate max-w-full">
                                {{ $bar['total'] > 0 ? money($bar['total']) : '0' }}
                            </div>
                            <div class="w-full h-36 sm:h-40 flex items-end justify-center px-0.5">
                                <div class="w-full max-w-[34px] rounded-t-lg {{ $bar['total'] > 0 ? 'bg-gradient-to-t from-emerald-600 via-emerald-500 to-teal-400 shadow-xs' : 'bg-slate-200/90 dark:bg-slate-700/80' }} transition-all duration-200 group-hover:brightness-110" style="height: {{ $bar['pct'] }}%"></div>
                            </div>
                            <div class="text-[10px] sm:text-[11px] font-semibold text-slate-600 dark:text-slate-400 tabular-nums">{{ $bar['label'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- First 10 Minutes Onboarding + Alerts --}}
        <div class="lg:col-span-5 space-y-4">
            <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs no-print">
                <div class="flex items-center justify-between gap-2 mb-2.5">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('ui_polish.onboarding_title') }}</h2>
                    <span class="text-xs font-extrabold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 shrink-0">{{ $onboardingPercent }}%</span>
                </div>
                <div class="w-full h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden mb-3.5">
                    <div class="h-full bg-gradient-to-r from-emerald-600 to-teal-500 transition-all" style="width: {{ $onboardingPercent }}%"></div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach ($onboardingSteps as $step)
                        <a href="{{ $step['url'] }}" class="flex items-center gap-2 p-2.5 rounded-xl border {{ $step['done'] ? 'bg-emerald-50/70 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200' : 'bg-slate-50 dark:bg-slate-800/50 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300' }} text-xs font-semibold hover:border-emerald-500 transition min-w-0">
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

    {{-- Module Quick-Access Directory --}}
    <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs no-print">
        <div class="flex items-center justify-between gap-2 mb-3.5">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('app.quick_actions') }}</h2>
            <a href="{{ route('help') }}" class="text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:underline shrink-0">{{ __('ui_polish.help_title') }} →</a>
        </div>
        @php
            $tileColors = [
                'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/70 dark:text-emerald-400',
                'bg-sky-50 text-sky-600 dark:bg-sky-950/70 dark:text-sky-400',
                'bg-violet-50 text-violet-600 dark:bg-violet-950/70 dark:text-violet-400',
                'bg-amber-50 text-amber-600 dark:bg-amber-950/70 dark:text-amber-400',
                'bg-teal-50 text-teal-600 dark:bg-teal-950/70 dark:text-teal-400',
                'bg-rose-50 text-rose-600 dark:bg-rose-950/70 dark:text-rose-400',
                'bg-indigo-50 text-indigo-600 dark:bg-indigo-950/70 dark:text-indigo-400',
                'bg-cyan-50 text-cyan-600 dark:bg-cyan-950/70 dark:text-cyan-400',
            ];
            $quickModules = [
                \App\Enums\ModuleKey::INWARD,
                \App\Enums\ModuleKey::SALES,
                \App\Enums\ModuleKey::PATTI,
                \App\Enums\ModuleKey::COLLECTION,
                \App\Enums\ModuleKey::STOCK,
                \App\Enums\ModuleKey::CRATES,
                \App\Enums\ModuleKey::MASTERS,
                \App\Enums\ModuleKey::REPORTS,
            ];
        @endphp
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            @foreach($quickModules as $idx => $quickModule)
                @can($quickModule->permission())
                    @php $tColor = $tileColors[$idx % count($tileColors)]; @endphp
                    <a href="{{ $quickModule->url() }}"
                       class="group flex items-center justify-between gap-2.5 p-3.5 rounded-xl bg-slate-50/80 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 hover:border-emerald-400 hover:bg-white dark:hover:bg-slate-800 hover:shadow-xs transition">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-8 h-8 rounded-lg {{ $tColor }} flex items-center justify-center font-extrabold text-xs shrink-0">
                                {{ mb_strtoupper(mb_substr(__($quickModule->translationKey()), 0, 1)) }}
                            </span>
                            <span class="font-bold text-xs sm:text-sm text-slate-800 dark:text-slate-100 truncate">{{ __($quickModule->translationKey()) }}</span>
                        </div>
                        <span class="text-slate-400 group-hover:text-emerald-600 text-xs font-bold shrink-0">→</span>
                    </a>
                @endcan
            @endforeach
        </div>
    </div>

    {{-- Recent Activity Snapshots --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5">
        @can('sales.view')
            <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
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
                                <tr>
                                    <td colspan="3" class="py-6 text-center text-xs text-slate-400">
                                        No sales recorded yet. <a href="{{ route('sales.pos') }}" class="text-emerald-600 font-bold hover:underline">Create Quick Sale →</a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endcan

        @can('inward.view')
            <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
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
                                <tr>
                                    <td colspan="3" class="py-6 text-center text-xs text-slate-400">
                                        No challans recorded yet. <a href="{{ route('inward.challans.create') }}" class="text-emerald-600 font-bold hover:underline">Create Challan →</a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endcan
    </div>
</div>
