@php
    $groupedModules = \App\Enums\ModuleKey::grouped();
    $icons = [
        'dashboard' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        'masters' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
        'inward' => 'M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1',
        'sales' => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
        'patti' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'collection' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'stock' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        'crates' => 'M4 6a2 2 0 012-2h12a2 2 0 012 2v12a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm4 4h8m-8 4h8',
        'accounts' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
        'expenses' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z',
        'reports' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
        'staff' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
        'settings' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z',
    ];
    $activeCompany = \App\Support\TenantContext::company();
@endphp

<aside
    :class="[
        sidebarOpen ? 'translate-x-0 w-64' : '-translate-x-full lg:translate-x-0',
        sidebarCollapsed ? 'lg:w-20' : 'lg:w-64'
    ]"
    class="fixed lg:sticky top-0 left-0 z-50 lg:z-20 h-screen w-64 shrink-0 bg-white/95 dark:bg-slate-900/95 text-slate-800 dark:text-slate-100 flex flex-col border-r border-slate-200 dark:border-slate-800 backdrop-blur-md transition-all duration-300 ease-out no-print"
>
    {{-- Brand Header --}}
    <div class="h-16 px-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-lg bg-emerald-500 text-white flex items-center justify-center font-bold text-lg shrink-0 shadow-md shadow-emerald-500/20">
                म
            </div>
            <div class="min-w-0" :class="sidebarCollapsed ? 'lg:hidden' : ''">
                <div class="font-bold text-sm tracking-wide bg-gradient-to-r from-emerald-600 to-teal-600 dark:from-emerald-400 dark:to-teal-400 bg-clip-text text-transparent truncate">
                    {{ __('app.app_name') }}
                </div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                    {{ $activeCompany ? $activeCompany->localizedName() : __('app.tagline') }}
                </div>
            </div>
        </a>

        <button
            type="button"
            @click="toggleSidebar()"
            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
            aria-label="Toggle Sidebar"
        >
            <svg class="w-4 h-4 transition-transform duration-300" :class="sidebarCollapsed ? 'lg:rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
        </button>
    </div>

    {{-- Grouped Navigation --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-4" aria-label="Main Navigation">
        @foreach($groupedModules as $groupKey => $modules)
            @php
                $visibleModules = array_filter($modules, fn ($m) => auth()->user()?->can($m->permission()));
            @endphp

            @if(count($visibleModules) > 0)
                <div>
                    <div class="px-3 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500" :class="sidebarCollapsed ? 'lg:hidden' : ''">
                        {{ __('menu.groups.' . $groupKey) }}
                    </div>
                    <ul class="space-y-1">
                        @foreach($visibleModules as $module)
                            @php
                                $isActive = match ($module) {
                                    \App\Enums\ModuleKey::DASHBOARD => request()->routeIs('dashboard'),
                                    \App\Enums\ModuleKey::INWARD => request()->routeIs('inward.*'),
                                    \App\Enums\ModuleKey::SALES => request()->routeIs('sales.*'),
                                    \App\Enums\ModuleKey::COLLECTION => request()->routeIs('collection.*'),
                                    default => request()->routeIs('modules.show') && request()->route('module') === $module->value,
                                };
                            @endphp
                            <li>
                                <a
                                    href="{{ $module->url() }}"
                                    @click="sidebarOpen = false"
                                    title="{{ __($module->translationKey()) }}"
                                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-sm transition-all {{ $isActive ? 'bg-emerald-50/90 dark:bg-gradient-to-r dark:from-emerald-600/30 dark:to-teal-600/10 text-emerald-700 dark:text-emerald-400 border-l-4 border-emerald-500 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/50 hover:text-slate-900 dark:hover:text-slate-200' }}"
                                >
                                    <svg class="w-5 h-5 shrink-0 {{ $isActive ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$module->value] ?? $icons['dashboard'] }}"/>
                                    </svg>
                                    <span class="truncate" :class="sidebarCollapsed ? 'lg:hidden' : ''">{{ __($module->translationKey()) }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    </nav>

    {{-- Bottom Shortcuts / Admin Link --}}
    <div class="p-3 border-t border-slate-200 dark:border-slate-800 space-y-2">
        @can('admin.access')
            <a href="/admin"
               title="{{ __('app.open_admin_masters') }}"
               class="flex items-center justify-center gap-2 w-full py-2.5 px-3 rounded-xl bg-emerald-50 dark:bg-slate-800 hover:bg-emerald-100 dark:hover:bg-slate-700 text-emerald-700 dark:text-emerald-300 font-semibold text-sm transition">
                <span>⚙️</span>
                <span :class="sidebarCollapsed ? 'lg:hidden' : ''">{{ __('app.open_admin_masters') }}</span>
            </a>
        @endcan
    </div>
</aside>
