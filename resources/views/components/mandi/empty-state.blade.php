@props([
    'title' => null,
    'subtitle' => null,
    'icon' => '📦',
])

<div {{ $attributes->merge(['class' => 'rounded-2xl border-2 border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/60 px-6 py-10 text-center']) }}>
    <div class="mx-auto mb-3 w-14 h-14 rounded-2xl bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-2xl">
        {{ $icon }}
    </div>
    <h3 class="text-lg font-bold text-slate-900 dark:text-white">
        {{ $title ?? __('components.empty_title') }}
    </h3>
    <p class="mt-1.5 text-base text-slate-600 dark:text-slate-300 max-w-xl mx-auto">
        {{ $subtitle ?? __('components.empty_subtitle') }}
    </p>

    @if(isset($actions))
        <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
            {{ $actions }}
        </div>
    @endif
</div>
