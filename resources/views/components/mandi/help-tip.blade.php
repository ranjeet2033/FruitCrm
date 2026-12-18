@props(['text'])

<span x-data="{ open: false }" class="relative inline-flex items-center ml-1">
    <button
        type="button"
        @click="open = !open"
        @mouseenter="open = true"
        @mouseleave="open = false"
        aria-label="Help"
        class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold hover:bg-emerald-600 hover:text-white"
    >?</button>
    <div
        x-show="open"
        x-cloak
        class="absolute left-6 top-0 z-50 w-64 p-2.5 rounded-xl bg-slate-900 text-white text-xs shadow-lg leading-relaxed"
    >
        {{ $text }}
    </div>
</span>
