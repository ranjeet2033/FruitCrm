<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m07_m08.vehicle_profit_report') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Challan / Vehicle-wise Actual Sale vs Supplier Amount, Margin & Freight</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="exportCsv" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold transition cursor-pointer">
                ⬇ Export CSV
            </button>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition cursor-pointer">
                🖨 Print
            </button>
            <a href="{{ route('patti.manager') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition">
                ← {{ __('m07_m08.patti_manager') }}
            </a>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs print:hidden">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Search Challan / Vehicle</label>
                <input type="search" wire:model.live.debounce.200ms="search" placeholder="Search challan no. or vehicle number..." class="w-full">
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
    </div>

    {{-- Summary KPIs --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold uppercase text-slate-500">Actual Sale ({{ $summary['count'] }} Challans)</div>
            <div class="text-xl font-extrabold tabular-nums text-slate-900 dark:text-slate-100 mt-1">Rs. {{ money($summary['actual_sale']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold uppercase text-slate-500">Supplier Amount</div>
            <div class="text-xl font-extrabold tabular-nums text-slate-900 dark:text-slate-100 mt-1">Rs. {{ money($summary['supplier_amount']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-emerald-900 text-white shadow-xs">
            <div class="text-xs font-bold uppercase text-emerald-200">Total Margin</div>
            <div class="text-xl font-extrabold tabular-nums mt-1">Rs. {{ money($summary['margin']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold uppercase text-slate-500">Total Freight</div>
            <div class="text-xl font-extrabold tabular-nums text-amber-700 dark:text-amber-400 mt-1">Rs. {{ money($summary['freight']) }}</div>
        </div>
    </div>

    {{-- Report Table --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="p-3">Challan</th>
                        <th class="p-3">Date</th>
                        <th class="p-3">Vehicle</th>
                        <th class="p-3 text-right">Actual Sale</th>
                        <th class="p-3 text-right">Supplier Amount</th>
                        <th class="p-3 text-right">Margin</th>
                        <th class="p-3 text-right">Freight</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($rows as $r)
                        <tr>
                            <td class="p-3 font-mono text-xs font-bold">{{ $r['challan_no'] }}</td>
                            <td class="p-3">{{ dmy($r['date']) }}</td>
                            <td class="p-3 font-semibold">{{ $r['vehicle'] }}</td>
                            <td class="p-3 text-right tabular-nums">Rs. {{ money($r['actual_sale']) }}</td>
                            <td class="p-3 text-right tabular-nums">Rs. {{ money($r['supplier_amount']) }}</td>
                            <td class="p-3 text-right tabular-nums font-bold {{ (float) $r['margin'] >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600' }}">Rs. {{ money($r['margin']) }}</td>
                            <td class="p-3 text-right tabular-nums">Rs. {{ money($r['freight']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-6 text-center text-slate-400">No challans found for the selected filter</td></tr>
                    @endforelse
                </tbody>
                @if($rows->isNotEmpty())
                    <tfoot class="bg-slate-50 dark:bg-slate-800 font-extrabold border-t-2 border-slate-200 dark:border-slate-700">
                        <tr>
                            <td colspan="3" class="p-3 text-right uppercase text-xs text-slate-500">Totals</td>
                            <td class="p-3 text-right tabular-nums">Rs. {{ money($summary['actual_sale']) }}</td>
                            <td class="p-3 text-right tabular-nums">Rs. {{ money($summary['supplier_amount']) }}</td>
                            <td class="p-3 text-right tabular-nums text-emerald-700 dark:text-emerald-400">Rs. {{ money($summary['margin']) }}</td>
                            <td class="p-3 text-right tabular-nums">Rs. {{ money($summary['freight']) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
