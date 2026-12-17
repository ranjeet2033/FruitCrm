<div
    x-data="{
        toasts: [],
        add(detail) {
            const id = Date.now() + Math.random();
            this.toasts.push({
                id,
                type: detail.type || 'success',
                message: detail.message || '',
            });
            setTimeout(() => this.remove(id), 4500);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        },
        init() {
            @if(session('success'))
                this.add({ type: 'success', message: @js(session('success')) });
            @endif
            @if(session('error'))
                this.add({ type: 'error', message: @js(session('error')) });
            @endif
            @if(session('warning'))
                this.add({ type: 'warning', message: @js(session('warning')) });
            @endif
        }
    }"
    @mandi-toast.window="add($event.detail || {})"
    class="fixed bottom-5 right-5 z-50 flex flex-col gap-2.5 max-w-sm w-full pointer-events-none no-print"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            :class="{
                'bg-emerald-700 border-emerald-500 text-white': toast.type === 'success',
                'bg-rose-700 border-rose-500 text-white': toast.type === 'error',
                'bg-amber-600 border-amber-400 text-white': toast.type === 'warning',
                'bg-slate-800 border-slate-600 text-white': toast.type === 'info',
            }"
            class="pointer-events-auto rounded-xl border-l-4 px-4 py-3.5 shadow-xl flex items-start justify-between gap-3"
        >
            <p class="text-sm font-semibold leading-snug" x-text="toast.message"></p>
            <button type="button" @click="remove(toast.id)" class="text-white/80 hover:text-white font-bold text-sm">✕</button>
        </div>
    </template>
</div>
