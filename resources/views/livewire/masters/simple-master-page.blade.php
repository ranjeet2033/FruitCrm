<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ $config['title'] }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ $config['subtitle'] }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ $config['back_route'] }}" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                ← {{ $config['back_label'] }}
            </a>
            <button type="button" wire:click="openCreate" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs transition">
                + Add New
            </button>
        </div>
    </div>

    @if ($showForm)
        <form wire:submit.prevent="save" class="rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">
                    {{ $editingId ? 'Edit ' . $config['title'] : 'New ' . $config['title'] }}
                </h2>
                <button type="button" wire:click="cancelForm" class="text-xs font-semibold text-slate-500 hover:text-slate-800 dark:hover:text-slate-200">✕ Close</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($config['fields'] as $key => $field)
                    @php $ftype = $field['type'] ?? 'text'; @endphp
                    <div class="{{ $ftype === 'checkbox' ? 'flex items-center pt-5' : '' }}">
                        @if ($ftype === 'checkbox')
                            <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                                <input type="checkbox" wire:model="form.{{ $key }}" class="rounded border-slate-300 text-emerald-600" />
                                <span>{{ $field['label'] }}</span>
                            </label>
                        @elseif ($ftype === 'select')
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-bold text-slate-600 dark:text-slate-300">{{ $field['label'] }}</label>
                                @if ($type === 'areas' && $key === 'route_id')
                                    <button type="button" wire:click="$toggle('showQuickRoute')" class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400 hover:underline">
                                        {{ $showQuickRoute ? 'Cancel' : '+ Add Route' }}
                                    </button>
                                @endif
                            </div>
                            <select wire:model="form.{{ $key }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                                <option value="">-- Select --</option>
                                @foreach (($field['options'] ?? ($selectOptions[$key] ?? [])) as $optVal => $optLabel)
                                    <option value="{{ $optVal }}">{{ $optLabel }}</option>
                                @endforeach
                            </select>
                            @if ($type === 'areas' && $key === 'route_id' && $showQuickRoute)
                                <div class="mt-2 flex gap-1.5">
                                    <input type="text" maxlength="120" wire:model="newRouteName" placeholder="New route name..." class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs" />
                                    <button type="button" wire:click="createQuickRoute" class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold shrink-0">Add</button>
                                </div>
                                @error('newRouteName') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                            @endif
                        @elseif ($ftype === 'number')
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">{{ $field['label'] }}</label>
                            <input type="number" step="{{ $field['step'] ?? '0.01' }}" wire:model="form.{{ $key }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                        @else
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">{{ $field['label'] }}</label>
                            <input type="text" wire:model="form.{{ $key }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
                        @endif
                        @error('form.' . $key) <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                @endforeach
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="cancelForm" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">Cancel</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs">
                    {{ $editingId ? 'Update' : 'Save' }}
                </button>
            </div>
        </form>
    @endif

    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search..." class="w-full sm:w-80 rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            <select wire:model.live="activeFilter" class="rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="all">All Status</option>
                <option value="active">Active Only</option>
                <option value="inactive">Inactive Only</option>
            </select>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                    <tr>
                        @foreach ($config['columns'] as $col)
                            <th class="px-4 py-3">{{ $col['label'] }}</th>
                        @endforeach
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($records as $row)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            @foreach ($config['columns'] as $col)
                                @php
                                    $val = data_get($row, $col['key']);
                                    $ctype = $col['type'] ?? 'text';
                                @endphp
                                <td class="px-4 py-3">
                                    @if ($ctype === 'badge')
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $val ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-950 dark:text-rose-300' }}">
                                            {{ $val ? 'Active' : 'Inactive' }}
                                        </span>
                                    @elseif ($ctype === 'money')
                                        <span class="font-semibold tabular-nums">Rs {{ money((float) ($val ?? 0)) }}</span>
                                    @else
                                        <span class="text-slate-800 dark:text-slate-200">{{ $val ?? '-' }}</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                <button type="button" wire:click="openEdit({{ $row->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold hover:bg-slate-100 dark:hover:bg-slate-800">
                                    Edit
                                </button>
                                <button type="button" wire:click="toggleActive({{ $row->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold hover:bg-slate-100 dark:hover:bg-slate-800">
                                    {{ $row->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($config['columns']) + 1 }}" class="px-4 py-8 text-center text-slate-400">
                                No records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $records->links() }}</div>
    </div>
</div>
