<div class="space-y-6">
    {{-- Page Header --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('menu.financial_years') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Create, Switch Current &amp; Lock Financial Years</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('settings.centre') }}"
               class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-sm font-semibold transition">
                &larr; Settings Centre
            </a>
            <button type="button" wire:click="openCreate"
                    class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition">
                + New Financial Year
            </button>
        </div>
    </div>

    {{-- Error Banner --}}
    @if ($errors->any())
        <div class="bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 rounded-xl p-4 text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form --}}
    @if ($showForm)
        <form wire:submit.prevent="save" class="rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-slate-900 p-5 shadow-sm space-y-4">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">
                {{ $editingId ? 'Edit Financial Year' : 'New Financial Year' }}
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Name (e.g. 2027-28) *</label>
                    <input type="text" wire:model="name" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                    @error('name') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Start Date *</label>
                    <input type="date" wire:model="start_date" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                    @error('start_date') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">End Date *</label>
                    <input type="date" wire:model="end_date" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                    @error('end_date') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div class="flex items-center pt-6">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                        <input type="checkbox" wire:model="is_current" class="rounded border-slate-300 text-emerald-600 h-4 w-4" /> Set as Current
                    </label>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="$set('showForm', false)"
                        class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                    Cancel
                </button>
                <button type="submit" wire:loading.attr="disabled"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-sm font-bold transition">
                    {{ $editingId ? 'Update' : 'Save' }}
                </button>
            </div>
        </form>
    @endif

    {{-- Filter & Table --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap gap-3 items-center justify-between">
            <input type="text" wire:model.live.debounce.200ms="search"
                   placeholder="Search financial year (e.g. 2026-27)..."
                   class="w-full sm:w-80 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3.5 py-2.5 text-sm" />
            <select wire:model.live="statusFilter"
                    class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                <option value="all">All Statuses</option>
                <option value="open">Open Only</option>
                <option value="locked">Locked Only</option>
                <option value="closed">Closed Only</option>
            </select>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-sm text-left">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Period</th>
                        <th class="px-4 py-3">Current</th>
                        <th class="px-4 py-3">Lock</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                    @forelse ($years as $fy)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 font-semibold text-slate-900 dark:text-slate-100">{{ $fy->name }}</td>
                            <td class="px-4 py-3 text-xs">{{ dmy($fy->start_date) }} to {{ dmy($fy->end_date) }}</td>
                            <td class="px-4 py-3 text-xs">
                                @if ($fy->is_current)
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 font-semibold">Current</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @if ($fy->is_locked)
                                    <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300 font-semibold">Locked</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 font-semibold">Open</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs capitalize">
                                {{ $fy->is_closed ? 'Closed' : ($fy->status ?? 'Open') }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <x-mandi.edit-btn wire:click="openEdit({{ $fy->id }})" />
                                    @if (! $fy->is_current)
                                        <button type="button"
                                                wire:click="makeCurrent({{ $fy->id }})"
                                                wire:confirm="Switch active financial year to {{ $fy->name }}?"
                                                class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 dark:bg-emerald-600 dark:hover:bg-emerald-700 text-white text-xs font-semibold transition">
                                            Set Current
                                        </button>
                                    @endif
                                    <button type="button"
                                            wire:click="toggleLock({{ $fy->id }})"
                                            wire:confirm="{{ $fy->is_locked ? 'Unlock' : 'Lock' }} financial year {{ $fy->name }}?"
                                            class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-semibold transition">
                                        {{ $fy->is_locked ? 'Unlock' : 'Lock' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                No financial years found. Click <strong>+ New Financial Year</strong> to create one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($years->hasPages())
            <div class="pt-2">{{ $years->links() }}</div>
        @endif
    </div>
</div>
