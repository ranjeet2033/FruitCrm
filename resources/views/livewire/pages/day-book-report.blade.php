<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3 no-print">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m12.day_cash_bank_book') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Day Book, Cash Book & Bank Book with Running Balances, Search & Excel Export</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('accounts.vouchers') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition">+ {{ __('m12.voucher_entry') }}</a>
            <a href="{{ route('modules.show', 'accounts') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition">← Accounts Hub</a>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end no-print">
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m12.book_type') }}</label>
            <select wire:model.live="book" class="w-full text-sm">
                <option value="day">{{ __('m12.day_book') }}</option>
                <option value="cash">{{ __('m12.cash_book') }}</option>
                <option value="bank">{{ __('m12.bank_book') }}</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m02.from_date') }}</label>
            <input type="date" wire:model.live="fromDate" class="w-full text-sm" />
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m02.until_date') }}</label>
            <input type="date" wire:model.live="toDate" class="w-full text-sm" />
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Search</label>
            <input type="search" wire:model.live.debounce.200ms="search" placeholder="Voucher no, type, narration..." class="w-full text-sm" />
        </div>
        <div class="flex gap-2">
            <button type="button" wire:click="exportExcel" class="flex-1 px-3.5 py-2.5 rounded-xl text-xs font-bold shadow-xs transition border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 cursor-pointer">⬇ Excel</button>
            <button type="button" onclick="window.print()" class="flex-1 px-3.5 py-2.5 rounded-xl text-xs font-bold shadow-xs transition bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer">🖨 Print</button>
        </div>
    </div>

    {{-- Report Table --}}
    @php($bookData = $this->data)
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs space-y-4">
        @if($bookData['kind'] === 'day')
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-2.5">{{ __('m12.date') }}</th>
                            <th class="px-3 py-2.5">{{ __('m12.voucher_no') }}</th>
                            <th class="px-3 py-2.5">{{ __('m03.type') }}</th>
                            <th class="px-3 py-2.5">{{ __('m12.narration') }}</th>
                            <th class="px-3 py-2.5 text-right">{{ __('m12.debit') }}</th>
                            <th class="px-3 py-2.5 text-right">{{ __('m12.credit') }}</th>
                            <th class="px-3 py-2.5">{{ __('m02.status') }}</th>
                            <th class="px-3 py-2.5 text-right no-print">Print</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($bookData['rows'] as $v)
                            <tr>
                                <td class="px-3 py-2.5">{{ dmy($v->date) }}</td>
                                <td class="px-3 py-2.5 font-mono text-xs font-bold">{{ $v->voucher_no }}</td>
                                <td class="px-3 py-2.5"><span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold">{{ $v->type?->label() }}</span></td>
                                <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ $v->narration ?: '-' }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums font-semibold">{{ money($v->total_debit) }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums font-semibold">{{ money($v->total_credit) }}</td>
                                <td class="px-3 py-2.5"><span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 text-xs font-bold">{{ $v->status?->label() }}</span></td>
                                <td class="px-3 py-2.5 text-right no-print whitespace-nowrap">
                                    <a href="{{ route('billing.voucher', ['voucher' => $v, 'format' => 'a5']) }}" target="_blank" class="px-2 py-1 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-900 text-xs font-bold">Print</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-3 py-6 text-center text-slate-400">{{ __('components.empty_title') }}</td></tr>
                        @endforelse
                    </tbody>
                    @if($bookData['rows']->isNotEmpty())
                        <tfoot class="bg-slate-50 dark:bg-slate-800 font-extrabold border-t-2 border-slate-200 dark:border-slate-700">
                            <tr>
                                <td colspan="4" class="px-3 py-2.5 text-right text-xs uppercase text-slate-500">Totals</td>
                                <td class="px-3 py-2.5 text-right tabular-nums">Rs. {{ money($bookData['totals']['debit']) }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums">Rs. {{ money($bookData['totals']['credit']) }}</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            <div>{{ $bookData['rows']->links() }}</div>
        @else
            @php($ledger = $bookData['payload'])
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <div class="text-xs font-bold uppercase text-slate-500">Account</div>
                    <div class="font-extrabold text-slate-900 dark:text-slate-100 mt-0.5">{{ $ledger['account']?->name ?? 'Account' }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <div class="text-xs font-bold uppercase text-slate-500">{{ __('m03.opening_balance') }}</div>
                    <div class="font-extrabold tabular-nums text-slate-900 dark:text-slate-100 mt-0.5">Rs. {{ money($ledger['opening_balance']) }} {{ strtoupper($ledger['opening_dr_cr']) }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800">
                    <div class="text-xs font-bold uppercase text-emerald-700 dark:text-emerald-300">{{ __('m12.closing_balance') }}</div>
                    <div class="font-extrabold tabular-nums text-emerald-900 dark:text-emerald-200 mt-0.5">Rs. {{ money($ledger['closing_balance']) }} {{ strtoupper($ledger['closing_dr_cr']) }}</div>
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-2.5">{{ __('m12.date') }}</th>
                            <th class="px-3 py-2.5">{{ __('m12.voucher_no') }}</th>
                            <th class="px-3 py-2.5">{{ __('m12.narration') }}</th>
                            <th class="px-3 py-2.5 text-right">{{ __('m12.debit') }}</th>
                            <th class="px-3 py-2.5 text-right">{{ __('m12.credit') }}</th>
                            <th class="px-3 py-2.5 text-right">{{ __('m12.balance') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($bookData['rows'] as $row)
                            <tr>
                                <td class="px-3 py-2.5">{{ $row['date'] }}</td>
                                <td class="px-3 py-2.5 font-mono text-xs font-bold">{{ $row['voucher_no'] }}</td>
                                <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ $row['narration'] ?: '-' }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums text-emerald-700 dark:text-emerald-400">{{ (float)$row['debit'] > 0 ? money($row['debit']) : '-' }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums text-rose-700 dark:text-rose-400">{{ (float)$row['credit'] > 0 ? money($row['credit']) : '-' }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums font-bold">{{ money($row['running_balance']) }} {{ strtoupper($row['running_dr_cr']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-3 py-6 text-center text-slate-400">{{ __('components.empty_title') }}</td></tr>
                        @endforelse
                    </tbody>
                    @if($bookData['rows']->isNotEmpty())
                        <tfoot class="bg-slate-50 dark:bg-slate-800 font-extrabold border-t-2 border-slate-200 dark:border-slate-700">
                            <tr>
                                <td colspan="3" class="px-3 py-2.5 text-right text-xs uppercase text-slate-500">Totals</td>
                                <td class="px-3 py-2.5 text-right tabular-nums">Rs. {{ money($bookData['totals']['debit']) }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums">Rs. {{ money($bookData['totals']['credit']) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            <div>{{ $bookData['rows']->links() }}</div>
        @endif
    </div>
</div>
