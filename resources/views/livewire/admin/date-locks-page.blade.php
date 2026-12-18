<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('menu.date_locks') }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Prevent Backdated Create / Edit / Delete on Locked Dates</p>
    </div>

    <form wire:submit.prevent="save" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
        <div><label class="block text-xs font-bold mb-1">Lock Till Date *</label><input type="date" wire:model="locked_till_date" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
        <div class="sm:col-span-2"><label class="block text-xs font-bold mb-1">Reason</label><input type="text" wire:model="reason" placeholder="Audit freeze / Day close" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
        <div><button type="submit" class="w-full px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">Lock Date</button></div>
    </form>

    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-left text-xs font-bold uppercase text-slate-500">
                    <tr><th class="px-4 py-3">Locked Till</th><th class="px-4 py-3">Reason</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($locks as $dl)
                        <tr>
                            <td class="px-4 py-3 font-semibold">{{ dmy($dl->locked_till_date ?? $dl->lock_date) }}</td>
                            <td class="px-4 py-3 text-xs">{{ $dl->reason ?? '-' }}</td>
                            <td class="px-4 py-3"><span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $dl->is_locked ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600' }}">{{ $dl->is_locked ? 'Locked' : 'Unlocked' }}</span></td>
                            <td class="px-4 py-3 text-right"><button type="button" wire:click="toggleLock({{ $dl->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold">{{ $dl->is_locked ? 'Unlock' : 'Lock' }}</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">No date locks configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $locks->links() }}</div>
    </div>
</div>
