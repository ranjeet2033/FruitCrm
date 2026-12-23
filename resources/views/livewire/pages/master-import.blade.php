<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('m03.excel_import_wizard') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Bulk Import Parties &amp; Items from Excel / CSV with Row-Wise Validation</p>
        </div>
        <a href="{{ route('modules.show', ['module' => 'masters']) }}" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">
            ← {{ __('menu.masters') }}
        </a>
    </div>

    <div class="space-y-6">
        {{-- Step 1: Select Master Type & Download Template --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="w-full sm:w-72">
                    <label for="importType" class="block text-sm font-semibold mb-1.5">{{ __('m03.import_type') }}</label>
                    <select id="importType" wire:model.live="type"
                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-base">
                        <option value="parties">{{ __('m03.parties') }}</option>
                        <option value="items">{{ __('m03.items') }}</option>
                    </select>
                </div>

                <button type="button" wire:click="downloadTemplate" class="px-4 py-2 rounded-xl text-sm font-bold shadow-xs transition border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50">⬇ {{ __('m03.download_template') }}</button>
            </div>

            {{-- Step 2: Upload Excel --}}
            <div class="border-t border-gray-100 dark:border-gray-800 pt-4 space-y-3">
                <label class="block text-sm font-semibold">{{ __('m03.upload_excel_file') }}</label>
                <input type="file" wire:model="importFile" accept=".xlsx,.xls,.csv"
                       class="block w-full text-sm text-gray-700 dark:text-gray-200 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100" />
                <div wire:loading wire:target="importFile" class="text-xs font-bold text-sky-600">
                    Uploading file, please wait...
                </div>
                @if($importFile && method_exists($importFile, 'getClientOriginalName'))
                    <div class="text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                        ✓ Ready: {{ $importFile->getClientOriginalName() }}
                    </div>
                @endif
                @error('importFile')
                    <p class="text-sm text-rose-600 font-semibold">{{ $message }}</p>
                @enderror

                <div class="flex flex-wrap gap-3 pt-2">
                    <button type="button" wire:click="previewImport" wire:loading.attr="disabled" wire:target="importFile,previewImport,commitImport" class="px-4 py-2 rounded-xl text-sm font-bold shadow-xs transition bg-sky-600 hover:bg-sky-700 disabled:opacity-50 text-white">{{ __('m03.preview_import') }}</button>

                    @if($previewResult && $previewResult['valid_count'] > 0)
                        <button type="button" wire:click="commitImport" wire:loading.attr="disabled" wire:target="importFile,previewImport,commitImport" class="px-4 py-2 rounded-xl text-sm font-bold shadow-xs transition bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white">✓ {{ __('m03.commit_import', ['count' => $previewResult['valid_count']]) }}</button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Preview Summary --}}
        @if($previewResult)
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-center">
                    <div class="rounded-lg bg-gray-50 dark:bg-gray-800 p-3">
                        <div class="text-xs uppercase font-bold text-gray-500">{{ __('m03.total_rows') }}</div>
                        <div class="text-2xl font-bold">{{ $previewResult['total_rows'] }}</div>
                    </div>
                    <div class="rounded-lg bg-emerald-50 dark:bg-emerald-950/40 p-3">
                        <div class="text-xs uppercase font-bold text-emerald-700">{{ __('m03.valid_rows') }}</div>
                        <div class="text-2xl font-bold text-emerald-700">{{ $previewResult['valid_count'] }}</div>
                    </div>
                    <div class="rounded-lg bg-rose-50 dark:bg-rose-950/40 p-3">
                        <div class="text-xs uppercase font-bold text-rose-700">{{ __('m03.error_rows') }}</div>
                        <div class="text-2xl font-bold text-rose-700">{{ $previewResult['error_count'] }}</div>
                    </div>
                </div>

                @if(!empty($previewResult['preview_rows']))
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left border">
                            <thead class="bg-gray-50 dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-2">#</th>
                                    <th class="px-3 py-2">{{ __('m03.name') }}</th>
                                    <th class="px-3 py-2">{{ __('m03.party_code') }}</th>
                                    <th class="px-3 py-2">{{ __('m03.mobile') }} / {{ __('m03.item_group') }}</th>
                                    <th class="px-3 py-2">{{ __('m02.status') }}</th>
                                    <th class="px-3 py-2">{{ __('m03.error_message') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @foreach($previewResult['preview_rows'] as $row)
                                    <tr>
                                        <td class="px-3 py-2">{{ $row['row'] }}</td>
                                        <td class="px-3 py-2 font-semibold">{{ $row['name'] }}</td>
                                        <td class="px-3 py-2 font-mono">{{ $row['code'] ?: '-' }}</td>
                                        <td class="px-3 py-2">{{ $row['secondary'] ?: '-' }}</td>
                                        <td class="px-3 py-2">
                                            <span class="px-2 py-0.5 rounded text-xs font-bold {{ $row['status'] === 'valid' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                                {{ strtoupper($row['status']) }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 text-rose-600">{{ $row['error'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

        {{-- Commit Summary + Error Report Download --}}
        @if($commitResult)
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-emerald-300 dark:border-emerald-800 p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-bold text-emerald-700">
                            {{ __('m03.import_completed', ['imported' => $commitResult['imported_count'], 'errors' => $commitResult['error_count']]) }}
                        </h3>
                    </div>

                    @if(!empty($commitResult['error_report_path']))
                        <button type="button" wire:click="downloadErrorReport" class="px-4 py-2 rounded-xl text-sm font-bold shadow-xs transition bg-rose-600 hover:bg-rose-700 text-white">⬇ {{ __('m03.download_error_report') }}</button>
                    @endif
                </div>

                @if(!empty($commitResult['errors']))
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left border">
                            <thead class="bg-rose-50 dark:bg-rose-950/30">
                                <tr>
                                    <th class="px-3 py-2">Row #</th>
                                    <th class="px-3 py-2">{{ __('m03.name') }}</th>
                                    <th class="px-3 py-2">{{ __('m03.error_message') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @foreach($commitResult['errors'] as $err)
                                    <tr>
                                        <td class="px-3 py-2 font-bold">{{ $err['row'] }}</td>
                                        <td class="px-3 py-2">{{ $err['values']['name'] ?? '-' }}</td>
                                        <td class="px-3 py-2 text-rose-700">{{ implode('; ', $err['messages']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
