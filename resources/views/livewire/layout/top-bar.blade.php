<header class="sticky top-0 z-30 bg-white dark:bg-slate-900 border-b border-slate-200/90 dark:border-slate-800 px-3 sm:px-6 h-16 flex items-center no-print shadow-2xs">
    <div class="w-full flex items-center justify-between gap-2 sm:gap-3">
        {{-- Left: Tablet/Mobile menu button + Global Search --}}
        <div class="flex items-center gap-2 sm:gap-3 flex-1 min-w-0">
            <button
                type="button"
                @click="sidebarOpen = !sidebarOpen"
                class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800"
                aria-label="Toggle Menu"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            {{-- Global Search (Party / Bill No.) --}}
            <div
                x-data="{ open: false }"
                @click.outside="open = false"
                @keydown.window.ctrl.k.prevent="$refs.globalSearch.focus(); open = true"
                class="relative flex-1 max-w-md"
            >
                <div class="relative flex items-center">
                    <svg class="w-4 h-4 absolute left-3.5 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input
                        x-ref="globalSearch"
                        type="search"
                        wire:model.live.debounce.250ms="search"
                        @focus="open = true"
                        @input="open = true"
                        @keydown.escape="open = false; $refs.globalSearch.blur()"
                        placeholder="{{ __('app.global_search_placeholder') }}"
                        class="w-full h-10 pl-10 pr-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm focus:bg-white dark:focus:bg-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                    />
                </div>

                <div
                    x-show="open && ($wire.search.length > 0)"
                    x-cloak
                    class="absolute left-0 right-0 mt-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl p-3 z-40 max-h-80 overflow-y-auto"
                >
                    @if(mb_strlen(trim($search)) < 2)
                        <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('app.global_search_empty') }}</p>
                    @elseif(empty($this->searchResults['parties']) && empty($this->searchResults['bills']))
                        <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('app.global_search_no_results') }}</p>
                    @else
                        @if(!empty($this->searchResults['parties']))
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">{{ __('m03.parties') }}</div>
                            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($this->searchResults['parties'] as $partyHit)
                                    <a href="{{ $partyHit['url'] }}"
                                       class="block py-2 px-2 rounded-lg hover:bg-emerald-50 dark:hover:bg-emerald-950/40">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-slate-900 dark:text-white">{{ $partyHit['name'] }}</span>
                                            <span class="text-xs font-mono px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800">{{ $partyHit['code'] }}</span>
                                        </div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                            <span>{{ $partyHit['type'] }}</span>
                                            @if(!empty($partyHit['mobile'])) <span class="ml-2">📞 {{ $partyHit['mobile'] }}</span> @endif
                                            @if(!empty($partyHit['area'])) <span class="ml-2">📍 {{ $partyHit['area'] }}</span> @endif
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        {{-- Right: Financial Year, Branch, Language Switch, Help, User Menu --}}
        <div class="flex items-center gap-2 shrink-0">
            {{-- Financial Year Selector --}}
            <div class="hidden md:flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 h-10">
                <span class="text-[11px] font-bold uppercase tracking-wide text-slate-400">FY</span>
                <select
                    wire:model.live="selectedFinancialYearId"
                    aria-label="{{ __('app.financial_year') }}"
                    class="!border-0 !p-0 !min-h-0 !bg-transparent text-xs font-bold text-slate-800 dark:text-slate-100 focus:ring-0 cursor-pointer"
                >
                    @foreach($financialYears as $fy)
                        <option value="{{ $fy->id }}" class="bg-white dark:bg-slate-900">
                            {{ $fy->name }} ({{ $fy->is_closed ? __('app.status_closed') : __('app.status_open') }})
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Branch Selector --}}
            <div class="hidden xl:flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 h-10">
                <span class="text-[11px] font-bold uppercase tracking-wide text-slate-400">{{ __('app.branch') }}</span>
                <select
                    wire:model.live="selectedBranchId"
                    aria-label="{{ __('app.branch') }}"
                    class="!border-0 !p-0 !min-h-0 !bg-transparent text-xs font-bold text-emerald-700 dark:text-emerald-300 focus:ring-0 cursor-pointer"
                >
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" class="bg-white dark:bg-slate-900">
                            {{ $branch->localizedName() }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Help Shortcut --}}
            <a href="{{ route('help') }}" title="{{ __('ui_polish.help_title') }}" class="hidden sm:inline-flex items-center justify-center w-10 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 text-sm font-bold">
                ?
            </a>

            {{-- Language Switcher (stored per user) --}}
            <div class="inline-flex h-10 rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden bg-slate-50 dark:bg-slate-800" role="group" aria-label="{{ __('app.language') }}">
                <button
                    type="button"
                    wire:click="switchLanguage('en')"
                    class="px-2.5 text-xs font-bold transition {{ app()->getLocale() === 'en' ? 'bg-emerald-600 text-white' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700' }}"
                >
                    EN
                </button>
                <button
                    type="button"
                    wire:click="switchLanguage('hi')"
                    class="px-2.5 text-xs font-bold transition {{ app()->getLocale() === 'hi' ? 'bg-emerald-600 text-white' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700' }}"
                >
                    हिं
                </button>
                <button
                    type="button"
                    wire:click="switchLanguage('ur')"
                    class="px-2.5 text-xs font-bold transition {{ app()->getLocale() === 'ur' ? 'bg-emerald-600 text-white' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700' }}"
                >
                    اردو
                </button>
            </div>

            {{-- User Menu --}}
            <div x-data="{ userOpen: false }" @click.outside="userOpen = false" class="relative">
                <button
                    type="button"
                    @click="userOpen = !userOpen"
                    class="inline-flex items-center gap-2 min-h-[42px] px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-sm font-semibold text-slate-800 dark:text-slate-100"
                >
                    <span class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center font-bold text-xs">
                        {{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'U', 0, 1)) }}
                    </span>
                    <span class="hidden sm:inline max-w-[120px] truncate">{{ auth()->user()->name }}</span>
                    <span class="text-xs text-slate-400">▾</span>
                </button>

                <div
                    x-show="userOpen"
                    x-cloak
                    class="absolute right-0 mt-1.5 w-60 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl py-2 z-50"
                >
                    <div class="px-4 py-2 border-b border-slate-100 dark:border-slate-800">
                        <div class="font-bold text-slate-900 dark:text-white truncate">{{ auth()->user()->name }}</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ auth()->user()->email }}</div>
                    </div>

                    {{-- Mobile/Tablet FY & Branch Switchers --}}
                    <div class="xl:hidden px-4 py-2.5 border-b border-slate-100 dark:border-slate-800 space-y-2 bg-slate-50/70 dark:bg-slate-800/40">
                        <div class="md:hidden">
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">{{ __('app.financial_year') }}</label>
                            <select wire:model.live="selectedFinancialYearId" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold px-2.5 py-1.5">
                                @foreach($financialYears as $fy)
                                    <option value="{{ $fy->id }}">{{ $fy->name }} ({{ $fy->is_closed ? __('app.status_closed') : __('app.status_open') }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">{{ __('app.branch') }}</label>
                            <select wire:model.live="selectedBranchId" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold px-2.5 py-1.5">
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->localizedName() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="toggleTheme(); userOpen = false"
                        class="w-full px-4 py-2.5 text-left text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-between"
                    >
                        <span x-text="darkMode ? '{{ __('app.light_mode') }}' : '{{ __('app.dark_mode') }}'"></span>
                        <span x-text="darkMode ? '☀️' : '🌙'"></span>
                    </button>

                    <div class="px-4 py-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-1 text-xs">
                        <span class="font-semibold text-slate-500">{{ __('ui_polish.font_size') }}</span>
                        <div class="flex gap-1">
                            <button type="button" @click="setFontSize('normal')" class="px-1.5 py-0.5 rounded border">A</button>
                            <button type="button" @click="setFontSize('large')" class="px-1.5 py-0.5 rounded border font-bold">A+</button>
                            <button type="button" @click="setFontSize('xlarge')" class="px-1.5 py-0.5 rounded border font-extrabold">A++</button>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="toggleHighContrast(); userOpen = false"
                        class="w-full px-4 py-2 text-left text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800"
                    >
                        ◑ {{ __('ui_polish.high_contrast') }}
                    </button>

                    <a href="{{ route('help') }}" class="block px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">
                        ❓ {{ __('ui_polish.help_title') }}
                    </a>

                    @if(auth()->user()?->hasAnyRole(['Super Admin', 'Owner']) || auth()->user()?->can('settings_centre.view') || auth()->user()?->can('settings.view'))
                        <a href="{{ route('settings.centre') }}"
                           class="block px-4 py-2.5 text-sm font-medium text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40">
                            ⚙️ {{ __('m26_m28.title') }}
                        </a>
                    @endif

                    <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 dark:border-slate-800 mt-1 pt-1">
                        @csrf
                        <button
                            type="submit"
                            class="w-full px-4 py-2.5 text-left text-sm font-semibold text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40"
                        >
                            🚪 {{ __('app.logout') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
