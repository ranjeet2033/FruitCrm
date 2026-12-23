<div class="space-y-5" x-data @scroll-to-charge-form.window="window.scrollTo({ top: 0, behavior: 'smooth' })">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('m03.charges') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Commission, Mandi Fee, Hammali, Tulai, Freight &amp; Laga Rules</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('modules.show', ['module' => 'masters']) }}" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">← {{ __('menu.masters') }}</a>
            <button type="button" wire:click="{{ $showForm ? '$set(\'showForm\', false)' : 'openCreate' }}" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs">
                {{ $showForm ? '✕ Close' : '+ Add Charge' }}
            </button>
        </div>
    </div>

    @if ($showForm)
        <form wire:submit.prevent="save" class="rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ $editingId ? 'Edit Charge' : 'New Charge' }}</h2>
                <button type="button" wire:click="$set('showForm', false)" class="text-xs font-semibold text-slate-500">✕ Close</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1">Name *</label>
                    <input type="text" maxlength="120" wire:model="name" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Hindi Name</label>
                    <input type="text" maxlength="120" wire:model="name_hindi" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('name_hindi') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Applies To *</label>
                    <select wire:model="applies_to" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="supplier">Supplier</option>
                        <option value="customer">Customer</option>
                        <option value="both">Both</option>
                    </select>
                    @error('applies_to') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Basis *</label>
                    <select wire:model.live="basis" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="per_crate">Per Crate</option>
                        <option value="per_kg">Per KG</option>
                        <option value="percent_of_amount">% of Amount</option>
                        <option value="fixed">Fixed</option>
                    </select>
                    @error('basis') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Default Value {{ $basis === 'percent_of_amount' ? '(%)' : '(Rs)' }} *</label>
                    <input type="number" step="0.01" min="0" {{ $basis === 'percent_of_amount' ? 'max=100' : '' }} wire:model="value" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('value') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Ledger Account</label>
                    <select wire:model="account_head_id" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="">-- Optional --</option>
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                    @error('account_head_id') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div class="flex items-center gap-4 pt-5">
                    <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" wire:model="default_on" /> Default On</label>
                    <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" wire:model="is_active" /> Active</label>
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">Cancel</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">{{ $editingId ? 'Update' : 'Save' }}</button>
            </div>
        </form>
    @endif

    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search charge name..." class="w-full sm:w-80 rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-sm">
                <thead>
                    <tr>
                        <th class="text-left">Charge</th>
                        <th class="text-left">Applies To</th>
                        <th class="text-left">Basis</th>
                        <th class="text-left">Value</th>
                        <th class="text-right">Status &amp; Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($charges as $c)
                        @php
                            $appliesStr = $c->applies_to instanceof \BackedEnum ? (string) $c->applies_to->value : (string) $c->applies_to;
                            $basisStr = $c->basis instanceof \BackedEnum ? (string) $c->basis->value : (string) $c->basis;
                        @endphp
                        <tr>
                            <td>
                                <div class="font-bold text-slate-900 dark:text-white">{{ $c->name }}</div>
                                @if ($c->name_hindi)
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $c->name_hindi }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border capitalize bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700">
                                    {{ $appliesStr }}
                                </span>
                            </td>
                            <td class="text-xs capitalize whitespace-nowrap">{{ str_replace('_', ' ', $basisStr) }}</td>
                            <td class="tabular-nums font-bold whitespace-nowrap">
                                {{ $basisStr === 'percent_of_amount' ? number_format((float) $c->value, 2) . '%' : 'Rs ' . number_format((float) $c->value, 2) }}
                            </td>
                            <td class="text-right space-x-1.5 whitespace-nowrap">
                                <x-mandi.edit-btn wire:click="openEdit({{ $c->id }})" />
                                <x-mandi.status-btn :active="(bool) $c->is_active" wire:click="toggleActive({{ $c->id }})" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">No charges found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $charges->links() }}</div>
    </div>
</div>
