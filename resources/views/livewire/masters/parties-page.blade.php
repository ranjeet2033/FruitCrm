<div class="space-y-5" x-data @scroll-to-party-form.window="window.scrollTo({ top: 0, behavior: 'smooth' })">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('m03.parties') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('m03.masters_directory_desc') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('modules.show', ['module' => 'masters']) }}" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">
                ← {{ __('menu.masters') }}
            </a>
            <button type="button" wire:click="{{ $showCreate ? '$set(\'showCreate\', false)' : 'openCreate' }}" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs">
                {{ $showCreate ? '✕ Close' : '+ Add Party' }}
            </button>
        </div>
    </div>

    @if ($showCreate)
        <form wire:submit.prevent="saveParty(false)" class="rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ $editingId ? 'Edit Party' : 'New Party' }}</h2>
                <button type="button" wire:click="$set('showCreate', false)" class="text-xs font-semibold text-slate-500">✕ Close</button>
            </div>

            @if ($duplicateWarning)
                <div class="rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-950/40 px-4 py-2.5 text-xs font-bold text-amber-800 dark:text-amber-200">
                    ⚠️ {{ $duplicateWarning }}
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1">Type *</label>
                    <select wire:model="type" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="customer">Customer (ग्राहक)</option>
                        <option value="supplier">Supplier (किसान)</option>
                        <option value="both">Both (दोनों)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Name *</label>
                    <input type="text" wire:model="name" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Hindi Name (हिंदी)</label>
                    <input type="text" wire:model="nameHindi" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Shop / Firm Name</label>
                    <input type="text" wire:model="shopName" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Mobile *</label>
                    <input type="tel" maxlength="20" wire:model.live.debounce.300ms="mobile" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('mobile') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">WhatsApp No</label>
                    <input type="tel" maxlength="20" wire:model="whatsappNo" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('whatsappNo') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">City / Village</label>
                    <input type="text" maxlength="120" wire:model="villageCity" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('villageCity') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold">Area</label>
                        <button type="button" wire:click="$toggle('showQuickArea')" class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400 hover:underline">
                            {{ $showQuickArea ? 'Cancel' : '+ Add Area' }}
                        </button>
                    </div>
                    <select wire:model="areaId" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="">-- Area --</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area->id }}">{{ $area->name }}</option>
                        @endforeach
                    </select>
                    @if ($showQuickArea)
                        <div class="mt-2 flex gap-1.5">
                            <input type="text" maxlength="120" wire:model="newAreaName" placeholder="New area name..." class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs" />
                            <button type="button" wire:click="createQuickArea" class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold shrink-0">Add</button>
                        </div>
                        @error('newAreaName') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Opening Balance</label>
                    <div class="flex gap-1">
                        <input type="number" step="0.01" wire:model="openingBalance" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                        <select wire:model="drCr" class="w-20 rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                            <option value="dr">Dr</option>
                            <option value="cr">Cr</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Credit Limit (Rs)</label>
                    <input type="number" step="0.01" wire:model="creditLimit" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Credit Days</label>
                    <input type="number" wire:model="creditDays" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">GSTIN / Supplier Comm %</label>
                    <div class="flex gap-1">
                        <input type="text" maxlength="20" wire:model="gstin" placeholder="GSTIN" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                        <input type="number" step="0.01" wire:model="defaultCommissionPercent" title="Supplier Commission %" class="w-24 rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    </div>
                    @error('gstin') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    @error('defaultCommissionPercent') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                <button type="button" wire:click="$set('showCreate', false)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">Cancel</button>
                @if (! $editingId)
                    <button type="button" wire:click="saveParty(true)" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold">Save &amp; New</button>
                @endif
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">{{ $editingId ? 'Update Party' : 'Save Party' }}</button>
            </div>
        </form>
    @endif

    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap gap-3">
            <input type="search" wire:model.live.debounce.200ms="search" placeholder="Search name, code, or mobile..." class="flex-1 min-w-[220px] rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            <select wire:model.live="typeFilter" class="rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="">All Types</option>
                <option value="customer">Customer</option>
                <option value="supplier">Supplier</option>
                <option value="both">Both</option>
            </select>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="p-3 text-left">Code</th>
                        <th class="p-3 text-left">Name</th>
                        <th class="p-3 text-left">Type</th>
                        <th class="p-3 text-left">Mobile</th>
                        <th class="p-3 text-left">Area</th>
                        <th class="p-3 text-right">Status &amp; Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($parties as $p)
                        @php
                            $ptype = $p->type?->value ?? (string) $p->type;
                            $typeBadge = match ($ptype) {
                                'supplier' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800',
                                'both' => 'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-950/60 dark:text-violet-300 dark:border-violet-800',
                                default => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/60 dark:text-sky-300 dark:border-sky-800',
                            };
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-mono text-xs font-bold border border-slate-200 dark:border-slate-700">
                                    {{ $p->code }}
                                </span>
                            </td>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 flex items-center justify-center font-extrabold text-xs shrink-0">
                                        {{ mb_strtoupper(mb_substr($p->name ?? 'P', 0, 1)) }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ $p->display_name }}</div>
                                        @if ($p->shop_name || $p->village_city)
                                            <div class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ $p->shop_name ?: $p->village_city }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border capitalize {{ $typeBadge }}">
                                    {{ $ptype }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap tabular-nums font-medium">{{ $p->mobile }}</td>
                            <td>{{ $p->area?->name ?? '-' }}</td>
                            <td class="text-right space-x-2 whitespace-nowrap">
                                <button type="button" wire:click="openEdit({{ $p->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-emerald-500 hover:text-emerald-700 transition">
                                    Edit
                                </button>
                                <button type="button" wire:click="toggleActive({{ $p->id }})" class="px-2.5 py-1 rounded-full text-xs font-bold border {{ $p->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800' : 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800' }}">
                                    {{ $p->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-6 text-center text-slate-400">No parties found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $parties->links() }}</div>
    </div>
</div>
