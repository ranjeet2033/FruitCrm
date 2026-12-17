<div
    x-data="{
        open: false,
        title: '{{ __('components.confirm_title') }}',
        message: '{{ __('components.confirm_message') }}',
        eventName: null,
        payload: null,
        danger: true,
        openModal(detail = {}) {
            this.title = detail.title || '{{ __('components.confirm_title') }}';
            this.message = detail.message || '{{ __('components.confirm_message') }}';
            this.eventName = detail.eventName || null;
            this.payload = detail.payload || {};
            this.danger = detail.danger !== undefined ? Boolean(detail.danger) : true;
            this.open = true;
        },
        confirm() {
            if (this.eventName && window.Livewire) {
                window.Livewire.dispatch(this.eventName, this.payload);
            }
            this.open = false;
        }
    }"
    @mandi-confirm.window="openModal($event.detail || {})"
    @keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs no-print"
>
    <div
        @click.outside="open = false"
        class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl p-6 space-y-4"
    >
        <div class="flex items-start gap-3">
            <div :class="danger ? 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300' : 'bg-amber-100 text-amber-700'"
                 class="w-11 h-11 rounded-xl flex items-center justify-center text-xl shrink-0">
                ⚠
            </div>
            <div>
                <h3 class="text-lg font-bold text-slate-900 dark:text-white" x-text="title"></h3>
                <p class="mt-1 text-base text-slate-600 dark:text-slate-300" x-text="message"></p>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <button
                type="button"
                @click="open = false"
                class="min-h-[44px] px-5 py-2.5 rounded-xl border-2 border-slate-300 dark:border-slate-600 font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800"
            >
                {{ __('components.confirm_no') }}
            </button>
            <button
                type="button"
                @click="confirm()"
                :class="danger ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700'"
                class="min-h-[44px] px-5 py-2.5 rounded-xl font-semibold text-white shadow-sm"
            >
                {{ __('components.confirm_yes') }}
            </button>
        </div>
    </div>
</div>
