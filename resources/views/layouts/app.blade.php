@php
    $sessionTimeoutMs = auth()->check()
        ? app(\App\Services\UserSecurityService::class)->effectiveSessionTimeoutMinutes(auth()->user()) * 60 * 1000
        : 3600000;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? __('app.app_name') }} — {{ __('app.app_name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body
    x-data="{
        sidebarOpen: false,
        sidebarCollapsed: localStorage.getItem('mandi_sidebar_collapsed') === 'true',
        darkMode: localStorage.getItem('mandi_dark_mode') === 'true',
        fontSize: localStorage.getItem('mandi_font_size') || 'normal',
        highContrast: localStorage.getItem('mandi_high_contrast') === 'true',
        shortcutsOpen: false,
        idleTimer: null,
        timeoutMs: {{ $sessionTimeoutMs }},
        toggleSidebar() {
            if (window.innerWidth < 1024) {
                this.sidebarOpen = !this.sidebarOpen;
            } else {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                localStorage.setItem('mandi_sidebar_collapsed', this.sidebarCollapsed ? 'true' : 'false');
            }
        },
        applyAccessibility() {
            document.documentElement.classList.toggle('dark', this.darkMode);
            document.documentElement.classList.toggle('font-large', this.fontSize === 'large');
            document.documentElement.classList.toggle('font-xlarge', this.fontSize === 'xlarge');
            document.documentElement.classList.toggle('high-contrast', this.highContrast);
        },
        toggleTheme() {
            this.darkMode = !this.darkMode;
            localStorage.setItem('mandi_dark_mode', this.darkMode ? 'true' : 'false');
            this.applyAccessibility();
        },
        setFontSize(size) {
            this.fontSize = size;
            localStorage.setItem('mandi_font_size', size);
            this.applyAccessibility();
        },
        toggleHighContrast() {
            this.highContrast = !this.highContrast;
            localStorage.setItem('mandi_high_contrast', this.highContrast ? 'true' : 'false');
            this.applyAccessibility();
        },
        resetIdleTimer() {
            clearTimeout(this.idleTimer);
            this.idleTimer = setTimeout(() => {
                const form = document.getElementById('mandi-auto-logout-form');
                if (form) form.submit();
            }, this.timeoutMs);
        }
    }"
    x-init="applyAccessibility(); resetIdleTimer();"
    @keydown.window="
        resetIdleTimer();
        if ($event.key === '?' && !['INPUT','TEXTAREA','SELECT'].includes($event.target.tagName)) {
            $event.preventDefault();
            shortcutsOpen = !shortcutsOpen;
        }
        if ($event.key === 'Escape') { shortcutsOpen = false; }
    "
    @mousemove.window.throttle.1000ms="resetIdleTimer()"
    @click.window="resetIdleTimer()"
    class="min-h-screen overflow-x-hidden bg-slate-100 dark:bg-slate-950 text-slate-900 dark:text-slate-100 antialiased"
>
    <form id="mandi-auto-logout-form" method="POST" action="{{ route('logout') }}" class="hidden">
        @csrf
    </form>

    <div class="min-h-screen flex">
        {{-- Tablet/Mobile backdrop --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-950/50 lg:hidden no-print"
        ></div>

        {{-- Left Sidebar --}}
        @include('layouts.partials.sidebar')

        {{-- Main Workspace --}}
        <div class="flex-1 flex flex-col min-w-0">
            <livewire:layout.top-bar />

            <main class="flex-1 p-4 sm:p-6 print-full-width">
                {{ $slot ?? '' }}
                @yield('content')
            </main>

            <footer class="px-6 py-3 border-t border-slate-200 dark:border-slate-800 text-xs text-slate-500 flex flex-wrap justify-between items-center gap-2 no-print">
                <span>{{ __('app.app_name') }} v{{ config('mandi.version', '1.0.0') }}</span>
                <div class="flex gap-3">
                    <a href="{{ route('changelog') }}" class="hover:underline">Changelog</a>
                    <a href="{{ route('help') }}" class="hover:underline">Help (?)</a>
                </div>
            </footer>
        </div>
    </div>

    <x-mandi.confirm-modal />
    <x-mandi.toast />

    {{-- Global Keyboard Shortcuts Modal (press ? anywhere) --}}
    <div x-show="shortcutsOpen" x-cloak class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4 no-print">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700 max-w-lg w-full p-5 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b pb-2">
                <h2 class="text-lg font-bold">{{ __('ui_polish.shortcuts_title') }}</h2>
                <button type="button" @click="shortcutsOpen = false" class="px-2 py-1 rounded bg-slate-100 dark:bg-slate-800 font-bold">✕</button>
            </div>
            <div class="grid grid-cols-2 gap-2 text-sm">
                <div><kbd class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold">Enter</kbd> Next Field</div>
                <div><kbd class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold">F2</kbd> Save &amp; Print</div>
                <div><kbd class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold">F3</kbd> New Bill / Entry</div>
                <div><kbd class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold">F4</kbd> Search Party</div>
                <div><kbd class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold">F5</kbd> Hold Bill</div>
                <div><kbd class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold">Ctrl+K</kbd> Global Search</div>
                <div><kbd class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold">Esc</kbd> Cancel</div>
                <div><kbd class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold">?</kbd> Toggle This Help</div>
            </div>
            <div class="flex justify-end pt-2">
                <a href="{{ route('help') }}" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-bold">Open Full Help Guides →</a>
            </div>
        </div>
    </div>

    @livewireScripts
</body>
</html>
