<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('m03.vehicles') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Incoming & Outgoing Trucks, Drivers & Default Freight</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('modules.show', ['module' => 'masters']) }}" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">← {{ __('menu.masters') }}</a>
            <button type="button" wire:click="openCreate" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs">+ Add Vehicle</button>
        </div>
    </div>

    @if ($showForm)
        <form wire:submit.prevent="save" class="rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div><label class="block text-xs font-bold mb-1">Vehicle No *</label><input type="text" wire:model="number" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />@error('number') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror</div>
                <div><label class="block text-xs font-bold mb-1">Type</label><input type="text" wire:model="type" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">Driver Name</label><input type="text" wire:model="driver_name" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">Driver Mobile</label><input type="text" wire:model="driver_mobile" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div>
                    <label class="block text-xs font-bold mb-1">Transporter</label>
                    <select wire:model="transporter_id" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="">-- Select --</option>
                        @foreach ($transporters as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="block text-xs font-bold mb-1">Default Freight (Rs)</label><input type="number" step="0.01" wire:model="default_freight" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">Owner</label><input type="text" wire:model="owner" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div class="flex items-center pt-5"><label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" wire:model="is_active" /> Active</label></div>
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
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-left text-xs font-bold uppercase text-slate-500">
                    <tr><th class="px-4 py-3">Vehicle No</th><th class="px-4 py-3">Driver</th><th class="px-4 py-3">Transporter</th><th class="px-4 py-3">Default Freight</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($vehicles as $v)
                        <tr>
                            <td class="px-4 py-3 font-semibold">{{ $v->number }} <span class="text-xs text-slate-500">({{ $v->type }})</span></td>
                            <td class="px-4 py-3 text-xs">{{ $v->driver_name ?? '-' }} {{ $v->driver_mobile ? '• ' . $v->driver_mobile : '' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $v->transporter?->name ?? '-' }}</td>
                            <td class="px-4 py-3 tabular-nums">Rs {{ money((float) $v->default_freight) }}</td>
                            <td class="px-4 py-3"><span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $v->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $v->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <button type="button" wire:click="openEdit({{ $v->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold">Edit</button>
                                <button type="button" wire:click="toggleActive({{ $v->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold">{{ $v->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No vehicles found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $vehicles->links() }}</div>
    </div>
</div>
