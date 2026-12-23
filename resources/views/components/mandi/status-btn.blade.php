@props(['active' => true, 'activeLabel' => 'Active', 'inactiveLabel' => 'Inactive'])
<button type="button" {{ $attributes->merge([
    'title' => $active ? 'Click to deactivate' : 'Click to activate',
    'class' => 'inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full text-xs font-bold border transition ' . ($active
        ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800'
        : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800'),
]) }}>
    @if ($active)
        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
        </svg>
        <span>{{ $activeLabel }}</span>
    @else
        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
        </svg>
        <span>{{ $inactiveLabel }}</span>
    @endif
</button>
