<div class="space-y-5" x-data @scroll-to-ratelist-form.window="window.scrollTo({ top: 0, behavior: 'smooth' })">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('m03.rate_lists') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Customer Category Rate Lists &amp; Item Rates</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('modules.show', ['module' => 'masters']) }}" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">← {{ __('menu.masters') }}</a>
            <button type="button" wire:click="{{ $showForm ? '$set(\'showForm\', false)' : 'openCreate' }}" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs">
                {{ $showForm ? '✕ Close' : '+ New Rate List' }}
            </button>
        </div>
    </div>

    @if ($showForm)
        <form wire:submit.prevent="save" class="rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ $editingId ? 'Edit Rate List' : 'New Rate List' }}</h2>
                <button type="button" wire:click="$set('showForm', false)" class="text-xs font-semibold text-slate-500">✕ Close</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1">Rate List Name *</label>
                    <input type="text" maxlength="120" wire:model="name" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Description</label>
                    <input type="text" maxlength="255" wire:model="description" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('description') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div class="flex items-center pt-5">
                    <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" wire:model="is_active" /> Active</label>
                </div>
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
                    <thead>
                        <tr>
                            <th class="text-left">Name</th>
                            <th class="text-left">Items</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rateLists as $rl)
                            <tr class="{{ $selectedListId === $rl->id ? 'bg-emerald-50/70 dark:bg-emerald-950/30' : '' }}">
                                <td>
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $rl->name }}</div>
                                    @if ($rl->description)
                                        <div class="text-xs text-slate-500">{{ $rl->description }}</div>
                                    @endif
                                </td>
                                <td class="text-xs whitespace-nowrap">{{ $rl->items_count }} items</td>
                                <td class="text-right space-x-1.5 whitespace-nowrap">
                                    <button type="button" wire:click="selectList({{ $rl->id }})" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">Rates</button>
                                    <x-mandi.edit-btn wire:click="openEdit({{ $rl->id }})" />
                                    <x-mandi.status-btn :active="(bool) $rl->is_active" wire:click="toggleActive({{ $rl->id }})" />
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
                <form wire:submit.prevent="saveItemRate" class="flex flex-wrap gap-2 items-start">
                    <div class="flex-1 min-w-44">
                        <label class="block text-xs font-bold mb-1">Item *</label>
                        <select wire:model="item_id" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                            <option value="">-- Select Item --</option>
                            @foreach ($allItems as $it)
                                <option value="{{ $it->id }}">{{ $it->name }}</option>
                            @endforeach
                        </select>
                        @error('item_id') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div class="w-32">
                        <label class="block text-xs font-bold mb-1">Rate (Rs) *</label>
                        <input type="number" step="0.01" min="0" wire:model="item_rate" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                        @error('item_rate') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div class="pt-5">
                        <button type="submit" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">Set Rate</button>
                    </div>
                </form>
                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr>
                                <th class="text-left">Item</th>
                                <th class="text-right">Rate</th>
                                <th class="text-right">Remove</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($selectedList->items as $rli)
                                <tr>
                                    <td class="font-semibold">{{ $rli->item?->name ?? '-' }}</td>
                                    <td class="text-right font-bold tabular-nums">Rs {{ money((float) $rli->rate) }}</td>
                                    <td class="text-right space-x-1 whitespace-nowrap">
                                        <x-mandi.edit-btn title="Edit Rate" wire:click="editItemRate({{ $rli->item_id }}, '{{ number_format((float) $rli->rate, 2, '.', '') }}')" />
                                        <button type="button" title="Remove" wire:click="removeItemRate({{ $rli->id }})" class="px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-bold">✕</button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-4 py-6 text-center text-slate-400">No item rates added yet.</td></tr>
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
