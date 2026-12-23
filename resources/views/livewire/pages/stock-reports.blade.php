<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m05.stock_reports') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Lot-Wise, Store-Wise, Item-Wise Stock, Ledger, Ageing, Wastage & Transfers</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($activeTab !== 'ageing')
                <button type="button" wire:click="exportCsv" class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-xs font-bold transition cursor-pointer">
                    ⬇ Export CSV
                </button>
            @endif
            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition cursor-pointer">
                🖨 Print
            </button>
            <a href="{{ route('stock.lots') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition">
                ← {{ __('m05.lot_management') }}
            </a>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2 print:hidden">
        @foreach([
            'lot_wise' => __('m05.tab_lot_wise'),
            'store_wise' => __('m05.tab_store_wise'),
            'item_wise' => __('m05.tab_item_wise'),
            'supplier_wise' => __('m05.tab_supplier_wise'),
            'ledger' => __('m05.tab_ledger'),
            'ageing' => __('m05.tab_ageing'),
            'wastage' => __('m05.tab_wastage'),
            'transfers' => __('m05.tab_transfers'),
        ] as $tab => $label)
            <button
                type="button"
                wire:click="$set('activeTab', '{{ $tab }}')"
                class="px-4 py-2.5 rounded-xl font-bold text-sm transition cursor-pointer {{ $activeTab === $tab ? 'bg-slate-900 dark:bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-emerald-500' }}"
            >
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- Filters --}}
    @if($activeTab !== 'ageing')
        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs print:hidden">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div class="lg:col-span-2">
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Search</label>
                    <input type="search" wire:model.live.debounce.200ms="search" placeholder="Search lot, item, store, remarks..." class="w-full">
                </div>
                @if(in_array($activeTab, ['lot_wise', 'ledger'], true))
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m04.store') }}</label>
                        <select wire:model.live="storeId" class="w-full">
                            <option value="">All Stores</option>
                            @foreach($stores as $st)
                                <option value="{{ $st->id }}">{{ $st->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m04.item') }}</label>
                        <select wire:model.live="itemId" class="w-full">
                            <option value="">All Items</option>
                            @foreach($items as $it)
                                <option value="{{ $it->id }}">{{ $it->localizedName() }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if(in_array($activeTab, ['ledger', 'wastage', 'transfers'], true))
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">From Date</label>
                        <input type="date" wire:model.live="fromDate" class="w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">To Date</label>
                        <input type="date" wire:model.live="toDate" class="w-full">
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Report Content --}}
    <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        @if($activeTab === 'lot_wise')
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr><th class="p-3">Lot</th><th class="p-3">Item</th><th class="p-3">Store</th><th class="p-3 text-right">Bal Qty</th><th class="p-3 text-right">Bal Wt</th><th class="p-3 text-right">Cost Value</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($lotWise as $row)
                            <tr><td class="p-3 font-mono text-xs font-bold">{{ $row->lot_no }}</td><td class="p-3 font-semibold">{{ $row->item?->localizedName() }}</td><td class="p-3">{{ $row->store?->name ?? '-' }}</td><td class="p-3 text-right tabular-nums">{{ number_format((float)$row->balance_qty, 0) }}</td><td class="p-3 text-right tabular-nums">{{ weight($row->balance_weight) }}</td><td class="p-3 text-right tabular-nums font-bold">Rs. {{ money($row->cost_amount) }}</td></tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-slate-400">No lot stock found</td></tr>
                        @endforelse
                    </tbody>
                    @if($lotWise->isNotEmpty())
                        <tfoot class="bg-slate-50 dark:bg-slate-800 font-extrabold border-t-2 border-slate-200 dark:border-slate-700">
                            <tr><td colspan="3" class="p-3 text-right text-xs uppercase text-slate-500">Totals</td><td class="p-3 text-right tabular-nums">{{ number_format((float)$lotWiseTotals['qty'], 0) }}</td><td class="p-3 text-right tabular-nums">{{ weight($lotWiseTotals['weight']) }}</td><td class="p-3 text-right tabular-nums">Rs. {{ money($lotWiseTotals['cost']) }}</td></tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            <div>{{ $lotWise->links() }}</div>
        @elseif($activeTab === 'store_wise')
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr><th class="p-3">Store</th><th class="p-3 text-right">Lots</th><th class="p-3 text-right">Qty</th><th class="p-3 text-right">Weight (kg)</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($storeWise as $row)
                            <tr><td class="p-3 font-bold">{{ $row->store_name }}</td><td class="p-3 text-right tabular-nums">{{ $row->lot_count }}</td><td class="p-3 text-right tabular-nums">{{ number_format((float)$row->total_qty, 0) }}</td><td class="p-3 text-right tabular-nums font-bold">{{ weight($row->total_weight) }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="p-6 text-center text-slate-400">No store stock found</td></tr>
                        @endforelse
                    </tbody>
                    @if($storeWise->isNotEmpty())
                        <tfoot class="bg-slate-50 dark:bg-slate-800 font-extrabold border-t-2 border-slate-200 dark:border-slate-700">
                            <tr><td class="p-3 text-right text-xs uppercase text-slate-500">Totals</td><td class="p-3 text-right tabular-nums">{{ $storeWiseTotals['lots'] }}</td><td class="p-3 text-right tabular-nums">{{ number_format((float)$storeWiseTotals['qty'], 0) }}</td><td class="p-3 text-right tabular-nums">{{ weight($storeWiseTotals['weight']) }}</td></tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            <div>{{ $storeWise->links() }}</div>
        @elseif($activeTab === 'item_wise')
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr><th class="p-3">Item</th><th class="p-3 text-right">Lots</th><th class="p-3 text-right">Qty</th><th class="p-3 text-right">Weight (kg)</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($itemWise as $row)
                            <tr><td class="p-3 font-bold">{{ $row->item_name }}</td><td class="p-3 text-right tabular-nums">{{ $row->lot_count }}</td><td class="p-3 text-right tabular-nums">{{ number_format((float)$row->total_qty, 0) }}</td><td class="p-3 text-right tabular-nums font-bold">{{ weight($row->total_weight) }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="p-6 text-center text-slate-400">No item stock found</td></tr>
                        @endforelse
                    </tbody>
                    @if($itemWise->isNotEmpty())
                        <tfoot class="bg-slate-50 dark:bg-slate-800 font-extrabold border-t-2 border-slate-200 dark:border-slate-700">
                            <tr><td class="p-3 text-right text-xs uppercase text-slate-500">Totals</td><td class="p-3 text-right tabular-nums">{{ $itemWiseTotals['lots'] }}</td><td class="p-3 text-right tabular-nums">{{ number_format((float)$itemWiseTotals['qty'], 0) }}</td><td class="p-3 text-right tabular-nums">{{ weight($itemWiseTotals['weight']) }}</td></tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            <div>{{ $itemWise->links() }}</div>
        @elseif($activeTab === 'supplier_wise')
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr><th class="p-3">Supplier</th><th class="p-3 text-right">Lots</th><th class="p-3 text-right">Qty</th><th class="p-3 text-right">Weight (kg)</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($supplierWise as $row)
                            <tr><td class="p-3 font-bold">{{ $row->supplier_code }} - {{ $row->supplier_name }}</td><td class="p-3 text-right tabular-nums">{{ $row->lot_count }}</td><td class="p-3 text-right tabular-nums">{{ number_format((float)$row->total_qty, 0) }}</td><td class="p-3 text-right tabular-nums font-bold">{{ weight($row->total_weight) }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="p-6 text-center text-slate-400">No supplier stock found</td></tr>
                        @endforelse
                    </tbody>
                    @if($supplierWise->isNotEmpty())
                        <tfoot class="bg-slate-50 dark:bg-slate-800 font-extrabold border-t-2 border-slate-200 dark:border-slate-700">
                            <tr><td class="p-3 text-right text-xs uppercase text-slate-500">Totals</td><td class="p-3 text-right tabular-nums">{{ $supplierWiseTotals['lots'] }}</td><td class="p-3 text-right tabular-nums">{{ number_format((float)$supplierWiseTotals['qty'], 0) }}</td><td class="p-3 text-right tabular-nums">{{ weight($supplierWiseTotals['weight']) }}</td></tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            <div>{{ $supplierWise->links() }}</div>
        @elseif($activeTab === 'ageing')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach($ageing as $idx => $bucket)
                    @php
                        $bucketColors = [
                            0 => 'bg-emerald-50 dark:bg-emerald-900/20 border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200',
                            1 => 'bg-amber-50 dark:bg-amber-900/20 border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200',
                            2 => 'bg-orange-50 dark:bg-orange-900/20 border-orange-200 dark:border-orange-800 text-orange-900 dark:text-orange-200',
                            3 => 'bg-rose-50 dark:bg-rose-900/20 border-rose-200 dark:border-rose-800 text-rose-900 dark:text-rose-200',
                        ];
                        $cls = $bucketColors[$idx] ?? 'bg-slate-50 border-slate-200 text-slate-900';
                    @endphp
                    <div class="p-4 rounded-2xl border {{ $cls }}">
                        <div class="text-xs font-bold uppercase opacity-80">{{ $bucket['bucket'] }} {{ __('m05.days') }}</div>
                        <div class="text-xl font-extrabold tabular-nums mt-1">{{ number_format((float)$bucket['total_qty'], 0) }} qty / {{ weight($bucket['total_weight']) }} kg</div>
                        <div class="text-xs opacity-80 mt-1">{{ $bucket['lots']->count() }} lots</div>
                        @if($bucket['lots']->isNotEmpty())
                            <div class="text-[11px] mt-2 opacity-90 font-mono truncate">{{ $bucket['lots']->take(4)->pluck('lot_no')->implode(', ') }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @elseif($activeTab === 'ledger')
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr><th class="p-3">Date</th><th class="p-3">Lot</th><th class="p-3">Type</th><th class="p-3 text-right">In (Qty / Wt)</th><th class="p-3 text-right">Out (Qty / Wt)</th><th class="p-3">Remarks</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($ledger as $row)
                            <tr><td class="p-3">{{ dmy($row->date) }}</td><td class="p-3 font-mono text-xs font-bold">{{ $row->lot?->lot_no }}</td><td class="p-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold">{{ $row->movement_type }}</span></td><td class="p-3 text-right tabular-nums text-emerald-700 dark:text-emerald-400">{{ number_format((float)$row->qty_in, 0) }} / {{ weight($row->weight_in) }}</td><td class="p-3 text-right tabular-nums text-rose-700 dark:text-rose-400">{{ number_format((float)$row->qty_out, 0) }} / {{ weight($row->weight_out) }}</td><td class="p-3 text-slate-600 dark:text-slate-300">{{ $row->remarks ?: '—' }}</td></tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-slate-400">No ledger movements in selected range</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $ledger->links() }}</div>
        @elseif($activeTab === 'wastage')
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr><th class="p-3">No</th><th class="p-3">Date</th><th class="p-3">Lot</th><th class="p-3">Type</th><th class="p-3 text-right">Qty / Wt</th><th class="p-3">Reason</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($wastage as $row)
                            <tr><td class="p-3 font-mono text-xs font-bold">{{ $row->adjustment_no }}</td><td class="p-3">{{ dmy($row->date) }}</td><td class="p-3 font-semibold">{{ $row->lot?->lot_no }}</td><td class="p-3">{{ $row->adjustment_type?->label() }}</td><td class="p-3 text-right tabular-nums">{{ number_format((float)$row->qty, 0) }} / {{ weight($row->weight) }}</td><td class="p-3">{{ $row->reason }}</td></tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-slate-400">No wastage adjustments in selected range</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $wastage->links() }}</div>
        @else
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr><th class="p-3">No</th><th class="p-3">Date</th><th class="p-3">Lot</th><th class="p-3">Dest</th><th class="p-3 text-right">Qty / Wt</th><th class="p-3">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($transfers as $row)
                            <tr><td class="p-3 font-mono text-xs font-bold">{{ $row->transfer_no }}</td><td class="p-3">{{ dmy($row->date) }}</td><td class="p-3 font-semibold">{{ $row->lot?->lot_no }}</td><td class="p-3">{{ $row->toStore?->name ?? $row->destination_mandi }}</td><td class="p-3 text-right tabular-nums">{{ number_format((float)$row->qty, 0) }} / {{ weight($row->weight) }}</td><td class="p-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold">{{ $row->status?->label() }}</span></td></tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-slate-400">No stock transfers in selected range</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $transfers->links() }}</div>
        @endif
    </div>
</div>
