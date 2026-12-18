<div class="space-y-5">
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <div class="w-full sm:w-72">
                <label for="roleSelect" class="block text-sm font-semibold mb-1.5">
                    {{ __('m02.select_role') }}
                </label>
                <select id="roleSelect"
                        wire:model.live="selectedRoleId"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-base">
                    @foreach($this->roles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button type="button" wire:click="syncRegistry" class="px-4 py-2 rounded-xl text-sm font-bold shadow-xs transition border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50">{{ __('m02.sync_registry') }}</button>

                <button type="button" wire:click="savePermissions" class="px-4 py-2 rounded-xl text-sm font-bold shadow-xs transition bg-emerald-600 hover:bg-emerald-700 text-white">{{ __('m02.save_permissions') }}</button>
            </div>
        </div>

        <div class="overflow-x-auto bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 dark:bg-gray-800/70 border-b border-gray-200 dark:border-gray-700">
                    <tr>
                        <th class="px-4 py-3 font-bold">{{ __('m02.screen_module') }}</th>
                        @foreach($this->actions as $action)
                            <th class="px-3 py-3 text-center font-bold">{{ $action->label() }}</th>
                        @endforeach
                        <th class="px-3 py-3 text-center font-bold">{{ __('m02.row_toggle') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @foreach($this->matrix as $screenKey => $row)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/40">
                            <td class="px-4 py-3 font-semibold">
                                {{ $row['label'] }}
                                <div class="text-xs text-gray-500 font-mono">{{ $screenKey }}</div>
                            </td>

                            @foreach($this->actions as $action)
                                @php($permName = $row['permissions'][$action->value])
                                <td class="px-3 py-3 text-center">
                                    <input
                                        type="checkbox"
                                        wire:model="selectedPermissions"
                                        value="{{ $permName }}"
                                        class="w-4 h-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500"
                                    />
                                </td>
                            @endforeach

                            <td class="px-3 py-3 text-center">
                                <button type="button"
                                        wire:click="toggleRow('{{ $screenKey }}')"
                                        class="text-xs font-semibold text-emerald-600 hover:underline">
                                    {{ __('m02.toggle_all') }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
