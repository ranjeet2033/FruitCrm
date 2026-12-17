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
        toggleTheme() {
            this.darkMode = !this.darkMode;
            localStorage.setItem('mandi_dark_mode', this.darkMode ? 'true' : 'false');
            document.documentElement.classList.toggle('dark', this.darkMode);
        }
    }"
    x-init="document.documentElement.classList.toggle('dark', darkMode)"
    class="min-h-screen bg-slate-100 dark:bg-slate-950 text-slate-900 dark:text-slate-100 antialiased"
>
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
