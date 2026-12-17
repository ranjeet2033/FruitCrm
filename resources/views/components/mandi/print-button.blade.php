@props([
    'label' => null,
])

<button
    type="button"
    onclick="window.print()"
    {{ $attributes->merge([
        'class' => 'no-print inline-flex items-center justify-center gap-2 min-h-[46px] px-5 py-2.5 rounded-xl border-2 border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 font-semibold text-base hover:bg-slate-100 dark:hover:bg-slate-700 transition',
    ]) }}
>
    <span>🖨️</span>
    <span>{{ $label ?? __('components.print') }}</span>
</button>
