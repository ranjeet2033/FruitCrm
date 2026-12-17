<x-filament-panels::page>
    <div class="space-y-4 text-[15px]">
        <div class="flex flex-wrap gap-2">
            @foreach([
                'lot_wise' => __('m05.tab_lot_wise'),
                'store_wise' => __('m05.tab_store_wise'),
                'item_wise' => __('m05.tab_item_wise'),
                'ledger' => __('m05.tab_ledger'),
                'ageing' => __('m05.tab_ageing'),
                'wastage' => __('m05.tab_wastage'),
                'transfers' => __('m05.tab_transfers'),
            ] as $tab => $label)
                <button
                    type="button"
                    wire:click="$set('activeTab', '{{ $tab }}')"
                    class="px-3.5 py-2 rounded-xl font-bold text-sm {{ $activeTab === $tab ? 'bg-primary-600 text-white' : 'bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 overflow-x-auto">
            @if($activeTab === 'lot_wise')
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Lot</th><th class="p-2">Item</th><th class="p-2">Store</th><th class="p-2 text-right">Bal Qty</th><th class="p-2 text-right">Bal Wt</th><th class="p-2 text-right">Cost Value</th></tr></thead>
                    <tbody>
                        @foreach($lotWise as $row)
                            <tr class="border-t"><td class="p-2 font-bold">{{ $row->lot_no }}</td><td class="p-2">{{ $row->item?->localizedName() }}</td><td class="p-2">{{ $row->store?->name ?? '-' }}</td><td class="p-2 text-right">{{ number_format((float)$row->balance_qty, 0) }}</td><td class="p-2 text-right">{{ weight($row->balance_weight) }}</td><td class="p-2 text-right">Rs. {{ money($row->cost_amount) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($activeTab === 'store_wise')
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Store</th><th class="p-2 text-right">Lots</th><th class="p-2 text-right">Qty</th><th class="p-2 text-right">Weight (kg)</th></tr></thead>
                    <tbody>
                        @foreach($storeWise as $row)
                            <tr class="border-t"><td class="p-2 font-bold">{{ $row->store_name }}</td><td class="p-2 text-right">{{ $row->lot_count }}</td><td class="p-2 text-right">{{ number_format((float)$row->total_qty, 0) }}</td><td class="p-2 text-right">{{ weight($row->total_weight) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($activeTab === 'item_wise')
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Item</th><th class="p-2 text-right">Lots</th><th class="p-2 text-right">Qty</th><th class="p-2 text-right">Weight (kg)</th></tr></thead>
                    <tbody>
                        @foreach($itemWise as $row)
                            <tr class="border-t"><td class="p-2 font-bold">{{ $row->item_name }}</td><td class="p-2 text-right">{{ $row->lot_count }}</td><td class="p-2 text-right">{{ number_format((float)$row->total_qty, 0) }}</td><td class="p-2 text-right">{{ weight($row->total_weight) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($activeTab === 'ageing')
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    @foreach($ageing as $bucket)
                        <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-800">
                            <div class="text-xs font-bold uppercase text-gray-500">{{ $bucket['bucket'] }} {{ __('m05.days') }}</div>
                            <div class="text-xl font-extrabold mt-1">{{ number_format((float)$bucket['total_qty'], 0) }} qty / {{ weight($bucket['total_weight']) }} kg</div>
                            <div class="text-xs text-gray-500 mt-1">{{ $bucket['lots']->count() }} lots</div>
                        </div>
                    @endforeach
                </div>
            @elseif($activeTab === 'ledger')
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Date</th><th class="p-2">Lot</th><th class="p-2">Type</th><th class="p-2 text-right">In</th><th class="p-2 text-right">Out</th><th class="p-2">Remarks</th></tr></thead>
                    <tbody>
                        @foreach($ledger as $row)
                            <tr class="border-t"><td class="p-2">{{ dmy($row->date) }}</td><td class="p-2 font-bold">{{ $row->lot?->lot_no }}</td><td class="p-2">{{ $row->movement_type }}</td><td class="p-2 text-right">{{ number_format((float)$row->qty_in, 0) }} / {{ weight($row->weight_in) }}</td><td class="p-2 text-right">{{ number_format((float)$row->qty_out, 0) }} / {{ weight($row->weight_out) }}</td><td class="p-2">{{ $row->remarks }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($activeTab === 'wastage')
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">No</th><th class="p-2">Date</th><th class="p-2">Lot</th><th class="p-2">Type</th><th class="p-2 text-right">Qty / Wt</th><th class="p-2">Reason</th></tr></thead>
                    <tbody>
                        @foreach($wastage as $row)
                            <tr class="border-t"><td class="p-2 font-bold">{{ $row->adjustment_no }}</td><td class="p-2">{{ dmy($row->date) }}</td><td class="p-2">{{ $row->lot?->lot_no }}</td><td class="p-2">{{ $row->adjustment_type?->label() }}</td><td class="p-2 text-right">{{ number_format((float)$row->qty, 0) }} / {{ weight($row->weight) }}</td><td class="p-2">{{ $row->reason }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">No</th><th class="p-2">Date</th><th class="p-2">Lot</th><th class="p-2">Dest</th><th class="p-2 text-right">Qty / Wt</th><th class="p-2">Status</th></tr></thead>
                    <tbody>
                        @foreach($transfers as $row)
                            <tr class="border-t"><td class="p-2 font-bold">{{ $row->transfer_no }}</td><td class="p-2">{{ dmy($row->date) }}</td><td class="p-2">{{ $row->lot?->lot_no }}</td><td class="p-2">{{ $row->toStore?->name ?? $row->destination_mandi }}</td><td class="p-2 text-right">{{ number_format((float)$row->qty, 0) }} / {{ weight($row->weight) }}</td><td class="p-2">{{ $row->status?->label() }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</x-filament-panels::page>
