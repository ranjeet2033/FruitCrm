<div class="space-y-6">
    {{-- Welcome Banner --}}
    <div class="rounded-2xl bg-gradient-to-r from-emerald-700 to-emerald-600 text-white p-5 sm:p-6 shadow-md flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider bg-white/15 px-3 py-1 rounded-full mb-2">
                <span>● {{ __('app.foundation_ready') }}</span>
                @if($company)
                    <span>• {{ $company->localizedName() }}</span>
                @endif
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold">
                {{ __('app.welcome_back') }}, {{ auth()->user()->name }}
            </h1>
            <p class="mt-1 text-emerald-50 text-base">
                {{ __('app.dashboard_subtitle') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="rounded-xl bg-white/15 backdrop-blur px-4 py-2.5 text-sm">
                <div class="text-emerald-100 text-xs">{{ __('app.today_date') }}</div>
                <div class="font-bold text-base tabular-nums">{{ dmy(now()) }}</div>
            </div>
            @if($financialYear)
                <div class="rounded-xl bg-white/15 backdrop-blur px-4 py-2.5 text-sm">
                    <div class="text-emerald-100 text-xs">{{ __('app.financial_year') }}</div>
                    <div class="font-bold text-base">{{ $financialYear->name }}</div>
                </div>
            @endif
            <button type="button" wire:click="toggleDemoMode" class="px-3.5 py-2.5 rounded-xl bg-white/20 hover:bg-white/30 text-white text-sm font-bold">
                {{ $demoMode ? '✓ ' : '' }}{{ __('ui_polish.demo_mode') }}
            </button>
            <x-mandi.print-button class="!bg-white !text-emerald-800 !border-white hover:!bg-emerald-50" />
        </div>
    </div>

    @if ($demoMode)
        <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 p-4 flex flex-wrap items-center justify-between gap-3 no-print">
            <div class="font-bold text-amber-900 dark:text-amber-200 text-sm">{{ __('ui_polish.demo_tour_banner') }}</div>
            <div class="flex flex-wrap gap-2 text-xs font-bold">
                <a href="{{ route('inward.challans.create') }}" class="px-3 py-1.5 rounded-lg bg-amber-200 text-amber-950">1. Challan →</a>
                <a href="{{ route('sales.pos') }}" class="px-3 py-1.5 rounded-lg bg-amber-200 text-amber-950">2. Sale →</a>
                <a href="/admin/patti-manager-page" class="px-3 py-1.5 rounded-lg bg-amber-200 text-amber-950">3. Patti →</a>
                <a href="{{ route('collection.receipt') }}" class="px-3 py-1.5 rounded-lg bg-amber-200 text-amber-950">4. Collection</a>
            </div>
        </div>
    @endif

    {{-- First 10 Minutes Onboarding Checklist --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs no-print">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ __('ui_polish.onboarding_title') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('ui_polish.onboarding_subtitle') }}</p>
            </div>
            <div class="text-sm font-extrabold text-emerald-700 dark:text-emerald-400">{{ $onboardingPercent }}%</div>
        </div>
        <div class="w-full h-2.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden mb-4">
            <div class="h-full bg-emerald-600 transition-all" style="width: {{ $onboardingPercent }}%"></div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
            @foreach ($onboardingSteps as $step)
                <a href="{{ $step['url'] }}" class="flex items-center gap-2.5 p-2.5 rounded-xl border {{ $step['done'] ? 'bg-emerald-50/70 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200' : 'bg-slate-50 dark:bg-slate-800/50 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300' }} text-sm font-semibold hover:border-emerald-500">
                    <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold {{ $step['done'] ? 'bg-emerald-600 text-white' : 'bg-slate-200 dark:bg-slate-700' }}">
                        {{ $step['done'] ? '✓' : '•' }}
                    </span>
                    <span>{{ $step['label'] }}</span>
                </a>
            @endforeach
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
            <div class="text-sm font-semibold text-slate-500 dark:text-slate-400">{{ __('app.kpi_today_inward') }}</div>
            <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-white tabular-nums">{{ weight($todayInwardKg, 3, true) }}</div>
            <div class="mt-1 text-xs text-emerald-700 dark:text-emerald-400 font-medium">{{ __('menu.inward') }}</div>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
            <div class="text-sm font-semibold text-slate-500 dark:text-slate-400">{{ __('app.kpi_today_sales') }}</div>
            <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-white tabular-nums">{{ money($todaySalesRs, true) }}</div>
            <div class="mt-1 text-xs text-emerald-700 dark:text-emerald-400 font-medium">{{ __('app.currency_rs') }} {{ money($todaySalesRs) }}</div>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
            <div class="text-sm font-semibold text-slate-500 dark:text-slate-400">{{ __('app.kpi_pending_ugrahi') }}</div>
            <div class="mt-2 text-2xl font-bold text-amber-700 dark:text-amber-400 tabular-nums">{{ money($pendingUgrahiRs, true) }}</div>
            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('menu.collection') }}</div>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
            <div class="text-sm font-semibold text-slate-500 dark:text-slate-400">{{ __('app.kpi_crates_balance') }}</div>
            <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-white tabular-nums">{{ (int) $crateBalance }}</div>
            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('menu.crates') }}</div>
        </div>
    </div>

    {{-- Quick Actions (Max 2 Clicks) --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs no-print">
        <h2 class="text-lg font-bold text-slate-900 dark:text-white mb-3">{{ __('app.quick_actions') }}</h2>
        <div class="flex flex-wrap gap-3">
            @foreach([\App\Enums\ModuleKey::INWARD, \App\Enums\ModuleKey::SALES, \App\Enums\ModuleKey::PATTI, \App\Enums\ModuleKey::COLLECTION, \App\Enums\ModuleKey::MASTERS] as $quickModule)
                @can($quickModule->permission())
                    <a href="{{ $quickModule->url() }}"
                       class="inline-flex items-center gap-2 min-h-[48px] px-5 py-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 font-bold text-base hover:bg-emerald-100 dark:hover:bg-emerald-900 transition">
                        <span>→</span>
                        <span>{{ __($quickModule->translationKey()) }}</span>
                    </a>
                @endcan
            @endforeach
        </div>
    </div>

    {{-- Reusable Components & Keyboard-First Entry Playground --}}
    <div
        x-data="mandiKeyboardForm()"
        @keydown="handleKeydown($event)"
        class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 sm:p-6 shadow-xs space-y-5"
    >
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ __('app.component_playground') }}</h2>
                <p class="text-sm text-slate-600 dark:text-slate-300 mt-0.5">{{ __('app.component_playground_desc') }}</p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300">
                {{ __('app.shortcuts_bar') }}
            </span>
        </div>

        <form wire:submit.prevent="savePreview" class="space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                <div>
                    <livewire:components.searchable-select
                        wire:model="partyId"
                        :options="$sampleParties"
                        :label="__('app.sample_party')"
                        shortcut="party-search"
                    />
                </div>

                <div>
                    <x-mandi.date-picker
                        wire:model="voucherDate"
                        :label="__('app.sample_date')"
                        :required="true"
                    />
                </div>

                <div>
                    <x-mandi.money-input
                        wire:model.live="amount"
                        :label="__('app.sample_amount')"
                        :required="true"
                    />
                    <p class="mt-1 text-xs font-medium text-emerald-700 dark:text-emerald-400">
                        {{ amountInWords((string) ($amount ?: '0')) }}
                    </p>
                </div>

                <div>
                    <x-mandi.weight-input
                        wire:model="weightKg"
                        :label="__('app.sample_weight')"
                        :required="true"
                    />
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2 no-print">
                <button
                    type="submit"
                    data-shortcut="save"
                    class="min-h-[48px] px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-base shadow-sm transition"
                >
                    ✓ {{ __('app.save') }}
                </button>

                <button
                    type="button"
                    data-shortcut="new"
                    wire:click="resetPreview"
                    class="min-h-[48px] px-5 py-2.5 rounded-xl border-2 border-slate-300 dark:border-slate-600 text-slate-800 dark:text-slate-100 font-semibold text-base hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                >
                    + {{ __('app.new_entry') }}
                </button>

                <button
                    type="button"
                    data-shortcut="cancel"
                    @click="$dispatch('mandi-confirm', { title: '{{ __('components.confirm_title') }}', message: '{{ __('components.confirm_message') }}', eventName: 'preview-confirmed' })"
                    class="min-h-[48px] px-5 py-2.5 rounded-xl border-2 border-amber-300 dark:border-amber-700 text-amber-800 dark:text-amber-300 font-semibold text-base hover:bg-amber-50 dark:hover:bg-amber-950/40 transition"
                >
                    {{ __('app.test_confirm') }}
                </button>
            </div>
        </form>
    </div>

    <x-mandi.empty-state />
</div>
