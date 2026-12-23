<div class="space-y-6">
    {{-- Page Header --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('menu.number_series') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Document Prefixes, Next Sequence &amp; Yearly Reset</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('settings.centre') }}"
               class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-sm font-semibold transition">
                &larr; Settings Centre
            </a>
            <button type="button" wire:click="openCreate"
                    class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition">
                + Add Series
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
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">
                    {{ $editingId ? 'Edit Number Series' : 'Add Number Series' }}
                </h2>
                <span class="text-xs font-mono px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                    Preview: {{ $prefix }}{{ str_pad((string) max(1, (int) $next_no), max(1, min(10, (int) $padding)), '0', STR_PAD_LEFT) }}
                </span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Doc Type *</label>
                    <input type="text" wire:model="doc_type" required placeholder="e.g. challan" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                    @error('doc_type') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Prefix</label>
                    <input type="text" wire:model.live="prefix" placeholder="e.g. CH-" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                    @error('prefix') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Next No *</label>
                    <input type="number" min="1" wire:model.live="next_no" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                    @error('next_no') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Padding (1-10) *</label>
                    <input type="number" min="1" max="10" wire:model.live="padding" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                    @error('padding') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div class="flex items-center gap-6 pt-6">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                        <input type="checkbox" wire:model="reset_yearly" class="rounded border-slate-300 text-emerald-600 h-4 w-4" /> Yearly
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                        <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-emerald-600 h-4 w-4" /> Active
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
                   placeholder="Search doc type or prefix..."
                   class="w-full sm:w-80 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3.5 py-2.5 text-sm" />
            <select wire:model.live="statusFilter"
                    class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                <option value="all">All Statuses</option>
                <option value="active">Active Only</option>
                <option value="inactive">Inactive Only</option>
            </select>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-sm text-left">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-3">Doc Type</th>
                        <th class="px-4 py-3">Prefix</th>
                        <th class="px-4 py-3">Next No</th>
                        <th class="px-4 py-3">Padding</th>
                        <th class="px-4 py-3">Preview</th>
                        <th class="px-4 py-3">Reset Yearly</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                    @forelse ($series as $ns)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 font-semibold uppercase text-xs text-slate-900 dark:text-slate-100">{{ $ns->doc_type }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $ns->prefix ?: '-' }}</td>
                            <td class="px-4 py-3 tabular-nums">{{ $ns->next_no }}</td>
                            <td class="px-4 py-3 tabular-nums">{{ $ns->padding }}</td>
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                                {{ $ns->prefix }}{{ str_pad((string) $ns->next_no, max(1, (int) $ns->padding), '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $ns->reset_yearly ? 'Yes' : 'No' }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $ns->is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300' }}">
                                    {{ $ns->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <x-mandi.edit-btn wire:click="openEdit({{ $ns->id }})" />
                                    <button type="button"
                                            wire:click="toggleActive({{ $ns->id }})"
                                            wire:confirm="{{ $ns->is_active ? 'Deactivate' : 'Activate' }} series {{ $ns->doc_type }}?"
                                            class="px-2.5 py-1 rounded-lg text-xs font-semibold {{ $ns->is_active ? 'bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-900/30 dark:text-rose-300' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-900/30 dark:text-emerald-300' }}">
                                        {{ $ns->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                No number series found. Click <strong>+ Add Series</strong> to create one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($series->hasPages())
            <div class="pt-2">{{ $series->links() }}</div>
        @endif
    </div>
</div>
