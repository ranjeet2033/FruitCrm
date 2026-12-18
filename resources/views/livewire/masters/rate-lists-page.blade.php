<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('m03.rate_lists') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Customer Category Rate Lists & Item Rates</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('modules.show', ['module' => 'masters']) }}" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">← {{ __('menu.masters') }}</a>
            <button type="button" wire:click="openCreate" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs">+ New Rate List</button>
        </div>
    </div>

    @if ($showForm)
        <form wire:submit.prevent="save" class="rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div><label class="block text-xs font-bold mb-1">Rate List Name *</label><input type="text" wire:model="name" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">Description</label><input type="text" wire:model="description" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div class="flex items-center pt-5"><label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" wire:model="is_active" /> Active</label></div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">Cancel</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">{{ $editingId ? 'Update' : 'Save' }}</button>
            </div>
        </form>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-6 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search rate lists..." class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/80 text-left text-xs font-bold uppercase text-slate-500">
                        <tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Items</th><th class="px-4 py-3 text-right">Actions</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($rateLists as $rl)
                            <tr class="{{ $selectedListId === $rl->id ? 'bg-emerald-50/50 dark:bg-emerald-950/20' : '' }}">
                                <td class="px-4 py-3 font-semibold">{{ $rl->name }}</td>
                                <td class="px-4 py-3 text-xs">{{ $rl->items_count }} items</td>
                                <td class="px-4 py-3 text-right space-x-2">
                                    <button type="button" wire:click="selectList({{ $rl->id }})" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold">Rates</button>
                                    <button type="button" wire:click="openEdit({{ $rl->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold">Edit</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-8 text-center text-slate-400">No rate lists found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $rateLists->links() }}</div>
        </div>

        <div class="lg:col-span-6 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            @if ($selectedList)
                <h2 class="text-base font-bold">{{ $selectedList->name }} — Item Rates</h2>
                <form wire:submit.prevent="saveItemRate" class="flex flex-wrap gap-2 items-end">
                    <div class="flex-1 min-w-44">
                        <label class="block text-xs font-bold mb-1">Item</label>
                        <select wire:model="item_id" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                            <option value="">-- Select Item --</option>
                            @foreach ($allItems as $it)
                                <option value="{{ $it->id }}">{{ $it->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-32">
                        <label class="block text-xs font-bold mb-1">Rate (Rs)</label>
                        <input type="number" step="0.01" wire:model="item_rate" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    </div>
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-bold">Set Rate</button>
                </form>
                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800/80 text-left text-xs font-bold uppercase text-slate-500">
                            <tr><th class="px-4 py-2">Item</th><th class="px-4 py-2 text-right">Rate</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($selectedList->items as $rli)
                                <tr><td class="px-4 py-2">{{ $rli->item?->name ?? '-' }}</td><td class="px-4 py-2 text-right font-semibold tabular-nums">Rs {{ money((float) $rli->rate) }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="px-4 py-6 text-center text-slate-400">No item rates added yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-sm text-slate-400 py-10 text-center">Select a rate list on the left and click "Rates" to manage item prices.</p>
            @endif
        </div>
    </div>
</div>
