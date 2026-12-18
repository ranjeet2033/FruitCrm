<div class="space-y-5">
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 grid grid-cols-1 md:grid-cols-4 gap-3 items-end no-print">
            <div>
                <label class="block text-xs font-bold mb-1">{{ __('m12.book_type') }}</label>
                <select wire:model.live="book" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                    <option value="day">{{ __('m12.day_book') }}</option>
                    <option value="cash">{{ __('m12.cash_book') }}</option>
                    <option value="bank">{{ __('m12.bank_book') }}</option>
                </select>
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

        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 overflow-x-auto">
            @if($this->data['kind'] === 'day')
                <table class="w-full text-sm text-left border">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2">{{ __('m12.date') }}</th>
                            <th class="px-3 py-2">{{ __('m12.voucher_no') }}</th>
                            <th class="px-3 py-2">{{ __('m03.type') }}</th>
                            <th class="px-3 py-2">{{ __('m12.narration') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('m12.debit') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('m12.credit') }}</th>
                            <th class="px-3 py-2">{{ __('m02.status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse($this->data['payload'] as $v)
                            <tr>
                                <td class="px-3 py-2">{{ dmy($v->date) }}</td>
                                <td class="px-3 py-2 font-mono">{{ $v->voucher_no }}</td>
                                <td class="px-3 py-2">{{ $v->type?->label() }}</td>
                                <td class="px-3 py-2">{{ $v->narration ?: '-' }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ money($v->total_debit) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ money($v->total_credit) }}</td>
                                <td class="px-3 py-2">{{ $v->status?->label() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-3 py-6 text-center text-gray-500">{{ __('components.empty_title') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                @php($ledger = $this->data['payload'])
                <div class="mb-3 flex justify-between text-sm font-bold">
                    <span>{{ $ledger['account']->name }}</span>
                    <span>{{ __('m03.opening_balance') }}: Rs. {{ money($ledger['opening_balance']) }} {{ strtoupper($ledger['opening_dr_cr']) }} | {{ __('m12.closing_balance') }}: Rs. {{ money($ledger['closing_balance']) }} {{ strtoupper($ledger['closing_dr_cr']) }}</span>
                </div>
                <table class="w-full text-sm text-left border">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2">{{ __('m12.date') }}</th>
                            <th class="px-3 py-2">{{ __('m12.voucher_no') }}</th>
                            <th class="px-3 py-2">{{ __('m12.narration') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('m12.debit') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('m12.credit') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('m12.balance') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse($ledger['entries'] as $row)
                            <tr>
                                <td class="px-3 py-2">{{ $row['date'] }}</td>
                                <td class="px-3 py-2 font-mono">{{ $row['voucher_no'] }}</td>
                                <td class="px-3 py-2">{{ $row['narration'] ?: '-' }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ (float)$row['debit'] > 0 ? money($row['debit']) : '-' }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ (float)$row['credit'] > 0 ? money($row['credit']) : '-' }}</td>
                                <td class="px-3 py-2 text-right tabular-nums font-bold">{{ money($row['running_balance']) }} {{ strtoupper($row['running_dr_cr']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-3 py-6 text-center text-gray-500">{{ __('components.empty_title') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>
