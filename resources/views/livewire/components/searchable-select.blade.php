<div
    x-data="{
        open: false,
        activeIndex: 0,
        openDropdown() {
            this.open = true;
            this.activeIndex = 0;
            this.$nextTick(() => this.$refs.searchInput?.focus());
        },
        closeDropdown() {
            this.open = false;
        },
        moveDown(max) {
            if (!this.open) { this.openDropdown(); return; }
            if (max > 0) this.activeIndex = (this.activeIndex + 1) % max;
        },
        moveUp(max) {
            if (!this.open) return;
            if (max > 0) this.activeIndex = (this.activeIndex - 1 + max) % max;
        },
        selectActive() {
            const buttons = this.$refs.optionsList?.querySelectorAll('[data-option-id]');
            if (buttons && buttons[this.activeIndex]) {
                buttons[this.activeIndex].click();
            }
        }
    }"
    @click.outside="closeDropdown()"
    @keydown.escape.stop="closeDropdown()"
    :data-dropdown-open="open ? 'true' : 'false'"
    class="relative"
>
    @if($label !== '')
        <label class="block text-sm font-semibold text-slate-800 dark:text-slate-100 mb-1.5">
            {{ $label }}
        </label>
    @endif

    <div class="flex items-stretch gap-1.5">
        <button
            type="button"
            data-shortcut="{{ $shortcut }}"
            @click="open ? closeDropdown() : openDropdown()"
            @keydown.arrow-down.prevent="openDropdown()"
            class="w-full min-h-[46px] px-3.5 py-2.5 text-left rounded-xl border-2 border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 hover:border-emerald-500 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 flex items-center justify-between gap-2 text-base"
        >
            <span class="truncate">
                @if($this->selectedOption)
                    <span class="font-semibold">{{ app()->getLocale() === 'hi' && !empty($this->selectedOption['name_hi']) ? $this->selectedOption['name_hi'] : $this->selectedOption['name'] }}</span>
                    @if(!empty($this->selectedOption['code']))
                        <span class="ml-1.5 text-xs font-mono px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $this->selectedOption['code'] }}</span>
                    @endif
                @else
                    <span class="text-slate-400">{{ $placeholder !== '' ? $placeholder : __('components.select_option') }}</span>
                @endif
            </span>
            <span class="text-slate-400 text-xs shrink-0">▼</span>
        </button>

        @if($this->selectedOption)
            <button
                type="button"
                wire:click="clearSelection"
                title="{{ __('components.clear') }}"
                class="px-3 rounded-xl border-2 border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-300 font-semibold text-sm"
            >
                ✕
            </button>
        @endif
    </div>

    @if($this->selectedOption)
        <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-medium text-slate-600 dark:text-slate-300 bg-emerald-50/80 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 rounded-lg px-3 py-1.5">
            @if(!empty($this->selectedOption['mobile']))
                <span>📞 {{ $this->selectedOption['mobile'] }}</span>
            @endif
            @if(isset($this->selectedOption['outstanding']))
                <span class="tabular-nums">{{ __('components.outstanding') }}: <strong class="text-amber-700 dark:text-amber-400">Rs. {{ money($this->selectedOption['outstanding']) }}</strong></span>
            @endif
            @if(isset($this->selectedOption['credit_limit']))
                <span class="tabular-nums">{{ __('components.credit_limit') }}: <strong>Rs. {{ money($this->selectedOption['credit_limit']) }}</strong></span>
            @endif
            @if(isset($this->selectedOption['last_rate']))
                <span class="tabular-nums">{{ __('components.last_rate') }}: <strong>Rs. {{ money($this->selectedOption['last_rate']) }}</strong></span>
            @endif
        </div>
    @endif

    <div
        x-show="open"
        x-cloak
        class="absolute z-40 mt-1.5 w-full rounded-xl border-2 border-emerald-500 bg-white dark:bg-slate-900 shadow-xl overflow-hidden"
    >
        <div class="p-2 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70">
            <input
                x-ref="searchInput"
                type="text"
                wire:model.live.debounce.150ms="search"
                @keydown.arrow-down.prevent="moveDown({{ count($this->filteredOptions) }})"
                @keydown.arrow-up.prevent="moveUp({{ count($this->filteredOptions) }})"
                @keydown.enter.prevent.stop="selectActive()"
                @keydown.escape.prevent.stop="closeDropdown()"
                placeholder="{{ __('components.search_placeholder') }}"
                class="w-full px-3 py-2 text-base rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-emerald-600"
            />
        </div>

        <div x-ref="optionsList" class="max-h-64 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($this->filteredOptions as $index => $option)
                <button
                    type="button"
                    data-option-id="{{ $option['id'] }}"
                    wire:click="selectOption('{{ $option['id'] }}')"
                    @click="closeDropdown()"
                    @mouseenter="activeIndex = {{ $index }}"
                    :class="activeIndex === {{ $index }} ? 'bg-emerald-50 dark:bg-emerald-950/60' : ''"
                    class="w-full px-3.5 py-2.5 text-left hover:bg-emerald-50 dark:hover:bg-emerald-950/40 flex items-center justify-between gap-2"
                >
                    <div>
                        <div class="font-semibold text-slate-900 dark:text-slate-100 text-base">
                            {{ app()->getLocale() === 'hi' && !empty($option['name_hi']) ? $option['name_hi'] : $option['name'] }}
                        </div>
                        <div class="text-xs text-slate-500 dark:text-slate-400">
                            @if(!empty($option['code'])) <span>{{ $option['code'] }}</span> @endif
                            @if(!empty($option['mobile'])) <span class="ml-2">📞 {{ $option['mobile'] }}</span> @endif
                        </div>
                    </div>
                    @if(isset($option['outstanding']))
                        <span class="text-xs font-semibold tabular-nums px-2 py-1 rounded bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-300 shrink-0">
                            Rs. {{ money($option['outstanding']) }}
                        </span>
                    @endif
                </button>
            @empty
                <div class="px-4 py-4 text-sm text-center text-slate-500 dark:text-slate-400">
                    {{ __('components.no_options') }}
                </div>
            @endforelse
        </div>
    </div>
</div>
