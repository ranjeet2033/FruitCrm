<div class="space-y-6">
    {{-- Page Header --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('m02.roles_permissions') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Configure role-based module &amp; action permissions</p>
        </div>
        <a href="{{ route('settings.centre') }}"
           class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-sm font-semibold transition">
            &larr; Settings Centre
        </a>
    </div>

    {{-- Controls --}}
    <div class="flex flex-wrap items-end justify-between gap-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
        <div class="flex flex-wrap items-end gap-4 w-full lg:w-auto">
            <div class="w-full sm:w-64">
                <label for="roleSelect" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">
                    {{ __('m02.select_role') }}
                </label>
                <select id="roleSelect"
                        wire:model.live="selectedRoleId"
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                    @foreach($this->roles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-64">
                <label for="screenSearch" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">
                    Filter Modules
                </label>
                <input id="screenSearch"
                       type="text"
                       wire:model.live.debounce.150ms="screenSearch"
                       placeholder="Search module..."
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 mr-2">
                {{ count($selectedPermissions) }} selected
            </span>
            <button type="button" wire:click="selectAllPermissions"
                    class="px-3 py-2 rounded-xl text-xs font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                Select All
            </button>
            <button type="button" wire:click="clearAllPermissions"
                    class="px-3 py-2 rounded-xl text-xs font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                Clear All
            </button>
            <button type="button" wire:click="syncRegistry" wire:loading.attr="disabled"
                    class="px-4 py-2.5 rounded-xl text-sm font-bold transition border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 disabled:opacity-50">
                {{ __('m02.sync_registry') }}
            </button>
            <button type="button" wire:click="savePermissions" wire:loading.attr="disabled"
                    class="px-5 py-2.5 rounded-xl text-sm font-bold shadow-sm transition bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white">
                {{ __('m02.save_permissions') }}
            </button>
        </div>
    </div>

    {{-- Matrix Table --}}
    <div class="overflow-x-auto bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
        <table class="min-w-full text-sm text-left">
            <thead class="bg-slate-50 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-800 text-xs uppercase tracking-wider text-slate-500 dark:text-slate-300">
                <tr>
                    <th class="px-4 py-3 font-bold">{{ __('m02.screen_module') }}</th>
                    @foreach($this->actions as $action)
                        <th class="px-3 py-3 text-center font-bold">{{ $action->label() }}</th>
                    @endforeach
                    <th class="px-3 py-3 text-center font-bold">{{ __('m02.row_toggle') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                @forelse($this->matrix as $screenKey => $row)
                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                        <td class="px-4 py-3 font-semibold text-slate-900 dark:text-slate-100">
                            {{ $row['label'] }}
                            <div class="text-xs text-slate-500 dark:text-slate-400 font-mono font-normal">{{ $screenKey }}</div>
                        </td>

                        @foreach($this->actions as $action)
                            @php($permName = $row['permissions'][$action->value] ?? null)
                            <td class="px-3 py-3 text-center">
                                @if($permName)
                                    <input
                                        type="checkbox"
                                        wire:model.live="selectedPermissions"
                                        value="{{ $permName }}"
                                        class="w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                    />
                                @else
                                    <span class="text-slate-300 dark:text-slate-600">-</span>
                                @endif
                            </td>
                        @endforeach

                        <td class="px-3 py-3 text-center">
                            <button type="button"
                                    wire:click="toggleRow('{{ $screenKey }}')"
                                    class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">
                                {{ __('m02.toggle_all') }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($this->actions) + 2 }}" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                            No modules matched "{{ $screenSearch }}".
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
