<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('m03.charges') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Commission, Mandi Fee, Hammali, Tulai, Freight, Laga Rules</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('modules.show', ['module' => 'masters']) }}" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">← {{ __('menu.masters') }}</a>
            <button type="button" wire:click="openCreate" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs">+ Add Charge</button>
        </div>
    </div>

    @if ($showForm)
        <form wire:submit.prevent="save" class="rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div><label class="block text-xs font-bold mb-1">Name *</label><input type="text" wire:model="name" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">Hindi Name</label><input type="text" wire:model="name_hindi" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div>
                    <label class="block text-xs font-bold mb-1">Applies To *</label>
                    <select wire:model="applies_to" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="supplier">Supplier</option>
                        <option value="customer">Customer</option>
                        <option value="both">Both</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Basis *</label>
                    <select wire:model="basis" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="per_crate">Per Crate</option>
                        <option value="per_kg">Per KG</option>
                        <option value="percent_of_amount">% of Amount</option>
                        <option value="fixed">Fixed</option>
                    </select>
                </div>
                <div><label class="block text-xs font-bold mb-1">Default Value *</label><input type="number" step="0.01" wire:model="value" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div>
                    <label class="block text-xs font-bold mb-1">Ledger Account</label>
                    <select wire:model="account_head_id" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="">-- Optional --</option>
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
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
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-left text-xs font-bold uppercase text-slate-500">
                    <tr><th class="px-4 py-3">Charge</th><th class="px-4 py-3">Applies To</th><th class="px-4 py-3">Basis</th><th class="px-4 py-3">Value</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($charges as $c)
                        <tr>
                            <td class="px-4 py-3 font-semibold">{{ $c->name }} <span class="text-xs text-slate-400">{{ $c->name_hindi }}</span></td>
                            <td class="px-4 py-3 text-xs uppercase">{{ $c->applies_to instanceof \BackedEnum ? $c->applies_to->value : $c->applies_to }}</td>
                            <td class="px-4 py-3 text-xs">{{ str_replace('_', ' ', $c->basis instanceof \BackedEnum ? $c->basis->value : (string) $c->basis) }}</td>
                            <td class="px-4 py-3 tabular-nums font-semibold">{{ number_format((float) $c->value, 2) }}</td>
                            <td class="px-4 py-3"><span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $c->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $c->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <button type="button" wire:click="openEdit({{ $c->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold">Edit</button>
                                <button type="button" wire:click="toggleActive({{ $c->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold">{{ $c->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No charges found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $charges->links() }}</div>
    </div>
</div>
