<x-app-layout :title="$moduleTitle">
    <div class="space-y-5 sm:space-y-6">
        <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="min-w-0">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                    {{ __('app.app_name') }}
                </span>
                <h1 class="mt-1.5 text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white">
                    {{ !empty($masterLinks) ? $moduleTitle : __('app.module_placeholder_title', ['module' => $moduleTitle]) }}
                </h1>
                <p class="mt-0.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    {{ !empty($masterLinks) ? ($moduleSubtitle ?? __('m03.masters_directory_desc')) : __('app.module_placeholder_desc') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0 no-print">
                <a href="{{ route('dashboard') }}"
                   class="min-h-[42px] inline-flex items-center px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                    ← {{ __('app.back_to_dashboard') }}
                </a>
                <x-mandi.print-button />
            </div>
        </div>

        @if(!empty($masterLinks))
            @php
                $accents = [
                    'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/70 dark:text-emerald-400',
                    'bg-sky-50 text-sky-600 dark:bg-sky-950/70 dark:text-sky-400',
                    'bg-amber-50 text-amber-600 dark:bg-amber-950/70 dark:text-amber-400',
                    'bg-violet-50 text-violet-600 dark:bg-violet-950/70 dark:text-violet-400',
                ];
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">
                @foreach($masterLinks as $idx => $link)
                    @php $accent = $accents[$idx % count($accents)]; @endphp
                    <a href="{{ $link['url'] }}"
                       class="group rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-5 shadow-xs hover:shadow-md hover:border-emerald-400 transition flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-10 h-10 rounded-xl {{ $accent }} flex items-center justify-center font-extrabold text-sm shrink-0 group-hover:scale-105 transition">
                                {{ mb_strtoupper(mb_substr($link['label'], 0, 1)) }}
                            </span>
                            <span class="font-bold text-slate-900 dark:text-white text-sm sm:text-base truncate">{{ $link['label'] }}</span>
                        </div>
                        <span class="text-slate-400 group-hover:text-emerald-600 font-bold shrink-0 transition">→</span>
                    </a>
                @endforeach
            </div>
        @else
            <x-mandi.empty-state
                :title="$moduleTitle"
                :subtitle="__('app.module_placeholder_desc')"
            />
        @endif
    </div>
</x-app-layout>
