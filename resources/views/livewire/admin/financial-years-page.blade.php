<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('menu.financial_years') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Create, Switch Current & Lock Financial Years</p>
        </div>
        <button type="button" wire:click="$toggle('showForm')" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs">+ New Financial Year</button>
    </div>

    @if ($showForm)
        <form wire:submit.prevent="save" class="rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div><label class="block text-xs font-bold mb-1">Name (e.g. 2027-28) *</label><input type="text" wire:model="name" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">Start Date *</label><input type="date" wire:model="start_date" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">End Date *</label><input type="date" wire:model="end_date" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div class="flex items-center pt-5"><label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" wire:model="is_current" /> Set as Current</label></div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">Cancel</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-bold">Save</button>
            </div>
        </form>
    @endif

    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-left text-xs font-bold uppercase text-slate-500">
                    <tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Period</th><th class="px-4 py-3">Current</th><th class="px-4 py-3">Lock</th><th class="px-4 py-3 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($years as $fy)
                        <tr>
                            <td class="px-4 py-3 font-semibold">{{ $fy->name }}</td>
                            <td class="px-4 py-3 text-xs">{{ dmy($fy->start_date) }} to {{ dmy($fy->end_date) }}</td>
                            <td class="px-4 py-3 text-xs">{!! $fy->is_current ? '<span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold">Current</span>' : '-' !!}</td>
                            <td class="px-4 py-3 text-xs">{!! $fy->is_locked ? '<span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 font-semibold">Locked</span>' : '<span class="text-slate-500">Open</span>' !!}</td>
                            <td class="px-4 py-3 text-right space-x-2">
                                @if (! $fy->is_current)
                                    <button type="button" wire:click="makeCurrent({{ $fy->id }})" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold">Set Current</button>
                                @endif
                                <button type="button" wire:click="toggleLock({{ $fy->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold">{{ $fy->is_locked ? 'Unlock' : 'Lock' }}</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $years->links() }}</div>
    </div>
</div>
