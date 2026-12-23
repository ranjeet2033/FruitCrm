<div class="space-y-5" x-data @scroll-to-item-form.window="window.scrollTo({ top: 0, behavior: 'smooth' })">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('m03.items') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Vegetables, Fruits, Packing Weights, Tare &amp; Tax Settings</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('modules.show', ['module' => 'masters']) }}" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">← {{ __('menu.masters') }}</a>
            <button type="button" wire:click="{{ $showForm ? '$set(\'showForm\', false)' : 'openCreate' }}" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs">
                {{ $showForm ? '✕ Close' : '+ Add Item' }}
            </button>
        </div>
    </div>

    @if ($showForm)
        <form wire:submit.prevent="save(false)" class="rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ $editingId ? 'Edit Item' : 'New Item' }}</h2>
                <button type="button" wire:click="$set('showForm', false)" class="text-xs font-semibold text-slate-500">✕ Close</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1">Item Name *</label>
                    <input type="text" maxlength="150" wire:model="name" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Hindi Name (हिंदी)</label>
                    <input type="text" maxlength="150" wire:model="name_hindi" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('name_hindi') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Code (auto if blank)</label>
                    <input type="text" maxlength="30" wire:model="code" placeholder="e.g. TOM01" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm uppercase" />
                    @error('code') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Group *</label>
                    <select wire:model="group_id" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="">-- Group --</option>
                        @foreach ($groups as $g)
                            <option value="{{ $g->id }}">{{ $g->name }}</option>
                        @endforeach
                    </select>
                    @error('group_id') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Base Unit *</label>
                    <select wire:model="base_unit_id" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="">-- Unit --</option>
                        @foreach ($units as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->short_name }})</option>
                        @endforeach
                    </select>
                    @error('base_unit_id') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Pack Weight (kg)</label>
                    <input type="number" step="0.001" min="0" wire:model="default_pack_kg" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('default_pack_kg') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Tare / Crate (kg)</label>
                    <input type="number" step="0.001" min="0" wire:model="default_tare_kg" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('default_tare_kg') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Commission %</label>
                    <input type="number" step="0.01" min="0" max="100" wire:model="default_commission_percent" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('default_commission_percent') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Taxability *</label>
                    <select wire:model.live="taxability" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="exempt">Exempt</option>
                        <option value="nil_rated">Nil Rated</option>
                        <option value="taxable">Taxable</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">GST % {{ $taxability === 'taxable' ? '*' : '' }}</label>
                    <input type="number" step="0.01" min="0" max="28" wire:model="gst_percent" {{ $taxability !== 'taxable' ? 'disabled' : '' }} class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('gst_percent') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">HSN Code {{ $taxability === 'taxable' ? '*' : '(4/6/8 digits)' }}</label>
                    <input type="text" maxlength="8" inputmode="numeric" wire:model="hsn_code" placeholder="e.g. 0702" {{ $taxability === 'taxable' ? 'required' : '' }} class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('hsn_code') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div class="flex flex-wrap items-center gap-4 pt-5">
                    <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" wire:model="is_fruit" /> Fruit</label>
                    <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" wire:model="mandi_fee_applicable" /> Mandi Fee</label>
                    <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" wire:model="is_active" /> Active</label>
                </div>
            </div>
            <div class="flex flex-wrap justify-end gap-2">
                <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">Cancel</button>
                @if (! $editingId)
                    <button type="button" wire:click="save(true)" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold">Save &amp; New</button>
                @endif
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
                <thead>
                    <tr>
                        <th class="text-left">Code</th>
                        <th class="text-left">Item</th>
                        <th class="text-left">Group / Unit</th>
                        <th class="text-left">Pack / Tare</th>
                        <th class="text-left">Comm %</th>
                        <th class="text-left">Tax</th>
                        <th class="text-right">Status &amp; Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        @php
                            $taxStr = $item->taxability instanceof \BackedEnum
                                ? (string) $item->taxability->value
                                : (string) ($item->taxability ?? 'exempt');
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-mono text-xs font-bold border border-slate-200 dark:border-slate-700">
                                    {{ $item->code }}
                                </span>
                            </td>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-lg {{ $item->is_fruit ? 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' }} flex items-center justify-center font-extrabold text-xs shrink-0">
                                        {{ mb_strtoupper(mb_substr($item->name ?? 'I', 0, 1)) }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ $item->name }}</div>
                                        @if ($item->name_hindi)
                                            <div class="text-xs text-slate-500 dark:text-slate-400">{{ $item->name_hindi }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="text-xs text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                {{ $item->group?->name ?? '-' }} / {{ $item->baseUnit?->short_name ?? '-' }}
                            </td>
                            <td class="text-xs tabular-nums whitespace-nowrap">
                                {{ weight((float) ($item->default_pack_kg ?? 0)) }} / {{ weight((float) ($item->default_tare_kg ?? 0)) }}
                            </td>
                            <td class="text-xs tabular-nums whitespace-nowrap">{{ number_format((float) ($item->default_commission_percent ?? 0), 2) }}%</td>
                            <td class="text-xs whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full font-bold {{ $taxStr === 'taxable' ? 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                                    {{ strtoupper($taxStr) }} ({{ (float) $item->gst_percent }}%)
                                </span>
                            </td>
                            <td class="text-right space-x-2 whitespace-nowrap">
                                <button type="button" wire:click="openEdit({{ $item->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-emerald-500 hover:text-emerald-700 transition">Edit</button>
                                <button type="button" wire:click="toggleActive({{ $item->id }})" class="px-2.5 py-1 rounded-full text-xs font-bold border {{ $item->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800' : 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800' }}">
                                    {{ $item->is_active ? 'Active' : 'Inactive' }}
                                </button>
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
