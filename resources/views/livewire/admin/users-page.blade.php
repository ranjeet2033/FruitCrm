<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('menu.staff') }} / Users</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Staff Logins, Branch Assignment & Role Security</p>
        </div>
        <button type="button" wire:click="openCreate" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs">+ Add User</button>
    </div>

    @if ($showForm)
        <form wire:submit.prevent="save" class="rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div><label class="block text-xs font-bold mb-1">Full Name *</label><input type="text" wire:model="name" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />@error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror</div>
                <div><label class="block text-xs font-bold mb-1">Email *</label><input type="email" wire:model="email" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />@error('email') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror</div>
                <div><label class="block text-xs font-bold mb-1">Mobile</label><input type="text" wire:model="mobile" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">{{ $editingId ? 'New Password (optional)' : 'Password *' }}</label><input type="password" wire:model="password" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />@error('password') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror</div>
                <div>
                    <label class="block text-xs font-bold mb-1">Role *</label>
                    <select wire:model="role" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        @foreach ($roles as $r)
                            <option value="{{ $r }}">{{ $r }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Branch</label>
                    <select wire:model="branch_id" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="">-- All / Default --</option>
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Language</label>
                    <select wire:model="language" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                        <option value="en">English</option>
                        <option value="hi">Hindi (हिंदी)</option>
                    </select>
                </div>
                <div class="flex flex-wrap items-center gap-4 pt-5">
                    <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" wire:model="is_active" /> Active</label>
                    <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" wire:model="must_change_password" /> Force Password Change</label>
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">Cancel</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">{{ $editingId ? 'Update User' : 'Create User' }}</button>
            </div>
        </form>
    @endif

    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search name, email, mobile..." class="w-full sm:w-80 rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-left text-xs font-bold uppercase text-slate-500">
                    <tr><th class="px-4 py-3">User</th><th class="px-4 py-3">Role</th><th class="px-4 py-3">Branch</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($users as $u)
                        <tr>
                            <td class="px-4 py-3"><div class="font-semibold">{{ $u->name }}</div><div class="text-xs text-slate-500">{{ $u->email }} {{ $u->mobile ? '• ' . $u->mobile : '' }}</div></td>
                            <td class="px-4 py-3 text-xs font-semibold">{{ $u->roles->pluck('name')->join(', ') ?: '-' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $u->branch?->name ?? 'Default' }}</td>
                            <td class="px-4 py-3"><span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $u->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $u->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <button type="button" wire:click="openEdit({{ $u->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold">Edit</button>
                                <button type="button" wire:click="toggleActive({{ $u->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold">{{ $u->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">No users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $users->links() }}</div>
    </div>
</div>
