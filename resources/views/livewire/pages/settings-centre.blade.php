<div class="space-y-6">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100">
                    {{ __('m26_m28.title') }}
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    System preferences, backups, inter-branch transfers, AI draft helper, and product licensing.
                </p>
            </div>
        </div>

        {{-- Admin Quick Links --}}
        <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
            @foreach ([
                'settings.company' => 'Company Profile',
                'settings.branches' => 'Branches',
                'settings.financial-years' => 'Financial Years',
                'settings.date-locks' => 'Date Locks',
                'settings.number-series' => 'Number Series',
                'settings.users' => 'Users',
                'settings.roles' => 'Roles & Permissions',
                'settings.print-designer' => 'Print Designer',
                'settings.audit-logs' => 'Audit Logs',
                'settings.login-histories' => 'Login History',
            ] as $routeName => $linkLabel)
                <a href="{{ route($routeName) }}"
                   class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold transition">
                    {{ $linkLabel }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Error Banner --}}
    @if ($errors->any())
        <div class="bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 rounded-xl p-4 text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
        @foreach ([
            'settings' => __('m26_m28.settings_tab'),
            'backup' => __('m26_m28.backup_tab'),
            'branch' => __('m26_m28.branch_tab'),
            'ai' => __('m26_m28.ai_tab'),
            'licence' => __('m26_m28.licence_tab'),
        ] as $key => $label)
            <button type="button" wire:click="$set('activeTab', '{{ $key }}')"
                class="px-4 py-2.5 rounded-xl text-sm font-semibold transition {{ $activeTab === $key ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- Tab 1: Settings --}}
    @if ($activeTab === 'settings')
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
            <div class="flex flex-wrap gap-3 items-center justify-between">
                <input type="text" wire:model.live.debounce.150ms="settingSearch"
                       placeholder="{{ __('m26_m28.search_settings') }}"
                       class="w-full md:w-96 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3.5 py-2.5 text-sm" />
                <button type="button" wire:click="saveSettings" wire:loading.attr="disabled"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-sm font-semibold transition">
                    {{ __('m26_m28.save_settings') }}
                </button>
            </div>

            <div class="divide-y divide-slate-200 dark:divide-slate-800">
                @forelse ($definitions as $def)
                    <div class="py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 font-semibold uppercase tracking-wider">
                                {{ $def['group'] }} <span class="font-mono lowercase">({{ $def['key'] }})</span>
                            </div>
                            <div class="font-medium text-sm text-slate-900 dark:text-slate-100 mt-0.5">{{ $def['label'] }}</div>
                        </div>
                        <div class="shrink-0">
                            @if ($def['type'] === 'bool')
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" wire:model="settingsValues.{{ $def['key'] }}"
                                           class="rounded border-slate-300 dark:border-slate-600 text-emerald-600 focus:ring-emerald-500 h-5 w-5" />
                                    <span class="text-xs font-medium text-slate-600 dark:text-slate-300">Enabled</span>
                                </label>
                            @elseif ($def['type'] === 'select' && !empty($def['options']))
                                <select wire:model="settingsValues.{{ $def['key'] }}"
                                        class="w-52 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm">
                                    @foreach ($def['options'] as $optVal => $optLabel)
                                        <option value="{{ $optVal }}">{{ $optLabel }}</option>
                                    @endforeach
                                </select>
                            @elseif ($def['type'] === 'number')
                                <input type="number" wire:model="settingsValues.{{ $def['key'] }}"
                                       class="w-52 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm" />
                            @else
                                <input type="text" wire:model="settingsValues.{{ $def['key'] }}"
                                       class="w-52 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm" />
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                        No settings matched "{{ $settingSearch }}".
                    </div>
                @endforelse
            </div>
        </div>

    {{-- Tab 2: Backup --}}
    @elseif ($activeTab === 'backup')
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="text-sm text-slate-600 dark:text-slate-300">{{ __('m26_m28.restore_guide') }}</div>
                <button type="button" wire:click="runManualBackup" wire:loading.attr="disabled"
                        wire:confirm="Run a manual database backup now?"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-sm font-semibold transition">
                    {{ __('m26_m28.run_backup_now') }}
                </button>
            </div>
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="min-w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-600 dark:text-slate-300 text-xs uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-semibold">File</th>
                            <th class="px-4 py-3 font-semibold">Disk</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold text-right">Size (bytes)</th>
                            <th class="px-4 py-3 font-semibold">Created</th>
                            <th class="px-4 py-3 font-semibold text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                        @forelse ($backupLogs as $b)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 font-mono text-xs">{{ $b->filename }}</td>
                                <td class="px-4 py-3">{{ $b->disk }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold {{ $b->status === 'completed' || $b->status === 'success' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300' }}">
                                        {{ ucfirst((string) $b->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-xs">{{ number_format((int) $b->size_bytes) }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">{{ $b->created_at?->format('d-m-Y H:i') ?? '-' }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if ($b->status === 'success')
                                        <button type="button" wire:click="downloadBackup({{ $b->id }})" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-xs font-bold cursor-pointer">⬇ Download</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                    No backups recorded yet. Click <strong>{{ __('m26_m28.run_backup_now') }}</strong> to create one.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($backupLogs->hasPages())
                <div class="pt-2">{{ $backupLogs->links() }}</div>
            @endif
        </div>

    {{-- Tab 3: Inter-Branch Transfer --}}
    @elseif ($activeTab === 'branch')
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">From Branch *</label>
                    <select wire:model="fromBranchId" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                        <option value="">-- Select --</option>
                        @foreach ($branches as $br)
                            <option value="{{ $br->id }}">{{ $br->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">To Branch *</label>
                    <select wire:model="toBranchId" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                        <option value="">-- Select --</option>
                        @foreach ($branches as $br)
                            <option value="{{ $br->id }}">{{ $br->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Item *</label>
                    <select wire:model="transferItemId" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                        <option value="">-- Select --</option>
                        @foreach ($items as $it)
                            <option value="{{ $it->id }}">{{ $it->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Weight (kg) *</label>
                    <input type="number" step="0.001" wire:model="transferWeight" placeholder="0.000"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Settlement (Rs.)</label>
                    <input type="number" step="0.01" wire:model="transferAmount" placeholder="0.00"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                </div>
                <div>
                    <button type="button" wire:click="saveInterBranchTransfer" wire:loading.attr="disabled"
                            class="w-full px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-sm font-semibold transition">
                        Transfer &amp; Settle
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="min-w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-600 dark:text-slate-300 text-xs uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Transfer No</th>
                            <th class="px-4 py-3 font-semibold">Date</th>
                            <th class="px-4 py-3 font-semibold">From</th>
                            <th class="px-4 py-3 font-semibold">To</th>
                            <th class="px-4 py-3 font-semibold">Item</th>
                            <th class="px-4 py-3 font-semibold text-right">Weight</th>
                            <th class="px-4 py-3 font-semibold text-right">Settlement</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                        @forelse ($transfers as $t)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 font-mono text-xs font-semibold">{{ $t->transfer_no }}</td>
                                <td class="px-4 py-3">{{ $t->date ? \Carbon\Carbon::parse($t->date)->format('d-m-Y') : '-' }}</td>
                                <td class="px-4 py-3">{{ $t->fromBranch?->name ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $t->toBranch?->name ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $t->item?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-right">{{ number_format((float) $t->weight, 3) }} kg</td>
                                <td class="px-4 py-3 text-right font-semibold">Rs. {{ money($t->settlement_amount) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                    No inter-branch transfers recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($transfers->hasPages())
                <div class="pt-2">{{ $transfers->links() }}</div>
            @endif
        </div>

    {{-- Tab 4: AI Helper --}}
    @elseif ($activeTab === 'ai')
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
            <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-300 font-semibold">
                {{ __('m26_m28.ai_confirmation_note') }}
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Quick Entry Text Prompt</label>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="text" wire:model="aiPrompt"
                           class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3.5 py-2.5 text-sm" />
                    <button type="button" wire:click="parseAiDraft" wire:loading.attr="disabled"
                            class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-sm font-semibold transition">
                        {{ __('m26_m28.ai_parse_btn') }}
                    </button>
                </div>
            </div>
            @if ($aiDraft)
                <pre class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-xs text-slate-800 dark:text-slate-200 overflow-x-auto">{{ json_encode($aiDraft, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            @endif
        </div>

    {{-- Tab 5: Licence --}}
    @else
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Licence Key *</label>
                    <input type="text" wire:model="licenceKey" placeholder="MANDI-2026-PRO"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Max Users *</label>
                    <input type="number" min="1" wire:model="maxUsers" placeholder="15"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Max Devices *</label>
                    <input type="number" min="1" wire:model="maxDevices" placeholder="15"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                </div>
                <div>
                    <button type="button" wire:click="activateLicence" wire:loading.attr="disabled"
                            wire:confirm="Activate / update product licence with key {{ $licenceKey }}?"
                            class="w-full px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-sm font-semibold transition">
                        Activate Licence
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="min-w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-600 dark:text-slate-300 text-xs uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Licence Key</th>
                            <th class="px-4 py-3 font-semibold text-right">Max Users</th>
                            <th class="px-4 py-3 font-semibold text-right">Max Devices</th>
                            <th class="px-4 py-3 font-semibold">Expiry</th>
                            <th class="px-4 py-3 font-semibold">Offline Token</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                        @forelse ($licences as $lic)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 font-bold text-slate-900 dark:text-slate-100">{{ $lic->licence_key }}</td>
                                <td class="px-4 py-3 text-right">{{ $lic->max_users }}</td>
                                <td class="px-4 py-3 text-right">{{ $lic->max_devices }}</td>
                                <td class="px-4 py-3">{{ dmy($lic->expires_at) }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-500 dark:text-slate-400">{{ substr((string) $lic->offline_token, 0, 24) }}...</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                    No active licences found. Enter a licence key above to activate.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
