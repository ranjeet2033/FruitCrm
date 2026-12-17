@props([
    'label' => null,
    'name' => null,
    'value' => null,
    'required' => false,
    'autofocus' => false,
])

@php
    $wireModel = $attributes->wire('model');
@endphp

<div
    x-data="{
        isoValue: @if($wireModel->value()) @entangle($wireModel) @else @js($value ?? now()->format('Y-m-d')) @endif,
        displayValue: '',
        init() {
            this.syncDisplayFromIso();
            this.$watch('isoValue', () => this.syncDisplayFromIso());
        },
        syncDisplayFromIso() {
            if (!this.isoValue) {
                this.displayValue = '';
                return;
            }
            if (/^\d{4}-\d{2}-\d{2}$/.test(this.isoValue)) {
                const [y, m, d] = this.isoValue.split('-');
                this.displayValue = `${d}-${m}-${y}`;
            } else {
                this.displayValue = this.isoValue;
            }
        },
        onTextInput(val) {
            const digits = val.replace(/\D/g, '').slice(0, 8);
            let out = digits;
            if (digits.length > 4) {
                out = `${digits.slice(0, 2)}-${digits.slice(2, 4)}-${digits.slice(4)}`;
            } else if (digits.length > 2) {
                out = `${digits.slice(0, 2)}-${digits.slice(2)}`;
            }
            this.displayValue = out;
            if (/^\d{2}-\d{2}-\d{4}$/.test(out)) {
                const [d, m, y] = out.split('-');
                this.isoValue = `${y}-${m}-${d}`;
            }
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
            type="text"
            inputmode="numeric"
            maxlength="10"
            x-model="displayValue"
            @input="onTextInput($event.target.value)"
            placeholder="{{ __('components.date_placeholder') }}"
            @if($autofocus) data-autofocus @endif
            {{ $attributes->whereDoesntStartWith('wire:model')->merge([
                'class' => 'w-full min-h-[46px] pl-3.5 pr-11 py-2.5 rounded-xl border-2 border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 tabular-nums text-base focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20',
            ]) }}
        />
        @if($name)
            <input type="hidden" name="{{ $name }}" :value="isoValue" />
        @endif
        <button
            type="button"
            tabindex="-1"
            @click="$refs.nativePicker.showPicker ? $refs.nativePicker.showPicker() : $refs.nativePicker.click()"
            class="absolute right-2.5 p-1.5 rounded-lg text-slate-500 hover:text-emerald-700 hover:bg-emerald-50 dark:hover:bg-slate-800"
            title="{{ __('components.date_placeholder') }}"
        >
            📅
        </button>
        <input
            x-ref="nativePicker"
            type="date"
            x-model="isoValue"
            tabindex="-1"
            class="sr-only"
        />
    </div>
</div>
