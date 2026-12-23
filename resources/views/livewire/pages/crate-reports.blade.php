<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m10.crate_reports') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Party Crate Balances & Ageing, Crate Ledger, Date-Wise Movement & Lost Crates</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="exportCsv" class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-xs font-bold transition cursor-pointer">
                ⬇ Export CSV
            </button>
            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition cursor-pointer">
                🖨 Print
            </button>
            <a href="{{ route('crates.manager') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition">
                ← {{ __('m10.crate_management') }}
            </a>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2 print:hidden">
        @foreach([
            'balances' => __('m10.tab_balances'),
            'ledger' => __('m10.tab_ledger'),
            'movement' => __('m10.tab_movement'),
            'lost' => __('m10.tab_lost'),
        ] as $tab => $label)
            <button type="button" wire:click="$set('activeTab', '{{ $tab }}')"
                class="px-4 py-2.5 rounded-xl font-bold text-sm transition cursor-pointer {{ $activeTab === $tab ? 'bg-slate-900 dark:bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-emerald-500' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        @if($activeTab === 'balances')
            <div class="flex flex-wrap justify-between items-center gap-3 print:hidden">
                <input type="search" wire:model.live.debounce.200ms="search" placeholder="Search party name or code..." class="w-64 text-sm">
                <div class="px-4 py-2 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 text-xs font-extrabold tabular-nums">
                    Total Balance Held: {{ number_format((float) $balancesTotals['balance'], 0) }} crates
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="p-3">{{ __('m10.party') }}</th>
                            <th class="p-3 text-right">Issued</th>
                            <th class="p-3 text-right">Received</th>
                            <th class="p-3 text-right">{{ __('m10.running_balance') }}</th>
                            <th class="p-3">{{ __('m10.age_days') }}</th>
                            <th class="p-3 text-right">{{ __('app.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($balances as $b)
                            <tr>
                                <td class="p-3 font-bold">{{ $b['party_code'] }} - {{ $b['party_name'] }}</td>
                                <td class="p-3 text-right tabular-nums">{{ number_format((float)$b['issued'], 0) }}</td>
                                <td class="p-3 text-right tabular-nums">{{ number_format((float)$b['received'], 0) }}</td>
                                <td class="p-3 text-right tabular-nums font-extrabold {{ (float)$b['balance'] > 0 ? 'text-rose-700 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' }}">{{ number_format((float)$b['balance'], 0) }}</td>
                                <td class="p-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold">{{ $b['age_days'] }} {{ __('m10.age_days') }}</span></td>
                                <td class="p-3 text-right space-x-1 whitespace-nowrap">
                                    <button type="button" wire:click="viewPartyLedger({{ $b['party_id'] }})" class="px-2.5 py-1 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-900 text-xs font-bold cursor-pointer">Ledger</button>
                                    <a href="{{ route('crates.statement.pdf', $b['party_id']) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-xs font-bold">PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-slate-400">No party crate balances found</td></tr>
                        @endforelse
                    </tbody>
                    @if($balances->isNotEmpty())
                        <tfoot class="bg-slate-50 dark:bg-slate-800 font-extrabold border-t-2 border-slate-200 dark:border-slate-700">
                            <tr>
                                <td class="p-3 text-right text-xs uppercase text-slate-500">Totals</td>
                                <td class="p-3 text-right tabular-nums">{{ number_format((float)$balancesTotals['issued'], 0) }}</td>
                                <td class="p-3 text-right tabular-nums">{{ number_format((float)$balancesTotals['received'], 0) }}</td>
                                <td class="p-3 text-right tabular-nums">{{ number_format((float)$balancesTotals['balance'], 0) }}</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            <div>{{ $balances->links() }}</div>
        @elseif($activeTab === 'ledger')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end print:hidden">
                <div class="lg:col-span-2">
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m10.party') }}</label>
                    <select wire:model.live="selectedPartyId" class="w-full">
                        <option value="">-- {{ __('m10.party') }} --</option>
                        @foreach($parties as $p)
                            <option value="{{ $p->id }}">{{ $p->code }} - {{ $p->localizedName() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">From Date</label>
                    <input type="date" wire:model.live="fromDate" class="w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">To Date</label>
                    <input type="date" wire:model.live="toDate" class="w-full">
                </div>
            </div>

            @if($selectedPartyId)
                <div class="flex flex-wrap gap-2 print:hidden">
                    <a href="{{ route('crates.statement.pdf', $selectedPartyId) }}" target="_blank" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition">📄 {{ __('m10.download_pdf') }}</a>
                    @if($whatsappUrl)
                        <a href="{{ $whatsappUrl }}" target="_blank" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">💬 {{ __('m10.whatsapp_share') }}</a>
                    @endif
                </div>
            @endif

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="p-3">Date</th>
                            <th class="p-3">Type</th>
                            <th class="p-3">Crate</th>
                            <th class="p-3 text-right">Issued</th>
                            <th class="p-3 text-right">Received</th>
                            <th class="p-3 text-right">{{ __('m10.running_balance') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($ledger as $row)
                            <tr>
                                <td class="p-3">{{ dmy($row['date']) }}</td>
                                <td class="p-3">{{ $row['type'] }}</td>
                                <td class="p-3">{{ $row['crate_type'] }}</td>
                                <td class="p-3 text-right tabular-nums text-rose-700 dark:text-rose-400">{{ number_format((float)$row['issued'], 0) }}</td>
                                <td class="p-3 text-right tabular-nums text-emerald-700 dark:text-emerald-400">{{ number_format((float)$row['received'], 0) }}</td>
                                <td class="p-3 text-right tabular-nums font-bold">{{ number_format((float)$row['balance'], 0) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-slate-400">{{ $selectedPartyId ? 'No crate transactions in selected date range' : 'Select a party to view crate ledger' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($ledger, 'links'))
                <div>{{ $ledger->links() }}</div>
            @endif
        @elseif($activeTab === 'movement')
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end print:hidden">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Search Party / Crate</label>
                    <input type="search" wire:model.live.debounce.200ms="search" placeholder="Search party or crate..." class="w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">From Date</label>
                    <input type="date" wire:model.live="fromDate" class="w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">To Date</label>
                    <input type="date" wire:model.live="toDate" class="w-full">
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr><th class="p-3">Date</th><th class="p-3">Party</th><th class="p-3">Crate</th><th class="p-3">Type</th><th class="p-3 text-right">In / Out</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($movement as $row)
                            <tr><td class="p-3">{{ dmy($row->date) }}</td><td class="p-3 font-semibold">{{ $row->party?->localizedName() ?? 'Own' }}</td><td class="p-3">{{ $row->crateType?->name }}</td><td class="p-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold">{{ $row->transaction_type?->label() }}</span></td><td class="p-3 text-right tabular-nums">{{ number_format((float)$row->received, 0) }} / {{ number_format((float)$row->issued, 0) }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="p-6 text-center text-slate-400">No crate movement in selected range</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($movement, 'links'))
                <div>{{ $movement->links() }}</div>
            @endif
        @else
            <div class="flex flex-wrap justify-between items-center gap-3 print:hidden">
                <input type="search" wire:model.live.debounce.200ms="search" placeholder="Search party or crate..." class="w-64 text-sm">
            </div>
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr><th class="p-3">Date</th><th class="p-3">Party</th><th class="p-3">Crate</th><th class="p-3 text-right">Qty</th><th class="p-3 text-right">Charge (Rs.)</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($lost as $row)
                            <tr><td class="p-3">{{ dmy($row->date) }}</td><td class="p-3 font-semibold">{{ $row->party?->localizedName() ?? 'Own' }}</td><td class="p-3">{{ $row->crateType?->name }}</td><td class="p-3 text-right tabular-nums">{{ number_format((float)max((float)$row->received, (float)$row->issued), 0) }}</td><td class="p-3 text-right tabular-nums font-bold text-rose-700 dark:text-rose-400">Rs. {{ money($row->charge_amount) }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="p-6 text-center text-slate-400">No lost/damaged crate records</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($lost, 'links'))
                <div>{{ $lost->links() }}</div>
            @endif
        @endif
    </div>
</div>
