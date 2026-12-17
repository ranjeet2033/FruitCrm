<div class="flex items-center gap-2 mr-2">
    <a href="{{ route('dashboard') }}"
       class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 dark:border-gray-600 px-3 py-1.5 text-sm font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800">
        <span>←</span>
        <span>{{ __('menu.dashboard') }}</span>
    </a>

    <div class="inline-flex rounded-lg border border-gray-300 dark:border-gray-600 overflow-hidden text-sm font-semibold">
        <a href="{{ route('context.locale', ['locale' => 'en']) }}"
           class="px-2.5 py-1 {{ app()->getLocale() === 'en' ? 'bg-emerald-600 text-white' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800' }}">
            EN
        </a>
        <a href="{{ route('context.locale', ['locale' => 'hi']) }}"
           class="px-2.5 py-1 {{ app()->getLocale() === 'hi' ? 'bg-emerald-600 text-white' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800' }}">
            हिं
        </a>
    </div>
</div>
