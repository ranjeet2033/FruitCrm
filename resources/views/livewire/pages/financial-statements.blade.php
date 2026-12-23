<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3 no-print">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m12.financial_reports') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Trial Balance, Profit & Loss, Balance Sheet, Group Summary & Party Outstanding</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('accounts.ledger') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition">{{ __('m12.ledger_and_party_statement') }}</a>
            <a href="{{ route('modules.show', 'accounts') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition">← Accounts Hub</a>
        </div>
    </div>

    {{-- Tabs & Controls --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs flex flex-wrap items-end justify-between gap-3 no-print">
        <div class="flex flex-wrap gap-2">
            @foreach([
                'trial_balance' => __('m12.trial_balance'),
                'pnl' => __('m12.profit_and_loss'),
                'balance_sheet' => __('m12.balance_sheet'),
                'group_summary' => __('m12.group_summary'),
                'outstanding' => __('m12.party_outstanding'),
            ] as $key => $label)
                <button type="button" wire:click="$set('tab', '{{ $key }}')"
                        class="px-3.5 py-2 rounded-xl text-sm font-bold transition cursor-pointer {{ $tab === $key ? 'bg-slate-900 dark:bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="flex flex-wrap items-end gap-2">
            @if($tab === 'group_summary')
                <select wire:model.live="groupId" class="text-sm">
                    @foreach($this->groups as $g)
                        <option value="{{ $g->id }}">{{ $g->name }}</option>
                    @endforeach
                </select>
            @endif
            @if($tab === 'outstanding')
                <input type="search" wire:model.live.debounce.200ms="search" placeholder="Search party name, code, mobile..." class="w-56 text-sm" />
            @endif
            <input type="date" wire:model.live="asOfDate" class="text-sm" />
            <button type="button" wire:click="exportExcel" class="px-4 py-2 rounded-xl text-xs font-bold shadow-xs transition border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 cursor-pointer">⬇ Excel</button>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl text-xs font-bold shadow-xs transition bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer">🖨 Print</button>
        </div>
    </div>

    {{-- Statement Content --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs space-y-4">
        @if($tab === 'trial_balance')
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-2.5">{{ __('m12.account') }}</th>
                            <th class="px-3 py-2.5 text-right">{{ __('m12.debit') }} (Rs.)</th>
                            <th class="px-3 py-2.5 text-right">{{ __('m12.credit') }} (Rs.)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($this->payload['groups'] as $group)
                            <tr class="bg-slate-50/80 dark:bg-slate-800/50 font-bold">
                                <td class="px-3 py-2">{{ $group['group_name'] }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ money($group['group_debit']) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ money($group['group_credit']) }}</td>
                            </tr>
                            @foreach($group['accounts'] as $acct)
                                <tr>
                                    <td class="px-6 py-1.5">
                                        <a href="{{ route('accounts.ledger', ['mode' => 'account', 'accountId' => $acct['account_id']]) }}"
                                           class="text-emerald-700 dark:text-emerald-400 hover:underline font-medium">
                                            {{ $acct['name'] }}
                                        </a>
                                    </td>
                                    <td class="px-3 py-1.5 text-right tabular-nums">{{ (float)$acct['debit'] > 0 ? money($acct['debit']) : '-' }}</td>
                                    <td class="px-3 py-1.5 text-right tabular-nums">{{ (float)$acct['credit'] > 0 ? money($acct['credit']) : '-' }}</td>
                                </tr>
                            @endforeach
                        @empty
                            <tr><td colspan="3" class="px-3 py-6 text-center text-slate-400">No ledger entries</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-emerald-50 dark:bg-emerald-950/40 font-extrabold border-t-2 border-emerald-200 dark:border-emerald-800">
                        <tr>
                            <td class="px-3 py-2.5">{{ __('m12.total') }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">Rs. {{ money($this->payload['total_debit']) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">Rs. {{ money($this->payload['total_credit']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @elseif($tab === 'pnl')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                    <h3 class="font-extrabold text-sm uppercase bg-slate-50 dark:bg-slate-800 px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ __('m12.expenses') }}</h3>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($this->payload['expenses'] as $row)
                                <tr><td class="px-3 py-2">{{ $row['group_name'] }}</td><td class="px-3 py-2 text-right tabular-nums">{{ money($row['amount']) }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="px-3 py-4 text-center text-slate-400">No expenses</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="font-extrabold bg-slate-50 dark:bg-slate-800 border-t">
                            <tr><td class="px-3 py-2.5">{{ __('m12.total_expense') }}</td><td class="px-3 py-2.5 text-right tabular-nums">Rs. {{ money($this->payload['total_expense']) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
                <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                    <h3 class="font-extrabold text-sm uppercase bg-slate-50 dark:bg-slate-800 px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ __('m12.incomes') }}</h3>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($this->payload['incomes'] as $row)
                                <tr><td class="px-3 py-2">{{ $row['group_name'] }}</td><td class="px-3 py-2 text-right tabular-nums">{{ money($row['amount']) }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="px-3 py-4 text-center text-slate-400">No incomes</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="font-extrabold bg-slate-50 dark:bg-slate-800 border-t">
                            <tr><td class="px-3 py-2.5">{{ __('m12.total_income') }}</td><td class="px-3 py-2.5 text-right tabular-nums">Rs. {{ money($this->payload['total_income']) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="p-4 rounded-2xl {{ $this->payload['is_profit'] ? 'bg-emerald-50 dark:bg-emerald-950/30 text-emerald-900 dark:text-emerald-200 border border-emerald-200 dark:border-emerald-800' : 'bg-rose-50 dark:bg-rose-950/30 text-rose-900 dark:text-rose-200 border border-rose-200 dark:border-rose-800' }} font-extrabold text-lg text-center tabular-nums">
                {{ $this->payload['is_profit'] ? __('m12.net_profit') : __('m12.net_loss') }}: Rs. {{ money($this->payload['net_profit']) }}
            </div>
        @elseif($tab === 'balance_sheet')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                    <h3 class="font-extrabold text-sm uppercase bg-slate-50 dark:bg-slate-800 px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ __('m12.liabilities_and_capital') }}</h3>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($this->payload['liabilities'] as $row)
                                <tr><td class="px-3 py-2">{{ $row['group_name'] }}</td><td class="px-3 py-2 text-right tabular-nums">{{ money($row['amount']) }}</td></tr>
                            @endforeach
                            <tr><td class="px-3 py-2 font-semibold">{{ __('m12.net_profit') }}</td><td class="px-3 py-2 text-right tabular-nums font-semibold">{{ money($this->payload['net_profit']) }}</td></tr>
                        </tbody>
                        <tfoot class="font-extrabold bg-slate-50 dark:bg-slate-800 border-t">
                            <tr><td class="px-3 py-2.5">{{ __('m12.total') }}</td><td class="px-3 py-2.5 text-right tabular-nums">Rs. {{ money($this->payload['total_liabilities']) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
                <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                    <h3 class="font-extrabold text-sm uppercase bg-slate-50 dark:bg-slate-800 px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ __('m12.assets') }}</h3>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($this->payload['assets'] as $row)
                                <tr><td class="px-3 py-2">{{ $row['group_name'] }}</td><td class="px-3 py-2 text-right tabular-nums">{{ money($row['amount']) }}</td></tr>
                            @endforeach
                        </tbody>
                        <tfoot class="font-extrabold bg-slate-50 dark:bg-slate-800 border-t">
                            <tr><td class="px-3 py-2.5">{{ __('m12.total') }}</td><td class="px-3 py-2.5 text-right tabular-nums">Rs. {{ money($this->payload['total_assets']) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @elseif($tab === 'group_summary')
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-2.5">{{ __('m12.account') }}</th>
                            <th class="px-3 py-2.5 text-right">{{ __('m03.opening_balance') }}</th>
                            <th class="px-3 py-2.5 text-right">{{ __('m12.debit') }}</th>
                            <th class="px-3 py-2.5 text-right">{{ __('m12.credit') }}</th>
                            <th class="px-3 py-2.5 text-right">{{ __('m12.closing_balance') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($this->payload['accounts'] as $row)
                            <tr>
                                <td class="px-3 py-2 font-semibold">{{ $row['name'] }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ $row['opening'] }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ money($row['debit']) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ money($row['credit']) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums font-bold">{{ money($row['closing']) }} {{ strtoupper($row['closing_dr_cr']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">No accounts in this group</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @elseif($tab === 'outstanding')
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-2.5">{{ __('m03.party_code') }}</th>
                            <th class="px-3 py-2.5">{{ __('m03.party_name') }}</th>
                            <th class="px-3 py-2.5">{{ __('m03.party_type') }}</th>
                            <th class="px-3 py-2.5">{{ __('m03.mobile') }}</th>
                            <th class="px-3 py-2.5 text-right">{{ __('m12.balance') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($this->payload['rows'] as $row)
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs font-bold">{{ $row['code'] }}</td>
                                <td class="px-3 py-2 font-semibold">{{ $row['name'] }}</td>
                                <td class="px-3 py-2"><span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold">{{ $row['type'] }}</span></td>
                                <td class="px-3 py-2">{{ $row['mobile'] ?: '-' }}</td>
                                <td class="px-3 py-2 text-right tabular-nums font-bold">Rs. {{ money($row['balance']) }} {{ strtoupper($row['dr_cr']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">No outstanding party balances</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $this->payload['rows']->links() }}</div>
        @endif
    </div>
</div>
