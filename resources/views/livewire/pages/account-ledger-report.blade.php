<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3 no-print">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m12.ledger_and_party_statement') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Account Ledger & Party Statement with Running Balance, Search & Excel Export</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('accounts.statements') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition">{{ __('m12.financial_reports') }}</a>
            <a href="{{ route('accounts.vouchers') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition">+ {{ __('m12.voucher_entry') }}</a>
            <a href="{{ route('modules.show', 'accounts') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition">← Accounts Hub</a>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end no-print">
        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m12.report_mode') }}</label>
            <select wire:model.live="mode" class="w-full text-sm">
                <option value="account">{{ __('m12.account_ledger') }}</option>
                <option value="party">{{ __('m12.party_statement') }}</option>
            </select>
        </div>

        <div>
            @if($mode === 'party')
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m03.parties') }}</label>
                <select wire:model.live="partyId" class="w-full text-sm">
                    @foreach($this->parties as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->code }})</option>
                    @endforeach
                </select>
            @else
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m12.account') }}</label>
                <select wire:model.live="accountId" class="w-full text-sm">
                    @foreach($this->accounts as $a)
                        <option value="{{ $a->id }}">{{ $a->name }}</option>
                    @endforeach
                </select>
            @endif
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
            <input type="search" wire:model.live.debounce.200ms="search" placeholder="Voucher, type, narration..." class="w-full text-sm" />
        </div>

        <div class="flex gap-2">
            <button type="button" wire:click="exportExcel" class="flex-1 px-3 py-2.5 rounded-xl text-xs font-bold shadow-xs transition border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 cursor-pointer">⬇ Excel</button>
            <button type="button" onclick="window.print()" class="flex-1 px-3 py-2.5 rounded-xl text-xs font-bold shadow-xs transition bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer">🖨 Print</button>
        </div>
    </div>

    @if($this->report)
        @php($rep = $this->report)
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap justify-between items-center gap-4 border-b border-slate-200 dark:border-slate-800 pb-3">
                <div>
                    <h3 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">
                        {{ $mode === 'party' ? ($rep['party']?->name ?? 'Party') : ($rep['account']?->name ?? 'Account') }}
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ dmy($fromDate) }} — {{ dmy($toDate) }}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <div class="text-xs font-bold uppercase text-slate-500">{{ __('m03.opening_balance') }}</div>
                    <div class="text-base font-extrabold tabular-nums mt-0.5">Rs. {{ money($rep['opening_balance']) }} {{ strtoupper($rep['opening_dr_cr']) }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <div class="text-xs font-bold uppercase text-slate-500">Total {{ __('m12.debit') }}</div>
                    <div class="text-base font-extrabold tabular-nums text-rose-700 dark:text-rose-400 mt-0.5">Rs. {{ money($rep['total_debit']) }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <div class="text-xs font-bold uppercase text-slate-500">Total {{ __('m12.credit') }}</div>
                    <div class="text-base font-extrabold tabular-nums text-emerald-700 dark:text-emerald-400 mt-0.5">Rs. {{ money($rep['total_credit']) }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800">
                    <div class="text-xs font-bold uppercase text-emerald-700 dark:text-emerald-300">{{ __('m12.closing_balance') }}</div>
                    <div class="text-base font-extrabold tabular-nums text-emerald-900 dark:text-emerald-200 mt-0.5">Rs. {{ money($rep['closing_balance']) }} {{ strtoupper($rep['closing_dr_cr']) }}</div>
                </div>
            </div>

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
                            <th class="px-3 py-2.5 text-right">{{ __('m12.balance') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($rep['paginated_entries'] as $row)
                            <tr class="{{ $row['status'] === 'cancelled' ? 'opacity-60 line-through' : '' }}">
                                <td class="px-3 py-2.5 tabular-nums">{{ $row['date'] }}</td>
                                <td class="px-3 py-2.5 font-mono text-xs font-bold">{{ $row['voucher_no'] }}</td>
                                <td class="px-3 py-2.5"><span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold">{{ $row['type'] }}</span></td>
                                <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ $row['narration'] ?: '-' }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums text-rose-700 dark:text-rose-400">{{ (float)$row['debit'] > 0 ? money($row['debit']) : '-' }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums text-emerald-700 dark:text-emerald-400">{{ (float)$row['credit'] > 0 ? money($row['credit']) : '-' }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums font-bold">
                                    {{ money($row['running_balance']) }} {{ strtoupper($row['running_dr_cr']) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-3 py-6 text-center text-slate-400">{{ __('components.empty_title') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($rep['paginated_entries']->isNotEmpty())
                        <tfoot class="bg-slate-50 dark:bg-slate-800 font-extrabold border-t-2 border-slate-200 dark:border-slate-700">
                            <tr>
                                <td colspan="4" class="px-3 py-2.5 text-right text-xs uppercase text-slate-500">Totals</td>
                                <td class="px-3 py-2.5 text-right tabular-nums">Rs. {{ money($rep['total_debit']) }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums">Rs. {{ money($rep['total_credit']) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            <div>{{ $rep['paginated_entries']->links() }}</div>
        </div>
    @else
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-slate-400">
            Select an account or party to view its ledger statement.
        </div>
    @endif
</div>
