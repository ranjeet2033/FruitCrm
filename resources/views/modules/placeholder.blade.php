<x-app-layout :title="$moduleTitle">
    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">
                    {{ !empty($masterLinks) ? $moduleTitle : __('app.module_placeholder_title', ['module' => $moduleTitle]) }}
                </h1>
                <p class="mt-1 text-base text-slate-600 dark:text-slate-300">
                    {{ !empty($masterLinks) ? __('m03.masters_directory_desc') : __('app.module_placeholder_desc') }}
                </p>
            </div>
            <div class="flex items-center gap-3 shrink-0 no-print">
                <a href="{{ route('dashboard') }}"
                   class="min-h-[46px] inline-flex items-center px-5 py-2.5 rounded-xl border-2 border-slate-300 dark:border-slate-600 font-semibold text-slate-800 dark:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800">
                    ← {{ __('app.back_to_dashboard') }}
                </a>
                <x-mandi.print-button />
            </div>
        </div>

        @if(!empty($masterLinks))
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($masterLinks as $link)
                    <a href="{{ $link['url'] }}"
                       class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs hover:border-emerald-500 hover:bg-emerald-50/40 dark:hover:bg-emerald-950/30 transition flex items-center justify-between gap-3">
                        <span class="font-bold text-slate-900 dark:text-white text-base">{{ $link['label'] }}</span>
                        <span class="text-emerald-600 font-bold">→</span>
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
