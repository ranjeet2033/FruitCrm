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
        darkMode: localStorage.getItem('mandi_dark_mode') === 'true',
        idleTimer: null,
        timeoutMs: {{ $sessionTimeoutMs }},
        toggleTheme() {
            this.darkMode = !this.darkMode;
            localStorage.setItem('mandi_dark_mode', this.darkMode ? 'true' : 'false');
            document.documentElement.classList.toggle('dark', this.darkMode);
        },
        resetIdleTimer() {
            clearTimeout(this.idleTimer);
            this.idleTimer = setTimeout(() => {
                const form = document.getElementById('mandi-auto-logout-form');
                if (form) form.submit();
            }, this.timeoutMs);
        }
    }"
    x-init="document.documentElement.classList.toggle('dark', darkMode); resetIdleTimer();"
    @mousemove.window.throttle.1000ms="resetIdleTimer()"
    @keydown.window="resetIdleTimer()"
    @click.window="resetIdleTimer()"
    class="min-h-screen bg-slate-100 dark:bg-slate-950 text-slate-900 dark:text-slate-100 antialiased"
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
        </div>
    </div>

    <x-mandi.confirm-modal />
    <x-mandi.toast />

    @livewireScripts
</body>
</html>
