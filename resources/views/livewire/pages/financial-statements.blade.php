<div class="space-y-5">
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 flex flex-wrap items-end justify-between gap-3 no-print">
            <div class="flex flex-wrap gap-2">
                @foreach([
                    'trial_balance' => __('m12.trial_balance'),
                    'pnl' => __('m12.profit_and_loss'),
                    'balance_sheet' => __('m12.balance_sheet'),
                    'group_summary' => __('m12.group_summary'),
                    'outstanding' => __('m12.party_outstanding'),
                ] as $key => $label)
                    <button type="button" wire:click="$set('tab', '{{ $key }}')"
                            class="px-3.5 py-2 rounded-lg text-sm font-bold {{ $tab === $key ? 'bg-emerald-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-end gap-2">
                @if($tab === 'group_summary')
                    <select wire:model.live="groupId" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                        @foreach($this->groups as $g)
                            <option value="{{ $g->id }}">{{ $g->name }}</option>
                        @endforeach
                    </select>
                @endif
                <input type="date" wire:model.live="asOfDate" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                <button type="button" wire:click="exportExcel" class="px-4 py-2 rounded-xl text-sm font-bold shadow-xs transition border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50">⬇ Excel</button>
                <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl text-sm font-bold shadow-xs transition bg-sky-600 hover:bg-sky-700 text-white">🖨 Print</button>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 overflow-x-auto">
            @if($tab === 'trial_balance')
                <table class="w-full text-sm text-left border">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2">{{ __('m12.account') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('m12.debit') }} (Rs.)</th>
                            <th class="px-3 py-2 text-right">{{ __('m12.credit') }} (Rs.)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach($this->payload['groups'] as $group)
                            <tr class="bg-gray-50/70 dark:bg-gray-800/50 font-bold">
                                <td class="px-3 py-2">{{ $group['group_name'] }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ money($group['group_debit']) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ money($group['group_credit']) }}</td>
                            </tr>
                            @foreach($group['accounts'] as $acct)
                                <tr>
                                    <td class="px-6 py-1.5">
                                        <a href="{{ route('accounts.ledger', ['mode' => 'account', 'accountId' => $acct['account_id']]) }}"
                                           class="text-emerald-700 dark:text-emerald-400 hover:underline">
                                            {{ $acct['name'] }}
                                        </a>
                                    </td>
                                    <td class="px-3 py-1.5 text-right tabular-nums">{{ (float)$acct['debit'] > 0 ? money($acct['debit']) : '-' }}</td>
                                    <td class="px-3 py-1.5 text-right tabular-nums">{{ (float)$acct['credit'] > 0 ? money($acct['credit']) : '-' }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                    <tfoot class="bg-emerald-50 dark:bg-emerald-950/40 font-extrabold">
                        <tr>
                            <td class="px-3 py-2">{{ __('m12.total') }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">Rs. {{ money($this->payload['total_debit']) }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">Rs. {{ money($this->payload['total_credit']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            @elseif($tab === 'pnl')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h3 class="font-bold text-base mb-2">{{ __('m12.expenses') }}</h3>
                        <table class="w-full text-sm border">
                            @foreach($this->payload['expenses'] as $row)
                                <tr class="border-b"><td class="px-3 py-2">{{ $row['group_name'] }}</td><td class="px-3 py-2 text-right tabular-nums">{{ money($row['amount']) }}</td></tr>
                            @endforeach
                            <tr class="font-bold bg-gray-50 dark:bg-gray-800"><td class="px-3 py-2">{{ __('m12.total_expense') }}</td><td class="px-3 py-2 text-right">Rs. {{ money($this->payload['total_expense']) }}</td></tr>
                        </table>
                    </div>
                    <div>
                        <h3 class="font-bold text-base mb-2">{{ __('m12.incomes') }}</h3>
                        <table class="w-full text-sm border">
                            @foreach($this->payload['incomes'] as $row)
                                <tr class="border-b"><td class="px-3 py-2">{{ $row['group_name'] }}</td><td class="px-3 py-2 text-right tabular-nums">{{ money($row['amount']) }}</td></tr>
                            @endforeach
                            <tr class="font-bold bg-gray-50 dark:bg-gray-800"><td class="px-3 py-2">{{ __('m12.total_income') }}</td><td class="px-3 py-2 text-right">Rs. {{ money($this->payload['total_income']) }}</td></tr>
                        </table>
                    </div>
                </div>
                <div class="mt-4 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 font-extrabold text-lg text-center">
                    {{ $this->payload['is_profit'] ? __('m12.net_profit') : __('m12.net_loss') }}: Rs. {{ money($this->payload['net_profit']) }}
                </div>
            @elseif($tab === 'balance_sheet')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h3 class="font-bold text-base mb-2">{{ __('m12.liabilities_and_capital') }}</h3>
                        <table class="w-full text-sm border">
                            @foreach($this->payload['liabilities'] as $row)
                                <tr class="border-b"><td class="px-3 py-2">{{ $row['group_name'] }}</td><td class="px-3 py-2 text-right tabular-nums">{{ money($row['amount']) }}</td></tr>
                            @endforeach
                            <tr class="border-b"><td class="px-3 py-2">{{ __('m12.net_profit') }}</td><td class="px-3 py-2 text-right tabular-nums">{{ money($this->payload['net_profit']) }}</td></tr>
                            <tr class="font-bold bg-gray-50 dark:bg-gray-800"><td class="px-3 py-2">{{ __('m12.total') }}</td><td class="px-3 py-2 text-right">Rs. {{ money($this->payload['total_liabilities']) }}</td></tr>
                        </table>
                    </div>
                    <div>
                        <h3 class="font-bold text-base mb-2">{{ __('m12.assets') }}</h3>
                        <table class="w-full text-sm border">
                            @foreach($this->payload['assets'] as $row)
                                <tr class="border-b"><td class="px-3 py-2">{{ $row['group_name'] }}</td><td class="px-3 py-2 text-right tabular-nums">{{ money($row['amount']) }}</td></tr>
                            @endforeach
                            <tr class="font-bold bg-gray-50 dark:bg-gray-800"><td class="px-3 py-2">{{ __('m12.total') }}</td><td class="px-3 py-2 text-right">Rs. {{ money($this->payload['total_assets']) }}</td></tr>
                        </table>
                    </div>
                </div>
            @elseif($tab === 'group_summary')
                <table class="w-full text-sm border">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2">{{ __('m12.account') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('m03.opening_balance') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('m12.debit') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('m12.credit') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('m12.closing_balance') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach($this->payload['accounts'] as $row)
                            <tr>
                                <td class="px-3 py-2">{{ $row['name'] }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ $row['opening'] }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ money($row['debit']) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ money($row['credit']) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums font-bold">{{ money($row['closing']) }} {{ strtoupper($row['closing_dr_cr']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($tab === 'outstanding')
                <table class="w-full text-sm border">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2">{{ __('m03.party_code') }}</th>
                            <th class="px-3 py-2">{{ __('m03.party_name') }}</th>
                            <th class="px-3 py-2">{{ __('m03.party_type') }}</th>
                            <th class="px-3 py-2">{{ __('m03.mobile') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('m12.balance') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach($this->payload['rows'] as $row)
                            <tr>
                                <td class="px-3 py-2 font-mono">{{ $row['code'] }}</td>
                                <td class="px-3 py-2 font-semibold">{{ $row['name'] }}</td>
                                <td class="px-3 py-2">{{ $row['type'] }}</td>
                                <td class="px-3 py-2">{{ $row['mobile'] ?: '-' }}</td>
                                <td class="px-3 py-2 text-right tabular-nums font-bold">Rs. {{ money($row['balance']) }} {{ strtoupper($row['dr_cr']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>
