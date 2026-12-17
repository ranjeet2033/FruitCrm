@props([
    'label' => null,
    'name' => null,
    'value' => null,
    'unit' => null,
    'required' => false,
    'autofocus' => false,
])

@php
    $wireModel = $attributes->wire('model');
    $resolvedUnit = $unit ?? __('app.unit_kg');
@endphp

<div
    x-data="{
        rawValue: @if($wireModel->value()) @entangle($wireModel) @else @js($value ?? '') @endif,
        displayValue: '',
        init() {
            this.formatDisplay();
            this.$watch('rawValue', () => {
                if (document.activeElement !== this.$refs.input) {
                    this.formatDisplay();
                }
            });
        },
        formatDisplay() {
            if (this.rawValue === null || this.rawValue === undefined || this.rawValue === '') {
                this.displayValue = '';
                return;
            }
            this.displayValue = window.formatIndianNumber ? window.formatIndianNumber(this.rawValue, 3) : String(this.rawValue);
        },
        onFocus() {
            this.displayValue = this.rawValue === null || this.rawValue === undefined ? '' : String(this.rawValue);
            this.$nextTick(() => this.$refs.input.select());
        },
        onInput(val) {
            const sanitized = val.replace(/[^0-9.]/g, '');
            this.displayValue = sanitized;
            this.rawValue = sanitized === '' ? null : sanitized;
        },
        onBlur() {
            if (this.rawValue !== null && this.rawValue !== '' && !isNaN(Number(this.rawValue))) {
                this.rawValue = Number(this.rawValue).toFixed(3);
            }
            this.formatDisplay();
        }
    }"
    class="w-full"
>
    @if($label)
        <label class="block text-sm font-semibold text-slate-800 dark:text-slate-100 mb-1.5">
            {{ $label }}
            @if($required) <span class="text-rose-600">*</span> @endif
        </label>
    @endif

    <div class="relative flex items-center">
        <input
            x-ref="input"
            type="text"
            inputmode="decimal"
            x-model="displayValue"
            @focus="onFocus()"
            @input="onInput($event.target.value)"
            @blur="onBlur()"
            placeholder="0.000"
            @if($autofocus) data-autofocus @endif
            {{ $attributes->whereDoesntStartWith('wire:model')->merge([
                'class' => 'w-full min-h-[46px] pl-3.5 pr-16 py-2.5 text-right font-semibold tabular-nums rounded-xl border-2 border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-base focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20',
            ]) }}
        />
        <span class="absolute right-3.5 text-sm font-bold text-slate-500 dark:text-slate-400 select-none">
            {{ $resolvedUnit }}
        </span>
        @if($name)
            <input type="hidden" name="{{ $name }}" :value="rawValue" />
        @endif
    </div>
</div>
