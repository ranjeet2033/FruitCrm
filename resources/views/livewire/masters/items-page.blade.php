<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('m03.items') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Vegetables, Fruits, Packing Weights, Tare & Tax Settings</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('modules.show', ['module' => 'masters']) }}" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">← {{ __('menu.masters') }}</a>
            <button type="button" wire:click="openCreate" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs">+ Add Item</button>
        </div>
    </div>

    @if ($showForm)
        <form wire:submit.prevent="save" class="rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ $editingId ? 'Edit Item' : 'New Item' }}</h2>
                <button type="button" wire:click="$set('showForm', false)" class="text-xs font-semibold text-slate-500">✕ Close</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1">Item Name *</label>
                    <input type="text" wire:model="name" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Hindi Name (हिंदी)</label>
                    <input type="text" wire:model="name_hindi" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Code</label>
                    <input type="text" wire:model="code" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Group</label>
                    <select wire:model="group_id" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="">-- Group --</option>
                        @foreach ($groups as $g)
                            <option value="{{ $g->id }}">{{ $g->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Base Unit</label>
                    <select wire:model="base_unit_id" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="">-- Unit --</option>
                        @foreach ($units as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->short_name }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Pack Weight (kg)</label>
                    <input type="number" step="0.001" wire:model="default_pack_kg" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Tare / Crate (kg)</label>
                    <input type="number" step="0.001" wire:model="default_tare_kg" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Commission %</label>
                    <input type="number" step="0.01" wire:model="default_commission_percent" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Taxability</label>
                    <select wire:model="taxability" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="exempt">Exempt</option>
                        <option value="nil_rated">Nil Rated</option>
                        <option value="taxable">Taxable</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">GST %</label>
                    <input type="number" step="0.01" wire:model="gst_percent" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">HSN Code</label>
                    <input type="text" wire:model="hsn_code" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                </div>
                <div class="flex flex-wrap items-center gap-4 pt-5">
                    <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" wire:model="is_fruit" /> Fruit</label>
                    <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" wire:model="mandi_fee_applicable" /> Mandi Fee</label>
                    <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" wire:model="is_active" /> Active</label>
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">Cancel</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs">{{ $editingId ? 'Update Item' : 'Save Item' }}</button>
            </div>
        </form>
    @endif

    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search name, Hindi name, code..." class="w-full sm:w-80 rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            <select wire:model.live="groupFilter" class="rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="">All Groups</option>
                @foreach ($groups as $g)
                    <option value="{{ $g->id }}">{{ $g->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="statusFilter" class="rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="all">All Status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-left text-xs font-bold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Item</th>
                        <th class="px-4 py-3">Group / Unit</th>
                        <th class="px-4 py-3">Pack / Tare</th>
                        <th class="px-4 py-3">Comm %</th>
                        <th class="px-4 py-3">Tax</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($items as $item)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900 dark:text-white">{{ $item->name }}</div>
                                <div class="text-xs text-slate-500">{{ $item->name_hindi }} {{ $item->code ? '• ' . $item->code : '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                                {{ $item->group?->name ?? '-' }} / {{ $item->baseUnit?->short_name ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-xs tabular-nums">
                                {{ weight((float) ($item->default_pack_kg ?? 0)) }} / {{ weight((float) ($item->default_tare_kg ?? 0)) }}
                            </td>
                            <td class="px-4 py-3 text-xs tabular-nums">{{ number_format((float) ($item->default_commission_percent ?? 0), 2) }}%</td>
                            <td class="px-4 py-3 text-xs">{{ strtoupper((string) ($item->taxability ?? 'exempt')) }} ({{ (float) $item->gst_percent }}%)</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $item->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $item->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <button type="button" wire:click="openEdit({{ $item->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold">Edit</button>
                                <button type="button" wire:click="toggleActive({{ $item->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold">{{ $item->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">No items found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $items->links() }}</div>
    </div>
</div>
