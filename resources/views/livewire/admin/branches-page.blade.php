<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('menu.branches') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Multi-Branch Mandi & Shop Locations</p>
        </div>
        <button type="button" wire:click="openCreate" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs">+ Add Branch</button>
    </div>

    @if ($showForm)
        <form wire:submit.prevent="save" class="rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <div><label class="block text-xs font-bold mb-1">Branch Name *</label><input type="text" wire:model="name" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">Hindi Name</label><input type="text" wire:model="name_hi" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">Code *</label><input type="text" wire:model="code" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">Phone</label><input type="text" wire:model="phone" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">Address</label><input type="text" wire:model="address" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div class="flex items-center gap-4 pt-5">
                    <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" wire:model="is_default" /> Default</label>
                    <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" wire:model="is_active" /> Active</label>
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">Cancel</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">{{ $editingId ? 'Update' : 'Save' }}</button>
            </div>
        </form>
    @endif

    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-left text-xs font-bold uppercase text-slate-500">
                    <tr><th class="px-4 py-3">Branch</th><th class="px-4 py-3">Code</th><th class="px-4 py-3">Phone</th><th class="px-4 py-3">Default</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($branches as $b)
                        <tr>
                            <td class="px-4 py-3 font-semibold">{{ $b->name }}</td>
                            <td class="px-4 py-3 text-xs font-mono">{{ $b->code }}</td>
                            <td class="px-4 py-3 text-xs">{{ $b->phone ?? '-' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $b->is_default ? 'Yes' : 'No' }}</td>
                            <td class="px-4 py-3"><span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $b->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $b->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="px-4 py-3 text-right"><button type="button" wire:click="openEdit({{ $b->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold">Edit</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $branches->links() }}</div>
    </div>
</div>
