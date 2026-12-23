<div class="space-y-5">
    <div class="flex flex-wrap gap-2 mb-4">
        @foreach ([
            'settings' => __('m26_m28.settings_tab'),
            'backup' => __('m26_m28.backup_tab'),
            'branch' => __('m26_m28.branch_tab'),
            'ai' => __('m26_m28.ai_tab'),
            'licence' => __('m26_m28.licence_tab'),
        ] as $key => $label)
            <button type="button" wire:click="$set('activeTab', '{{ $key }}')"
                class="px-4 py-2 rounded-lg text-sm font-semibold {{ $activeTab === $key ? 'bg-primary-600 text-white' : 'bg-white border text-gray-700' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($activeTab === 'settings')
        <div class="bg-white p-4 rounded-xl border space-y-4">
            <div class="flex flex-wrap gap-2 items-center justify-between">
                <input type="text" wire:model.live.debounce.150ms="settingSearch" placeholder="{{ __('m26_m28.search_settings') }}" class="w-full md:w-96 rounded-lg border-gray-300 text-sm" />
                <button type="button" wire:click="saveSettings" class="px-4 py-2 rounded-lg bg-primary-600 text-white text-sm font-bold">{{ __('m26_m28.save_settings') }}</button>
            </div>
            <div class="divide-y">
                @foreach ($definitions as $def)
                    <div class="py-2.5 flex items-center justify-between gap-4">
                        <div>
                            <div class="text-xs text-gray-500 font-semibold">{{ $def['group'] }} ({{ $def['key'] }})</div>
                            <div class="font-medium text-sm">{{ $def['label'] }}</div>
                        </div>
                        @if ($def['type'] === 'bool')
                            <input type="checkbox" wire:model="settingsValues.{{ $def['key'] }}" class="rounded text-primary-600 h-5 w-5" />
                        @else
                            <input type="text" wire:model="settingsValues.{{ $def['key'] }}" class="w-48 rounded-lg border-gray-300 text-sm" />
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @elseif ($activeTab === 'backup')
        <div class="bg-white p-4 rounded-xl border space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="text-sm text-gray-700">{{ __('m26_m28.restore_guide') }}</div>
                <button type="button" wire:click="runManualBackup" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-bold">{{ __('m26_m28.run_backup_now') }}</button>
            </div>
            <div class="overflow-x-auto">
<table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="p-2 text-left">File</th><th class="p-2 text-left">Disk</th><th class="p-2 text-left">Status</th><th class="p-2 text-right">Size (bytes)</th></tr></thead>
                <tbody class="divide-y">
                    @foreach ($backupLogs as $b)
                        <tr><td class="p-2 font-mono text-xs">{{ $b->filename }}</td><td class="p-2">{{ $b->disk }}</td><td class="p-2 font-bold">{{ $b->status }}</td><td class="p-2 text-right">{{ $b->size_bytes }}</td></tr>
                    @endforeach
                </tbody>
            </table>
</div>
        </div>
    @elseif ($activeTab === 'branch')
        <div class="bg-white p-4 rounded-xl border space-y-4">
            <div class="grid grid-cols-2 md:grid-cols-6 gap-2 items-end">
                <select wire:model="fromBranchId" class="rounded-lg border-gray-300 text-sm"><option value="">From Branch</option>@foreach ($branches as $br) <option value="{{ $br->id }}">{{ $br->name }}</option> @endforeach</select>
                <select wire:model="toBranchId" class="rounded-lg border-gray-300 text-sm"><option value="">To Branch</option>@foreach ($branches as $br) <option value="{{ $br->id }}">{{ $br->name }}</option> @endforeach</select>
                <select wire:model="transferItemId" class="rounded-lg border-gray-300 text-sm"><option value="">Item</option>@foreach ($items as $it) <option value="{{ $it->id }}">{{ $it->name }}</option> @endforeach</select>
                <input type="number" step="0.001" wire:model="transferWeight" placeholder="Weight" class="rounded-lg border-gray-300 text-sm" />
                <input type="number" step="0.01" wire:model="transferAmount" placeholder="Settlement Rs" class="rounded-lg border-gray-300 text-sm" />
                <button type="button" wire:click="saveInterBranchTransfer" class="px-3 py-2 rounded-lg bg-primary-600 text-white text-sm font-bold">Transfer &amp; Settle</button>
            </div>
            <div class="overflow-x-auto">
<table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="p-2 text-left">No</th><th class="p-2 text-left">From</th><th class="p-2 text-left">To</th><th class="p-2 text-left">Item</th><th class="p-2 text-right">Settlement</th></tr></thead>
                <tbody class="divide-y">
                    @foreach ($transfers as $t)
                        <tr><td class="p-2">{{ $t->transfer_no }}</td><td class="p-2">{{ $t->fromBranch?->name }}</td><td class="p-2">{{ $t->toBranch?->name }}</td><td class="p-2">{{ $t->item?->name }}</td><td class="p-2 text-right">Rs {{ money($t->settlement_amount) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
</div>
        </div>
    @elseif ($activeTab === 'ai')
        <div class="bg-white p-4 rounded-xl border space-y-3">
            <div class="text-xs text-amber-700 font-semibold">{{ __('m26_m28.ai_confirmation_note') }}</div>
            <div class="flex gap-2">
                <input type="text" wire:model="aiPrompt" class="flex-1 rounded-lg border-gray-300 text-sm" />
                <button type="button" wire:click="parseAiDraft" class="px-4 py-2 rounded-lg bg-primary-600 text-white text-sm font-bold">{{ __('m26_m28.ai_parse_btn') }}</button>
            </div>
            @if ($aiDraft)
                <pre class="p-3 rounded-lg bg-gray-50 border text-xs">{{ json_encode($aiDraft, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            @endif
        </div>
    @else
        <div class="bg-white p-4 rounded-xl border space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-2 items-end">
                <input type="text" wire:model="licenceKey" placeholder="Licence Key" class="rounded-lg border-gray-300 text-sm" />
                <input type="number" wire:model="maxUsers" placeholder="Max Users" class="rounded-lg border-gray-300 text-sm" />
                <input type="number" wire:model="maxDevices" placeholder="Max Devices" class="rounded-lg border-gray-300 text-sm" />
                <button type="button" wire:click="activateLicence" class="px-3 py-2 rounded-lg bg-emerald-600 text-white text-sm font-bold">Activate</button>
            </div>
            <div class="overflow-x-auto">
<table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="p-2 text-left">Key</th><th class="p-2 text-left">Expiry</th><th class="p-2 text-left">Offline Token</th></tr></thead>
                <tbody class="divide-y">
                    @foreach ($licences as $lic)
                        <tr><td class="p-2 font-bold">{{ $lic->licence_key }}</td><td class="p-2">{{ dmy($lic->expires_at) }}</td><td class="p-2 font-mono text-xs">{{ substr((string)$lic->offline_token, 0, 24) }}...</td></tr>
                    @endforeach
                </tbody>
            </table>
</div>
        </div>
    @endif
</div>
