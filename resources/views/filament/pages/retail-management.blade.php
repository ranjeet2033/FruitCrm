<x-filament-panels::page>
    <div class="flex flex-wrap gap-2 mb-4">
        @foreach (['rates' => __('m15.daily_rate_board'), 'purchase' => __('m15.retail_purchase_bill'), 'stock' => __('m15.retail_stock'), 'wastage' => __('m15.wastage_shrinkage'), 'deliveries' => __('m15.home_delivery')] as $key => $label)
            <button type="button" wire:click="$set('activeTab', '{{ $key }}')"
                class="px-4 py-2 rounded-lg text-sm font-semibold {{ $activeTab === $key ? 'bg-primary-600 text-white' : 'bg-white border text-gray-700' }}">
                {{ $label }}
            </button>
        @endforeach
        <a href="{{ route('pos.index') }}" class="ml-auto px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-bold">
            {{ __('m15.title') }} →
        </a>
    </div>

    @if ($activeTab === 'rates')
        <div class="bg-white rounded-xl border p-4 space-y-3">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <input type="date" wire:model.live="rateDate" wire:change="loadDailyRates" class="rounded-lg border-gray-300 text-sm" />
                    <button type="button" wire:click="saveDailyRates" class="px-4 py-2 rounded-lg bg-primary-600 text-white text-sm font-bold">Save Rates</button>
                </div>
                <a href="{{ route('pos.rates.print', ['date' => $rateDate]) }}" target="_blank" class="px-3 py-2 rounded-lg bg-gray-100 text-sm font-semibold">
                    {{ __('m15.print_rate_list') }}
                </a>
            </div>
            <table class="w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="p-2 text-left">Item</th>
                        <th class="p-2 text-right">{{ __('m15.rate_per_kg') }}</th>
                        <th class="p-2 text-right">{{ __('m15.rate_per_unit') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach ($items as $item)
                        <tr>
                            <td class="p-2 font-medium">{{ $item->name }}</td>
                            <td class="p-2 text-right"><input type="number" step="0.01" wire:model="rateInputs.{{ $item->id }}.rate_per_kg" class="w-28 text-right rounded border-gray-300 text-sm" /></td>
                            <td class="p-2 text-right"><input type="number" step="0.01" wire:model="rateInputs.{{ $item->id }}.rate_per_unit" class="w-28 text-right rounded border-gray-300 text-sm" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif ($activeTab === 'purchase')
        <div class="bg-white rounded-xl border p-4 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <input type="date" wire:model="purchaseDate" class="rounded-lg border-gray-300 text-sm" />
                <select wire:model="supplierId" class="rounded-lg border-gray-300 text-sm">
                    <option value="">Select Supplier</option>
                    @foreach ($suppliers as $sup) <option value="{{ $sup->id }}">{{ $sup->display_name }}</option> @endforeach
                </select>
                <select wire:model="shopStoreId" class="rounded-lg border-gray-300 text-sm">
                    @foreach ($shopStores as $st) <option value="{{ $st->id }}">{{ $st->name }}</option> @endforeach
                </select>
                <select wire:model="purchaseItemId" class="rounded-lg border-gray-300 text-sm">
                    <option value="">Select Item</option>
                    @foreach ($items as $it) <option value="{{ $it->id }}">{{ $it->name }}</option> @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-5 gap-3 items-end">
                <div><label class="text-xs">{{ __('m15.qty') }}</label><input type="number" step="0.001" wire:model="purchaseQty" class="w-full rounded-lg border-gray-300 text-sm" /></div>
                <div><label class="text-xs">{{ __('m15.weight_kg') }}</label><input type="number" step="0.001" wire:model="purchaseWeight" class="w-full rounded-lg border-gray-300 text-sm" /></div>
                <div><label class="text-xs">{{ __('m15.rate') }}</label><input type="number" step="0.01" wire:model="purchaseRate" class="w-full rounded-lg border-gray-300 text-sm" /></div>
                <div><label class="text-xs">GST %</label><input type="number" step="0.01" wire:model="purchaseGstPercent" class="w-full rounded-lg border-gray-300 text-sm" /></div>
                <button type="button" wire:click="savePurchase" class="px-4 py-2 rounded-lg bg-primary-600 text-white text-sm font-bold">Save Purchase</button>
            </div>
            <table class="w-full text-sm mt-4">
                <thead class="bg-gray-50"><tr><th class="p-2 text-left">Bill</th><th class="p-2 text-left">Date</th><th class="p-2 text-left">Supplier</th><th class="p-2 text-right">Total</th></tr></thead>
                <tbody class="divide-y">
                    @foreach ($purchases as $p)
                        <tr><td class="p-2">{{ $p->bill_no }}</td><td class="p-2">{{ dmy($p->date) }}</td><td class="p-2">{{ $p->supplier?->display_name }}</td><td class="p-2 text-right">Rs {{ money($p->total) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif ($activeTab === 'stock')
        <div class="bg-white rounded-xl border p-4">
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="p-2 text-left">Store</th><th class="p-2 text-left">Item</th><th class="p-2 text-right">{{ __('m15.qty') }}</th><th class="p-2 text-right">{{ __('m15.weight_kg') }}</th><th class="p-2 text-right">Avg Cost</th></tr></thead>
                <tbody class="divide-y">
                    @foreach ($stocks as $st)
                        <tr><td class="p-2">{{ $st->store?->name }}</td><td class="p-2">{{ $st->item?->name }}</td><td class="p-2 text-right">{{ $st->qty }}</td><td class="p-2 text-right">{{ weight($st->weight) }}</td><td class="p-2 text-right">Rs {{ money($st->avg_cost) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif ($activeTab === 'wastage')
        <div class="bg-white rounded-xl border p-4 space-y-4">
            <div class="grid grid-cols-2 md:grid-cols-6 gap-3 items-end">
                <input type="date" wire:model="wastageDate" class="rounded-lg border-gray-300 text-sm" />
                <select wire:model="wastageStoreId" class="rounded-lg border-gray-300 text-sm">@foreach ($shopStores as $st) <option value="{{ $st->id }}">{{ $st->name }}</option> @endforeach</select>
                <select wire:model="wastageItemId" class="rounded-lg border-gray-300 text-sm"><option value="">Item</option>@foreach ($items as $it) <option value="{{ $it->id }}">{{ $it->name }}</option> @endforeach</select>
                <input type="number" step="0.001" wire:model="wastageWeight" placeholder="Wt kg" class="rounded-lg border-gray-300 text-sm" />
                <select wire:model="wastageReasonType" class="rounded-lg border-gray-300 text-sm"><option value="rotten">{{ __('m15.rotten') }}</option><option value="trimmed">{{ __('m15.trimmed') }}</option></select>
                <button type="button" wire:click="saveWastage" class="px-4 py-2 rounded-lg bg-rose-600 text-white text-sm font-bold">Record Wastage</button>
            </div>
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="p-2 text-left">Date</th><th class="p-2 text-left">Item</th><th class="p-2 text-left">Reason</th><th class="p-2 text-right">Weight</th></tr></thead>
                <tbody class="divide-y">
                    @foreach ($wastages as $w)
                        <tr><td class="p-2">{{ dmy($w->date) }}</td><td class="p-2">{{ $w->item?->name }}</td><td class="p-2">{{ $w->reason_type }}</td><td class="p-2 text-right">{{ weight($w->weight) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="bg-white rounded-xl border p-4">
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="p-2 text-left">Bill</th><th class="p-2 text-left">Customer</th><th class="p-2 text-left">Address</th><th class="p-2 text-left">Boy</th><th class="p-2 text-left">Status</th><th class="p-2 text-right">Action</th></tr></thead>
                <tbody class="divide-y">
                    @foreach ($deliveries as $del)
                        <tr>
                            <td class="p-2">{{ $del->bill_no }}</td>
                            <td class="p-2">{{ $del->customer?->display_name ?? $del->walk_in_name }}</td>
                            <td class="p-2">{{ $del->delivery_address }}</td>
                            <td class="p-2">{{ $del->delivery_boy_name }}</td>
                            <td class="p-2 font-bold">{{ $del->delivery_status }}</td>
                            <td class="p-2 text-right space-x-1">
                                <button type="button" wire:click="markDelivery({{ $del->id }}, 'out')" class="px-2 py-1 rounded bg-amber-100 text-xs font-semibold">Out</button>
                                <button type="button" wire:click="markDelivery({{ $del->id }}, 'delivered')" class="px-2 py-1 rounded bg-emerald-100 text-xs font-semibold">Delivered</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament-panels::page>
