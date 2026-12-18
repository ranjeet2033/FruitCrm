<x-filament-panels::page>
    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-x-auto text-[15px]">
        <table class="w-full text-sm">
            <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-3">Challan</th><th class="p-3">Date</th><th class="p-3">Vehicle</th><th class="p-3 text-right">Actual Sale</th><th class="p-3 text-right">Supplier Amount</th><th class="p-3 text-right">Margin</th><th class="p-3 text-right">Freight</th></tr></thead>
            <tbody>
                @foreach($rows as $r)
                    <tr class="border-t">
                        <td class="p-3 font-bold">{{ $r['challan_no'] }}</td>
                        <td class="p-3">{{ dmy($r['date']) }}</td>
                        <td class="p-3">{{ $r['vehicle'] }}</td>
                        <td class="p-3 text-right">Rs. {{ money($r['actual_sale']) }}</td>
                        <td class="p-3 text-right">Rs. {{ money($r['supplier_amount']) }}</td>
                        <td class="p-3 text-right font-bold text-emerald-700">Rs. {{ money($r['margin']) }}</td>
                        <td class="p-3 text-right">Rs. {{ money($r['freight']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
