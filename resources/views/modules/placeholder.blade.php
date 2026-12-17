<x-app-layout :title="$moduleTitle">
    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">
                    {{ __('app.module_placeholder_title', ['module' => $moduleTitle]) }}
                </h1>
                <p class="mt-1 text-base text-slate-600 dark:text-slate-300">
                    {{ __('app.module_placeholder_desc') }}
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

        <x-mandi.empty-state
            :title="$moduleTitle"
            :subtitle="__('app.module_placeholder_desc')"
        />
    </div>
</x-app-layout>
