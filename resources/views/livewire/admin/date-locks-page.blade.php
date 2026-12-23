<div class="space-y-6">
    {{-- Page Header --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('menu.date_locks') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Prevent Backdated Create / Edit / Delete on Locked Dates</p>
        </div>
        <a href="{{ route('settings.centre') }}"
           class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-sm font-semibold transition">
            &larr; Settings Centre
        </a>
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

    {{-- Add Lock Form --}}
    <form wire:submit.prevent="save" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Lock Till Date *</label>
            <input type="date" wire:model="locked_till_date" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
            @error('locked_till_date') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
        </div>
        <div class="sm:col-span-2">
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Reason</label>
            <input type="text" wire:model="reason" placeholder="Audit freeze / Day close" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
            @error('reason') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
        </div>
        <div>
            <button type="submit" wire:loading.attr="disabled"
                    class="w-full px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-sm font-bold transition">
                Lock Date
            </button>
        </div>
    </form>

    {{-- Filter & Table --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap gap-3 items-center justify-between">
            <input type="text" wire:model.live.debounce.200ms="search"
                   placeholder="Search by reason..."
                   class="w-full sm:w-80 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3.5 py-2.5 text-sm" />
            <select wire:model.live="statusFilter"
                    class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                <option value="all">All Statuses</option>
                <option value="locked">Locked Only</option>
                <option value="unlocked">Unlocked Only</option>
            </select>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-sm text-left">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-3">Locked Till</th>
                        <th class="px-4 py-3">Financial Year</th>
                        <th class="px-4 py-3">Reason</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                    @forelse ($locks as $dl)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 font-semibold text-slate-900 dark:text-slate-100">{{ dmy($dl->locked_till_date ?? $dl->lock_date) }}</td>
                            <td class="px-4 py-3 text-xs">{{ $dl->financialYear?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $dl->reason ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $dl->is_locked ? 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                                    {{ $dl->is_locked ? 'Locked' : 'Unlocked' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button type="button"
                                        wire:click="toggleLock({{ $dl->id }})"
                                        wire:confirm="{{ $dl->is_locked ? 'Unlock' : 'Lock' }} date {{ dmy($dl->locked_till_date ?? $dl->lock_date) }}?"
                                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-semibold transition">
                                    {{ $dl->is_locked ? 'Unlock' : 'Lock' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                No date locks configured.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($locks->hasPages())
            <div class="pt-2">{{ $locks->links() }}</div>
        @endif
    </div>
</div>
