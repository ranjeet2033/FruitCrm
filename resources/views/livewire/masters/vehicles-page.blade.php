<div class="space-y-5" x-data @scroll-to-vehicle-form.window="window.scrollTo({ top: 0, behavior: 'smooth' })">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('m03.vehicles') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Incoming &amp; Outgoing Trucks, Drivers &amp; Default Freight</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('modules.show', ['module' => 'masters']) }}" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">← {{ __('menu.masters') }}</a>
            <button type="button" wire:click="{{ $showForm ? '$set(\'showForm\', false)' : 'openCreate' }}" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs">
                {{ $showForm ? '✕ Close' : '+ Add Vehicle' }}
            </button>
        </div>
    </div>

    @if ($showForm)
        <form wire:submit.prevent="save" class="rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ $editingId ? 'Edit Vehicle' : 'New Vehicle' }}</h2>
                <button type="button" wire:click="$set('showForm', false)" class="text-xs font-semibold text-slate-500">✕ Close</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1">Vehicle No *</label>
                    <input type="text" maxlength="20" wire:model="number" required placeholder="e.g. MP09AB1234" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm uppercase" />
                    @error('number') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Type *</label>
                    <input type="text" maxlength="40" wire:model="type" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('type') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Driver Name</label>
                    <input type="text" maxlength="120" wire:model="driver_name" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('driver_name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Driver Mobile</label>
                    <input type="tel" maxlength="20" wire:model="driver_mobile" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('driver_mobile') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold">Transporter</label>
                        <button type="button" wire:click="$toggle('showQuickTransporter')" class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400 hover:underline">
                            {{ $showQuickTransporter ? 'Cancel' : '+ Add Transporter' }}
                        </button>
                    </div>
                    <select wire:model="transporter_id" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="">-- Select --</option>
                        @foreach ($transporters as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </select>
                    @error('transporter_id') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    @if ($showQuickTransporter)
                        <div class="mt-2 flex gap-1.5">
                            <input type="text" maxlength="120" wire:model="newTransporterName" placeholder="Transporter name..." class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs" />
                            <button type="button" wire:click="createQuickTransporter" class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold shrink-0">Add</button>
                        </div>
                        @error('newTransporterName') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Default Freight (Rs) *</label>
                    <input type="number" step="0.01" min="0" wire:model="default_freight" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('default_freight') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Owner</label>
                    <input type="text" maxlength="120" wire:model="owner" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                    @error('owner') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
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

    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search vehicle number, driver..." class="w-full sm:w-80 rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-sm">
                <thead>
                    <tr>
                        <th class="text-left">Vehicle No</th>
                        <th class="text-left">Driver</th>
                        <th class="text-left">Transporter</th>
                        <th class="text-left">Default Freight</th>
                        <th class="text-right">Status &amp; Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vehicles as $v)
                        <tr>
                            <td class="whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-mono text-xs font-bold border border-slate-200 dark:border-slate-700">
                                    {{ $v->number }}
                                </span>
                                <span class="ml-1.5 text-xs text-slate-500">({{ $v->type }})</span>
                            </td>
                            <td class="text-xs">{{ $v->driver_name ?? '-' }} {{ $v->driver_mobile ? '• ' . $v->driver_mobile : '' }}</td>
                            <td class="text-xs">{{ $v->transporter?->name ?? '-' }}</td>
                            <td class="tabular-nums font-semibold">Rs {{ money((float) $v->default_freight) }}</td>
                            <td class="text-right space-x-2 whitespace-nowrap">
                                <button type="button" wire:click="openEdit({{ $v->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-emerald-500 hover:text-emerald-700 transition">Edit</button>
                                <button type="button" wire:click="toggleActive({{ $v->id }})" class="px-2.5 py-1 rounded-full text-xs font-bold border {{ $v->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800' : 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800' }}">
                                    {{ $v->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">No vehicles found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $vehicles->links() }}</div>
    </div>
</div>
