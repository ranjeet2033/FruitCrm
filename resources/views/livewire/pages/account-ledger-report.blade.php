<div class="space-y-5">
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 grid grid-cols-1 md:grid-cols-5 gap-3 items-end no-print">
            <div>
                <label class="block text-xs font-bold mb-1">{{ __('m12.report_mode') }}</label>
                <select wire:model.live="mode" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                    <option value="account">{{ __('m12.account_ledger') }}</option>
                    <option value="party">{{ __('m12.party_statement') }}</option>
                </select>
            </div>

            <div>
                @if($mode === 'party')
                    <label class="block text-xs font-bold mb-1">{{ __('m03.parties') }}</label>
                    <select wire:model.live="partyId" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                        @foreach($this->parties as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->code }})</option>
                        @endforeach
                    </select>
                @else
                    <label class="block text-xs font-bold mb-1">{{ __('m12.account') }}</label>
                    <select wire:model.live="accountId" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                        @foreach($this->accounts as $a)
                            <option value="{{ $a->id }}">{{ $a->name }}</option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div>
                <label class="block text-xs font-bold mb-1">{{ __('m02.from_date') }}</label>
                <input type="date" wire:model.live="fromDate" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
            </div>

            <div>
                <label class="block text-xs font-bold mb-1">{{ __('m02.until_date') }}</label>
                <input type="date" wire:model.live="toDate" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
            </div>

            <div class="flex gap-2">
                <button type="button" wire:click="exportExcel" class="px-4 py-2 rounded-xl text-sm font-bold shadow-xs transition border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50">⬇ Excel</button>
                <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl text-sm font-bold shadow-xs transition bg-sky-600 hover:bg-sky-700 text-white">🖨 Print</button>
            </div>
        </div>

        @if($this->report)
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 space-y-4">
                <div class="flex flex-wrap justify-between gap-4 border-b pb-3">
                    <div>
                        <h3 class="text-lg font-bold">
                            {{ $mode === 'party' ? $this->report['party']->name : $this->report['account']->name }}
                        </h3>
                        <p class="text-xs text-gray-500">{{ dmy($fromDate) }} — {{ dmy($toDate) }}</p>
                    </div>
                    <div class="text-right text-sm">
                        <div><strong>{{ __('m03.opening_balance') }}:</strong> Rs. {{ money($this->report['opening_balance']) }} {{ strtoupper($this->report['opening_dr_cr']) }}</div>
                        <div><strong>{{ __('m12.closing_balance') }}:</strong> Rs. {{ money($this->report['closing_balance']) }} {{ strtoupper($this->report['closing_dr_cr']) }}</div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left border">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-3 py-2">{{ __('m12.date') }}</th>
                                <th class="px-3 py-2">{{ __('m12.voucher_no') }}</th>
                                <th class="px-3 py-2">{{ __('m03.type') }}</th>
                                <th class="px-3 py-2">{{ __('m12.narration') }}</th>
                                <th class="px-3 py-2 text-right">{{ __('m12.debit') }}</th>
                                <th class="px-3 py-2 text-right">{{ __('m12.credit') }}</th>
                                <th class="px-3 py-2 text-right">{{ __('m12.balance') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse($this->report['entries'] as $row)
                                <tr class="{{ $row['status'] === 'cancelled' ? 'opacity-60 line-through' : '' }}">
                                    <td class="px-3 py-2 tabular-nums">{{ $row['date'] }}</td>
                                    <td class="px-3 py-2 font-mono">{{ $row['voucher_no'] }}</td>
                                    <td class="px-3 py-2">{{ $row['type'] }}</td>
                                    <td class="px-3 py-2">{{ $row['narration'] ?: '-' }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ (float)$row['debit'] > 0 ? money($row['debit']) : '-' }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ (float)$row['credit'] > 0 ? money($row['credit']) : '-' }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums font-bold">
                                        {{ money($row['running_balance']) }} {{ strtoupper($row['running_dr_cr']) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-3 py-6 text-center text-gray-500">{{ __('components.empty_title') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>
