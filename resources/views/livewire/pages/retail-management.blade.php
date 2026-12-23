<div class="space-y-5">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m15.retail_management') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Daily Rate Board, Retail Purchase, Shop Stock, Wastage & Home Deliveries</p>
        </div>
        <a href="{{ route('pos.index') }}" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-extrabold shadow-xs transition">
            {{ __('m15.title') }} →
        </a>
    </div>

    <div class="space-y-4">
        {{-- Navigation Tabs --}}
        <div class="flex flex-wrap items-center gap-2">
            @foreach (['rates' => __('m15.daily_rate_board'), 'purchase' => __('m15.retail_purchase_bill'), 'stock' => __('m15.retail_stock'), 'wastage' => __('m15.wastage_shrinkage'), 'deliveries' => __('m15.home_delivery')] as $key => $label)
                <button type="button" wire:click="$set('activeTab', '{{ $key }}')"
                    class="px-4 py-2.5 rounded-xl text-sm font-bold transition cursor-pointer {{ $activeTab === $key ? 'bg-slate-900 dark:bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-emerald-500' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        @if ($activeTab === 'rates')
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-4 shadow-xs">
                @error('rates')
                    <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
                @enderror
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="date" wire:model.live="rateDate" class="text-sm" />
                        <input type="search" wire:model.live.debounce.150ms="rateSearch" placeholder="Search item / code..." class="w-56 text-sm" />
                        <button type="button" wire:click="copyPreviousDayRates" class="px-3.5 py-2 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-900 text-sm font-bold transition cursor-pointer">
                            Copy Previous Rates
                        </button>
                        <button type="button" wire:click="saveDailyRates" wire:loading.attr="disabled" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition cursor-pointer disabled:opacity-60">
                            Save Rates
                        </button>
                    </div>
                    <a href="{{ route('pos.rates.print', ['date' => $rateDate]) }}" target="_blank" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-sm font-bold transition">
                        🖨 {{ __('m15.print_rate_list') }}
                    </a>
                </div>
                <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="p-3 text-left">Code</th>
                                <th class="p-3 text-left">Item</th>
                                <th class="p-3 text-right">{{ __('m15.rate_per_kg') }}</th>
                                <th class="p-3 text-right">{{ __('m15.rate_per_unit') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($items as $item)
                                <tr>
                                    <td class="p-3 font-mono text-xs text-slate-500">{{ $item->code }}</td>
                                    <td class="p-3 font-semibold">{{ $item->name }} @if($item->name_hindi) <span class="text-xs text-slate-500">({{ $item->name_hindi }})</span> @endif</td>
                                    <td class="p-3 text-right"><input type="number" min="0" step="0.01" wire:model="rateInputs.{{ $item->id }}.rate_per_kg" class="w-32 text-right tabular-nums" /></td>
                                    <td class="p-3 text-right"><input type="number" min="0" step="0.01" wire:model="rateInputs.{{ $item->id }}.rate_per_unit" class="w-32 text-right tabular-nums" /></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="p-6 text-center text-slate-400">No items found</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div>{{ $items->links() }}</div>
            </div>
        @elseif ($activeTab === 'purchase')
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-4 shadow-xs">
                @error('purchase')
                    <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
                @enderror
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Date *</label>
                        <input type="date" wire:model="purchaseDate" class="w-full" />
                        @error('purchaseDate') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Supplier *</label>
                        <select wire:model="supplierId" class="w-full">
                            <option value="">-- Select Supplier --</option>
                            @foreach ($suppliers as $sup) <option value="{{ $sup->id }}">{{ $sup->display_name }}</option> @endforeach
                        </select>
                        @error('supplierId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Shop Store *</label>
                        <select wire:model="shopStoreId" class="w-full">
                            @foreach ($shopStores as $st) <option value="{{ $st->id }}">{{ $st->name }}</option> @endforeach
                        </select>
                        @error('shopStoreId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Item *</label>
                        <select wire:model="purchaseItemId" class="w-full">
                            <option value="">-- Select Item --</option>
                            @foreach ($allItems as $it) <option value="{{ $it->id }}">{{ $it->name }}</option> @endforeach
                        </select>
                        @error('purchaseItemId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-5 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m15.qty') }}</label>
                        <input type="number" min="0" step="0.001" wire:model="purchaseQty" class="w-full tabular-nums" />
                        @error('purchaseQty') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m15.weight_kg') }}</label>
                        <input type="number" min="0" step="0.001" wire:model="purchaseWeight" class="w-full tabular-nums" />
                        @error('purchaseWeight') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m15.rate') }} *</label>
                        <input type="number" min="0" step="0.01" wire:model="purchaseRate" class="w-full tabular-nums" />
                        @error('purchaseRate') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">GST %</label>
                        <input type="number" min="0" max="100" step="0.01" wire:model="purchaseGstPercent" class="w-full tabular-nums" />
                        @error('purchaseGstPercent') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <button type="button" wire:click="savePurchase" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition cursor-pointer disabled:opacity-60">Save Purchase</button>
                </div>
                <div class="flex flex-wrap gap-2 items-center pt-2 border-t border-slate-100 dark:border-slate-800">
                    <input type="search" wire:model.live.debounce.200ms="purchaseSearch" placeholder="Search bill or supplier..." class="w-56 text-sm" />
                    <input type="date" wire:model.live="purchaseFromDate" class="text-sm" />
                    <input type="date" wire:model.live="purchaseToDate" class="text-sm" />
                </div>
                <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500"><tr><th class="p-3 text-left">Bill</th><th class="p-3 text-left">Date</th><th class="p-3 text-left">Supplier</th><th class="p-3 text-left">Store</th><th class="p-3 text-right">Total</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($purchases as $p)
                                <tr><td class="p-3 font-mono text-xs font-bold">{{ $p->bill_no }}</td><td class="p-3">{{ dmy($p->date) }}</td><td class="p-3">{{ $p->supplier?->display_name }}</td><td class="p-3 text-slate-500 dark:text-slate-400">{{ $p->store?->name }}</td><td class="p-3 text-right font-bold tabular-nums">Rs {{ money($p->total) }}</td></tr>
                            @empty
                                <tr><td colspan="5" class="p-6 text-center text-slate-400">No retail purchases yet</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div>{{ $purchases->links() }}</div>
            </div>
        @elseif ($activeTab === 'stock')
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-4 shadow-xs">
                <div class="flex flex-wrap gap-2">
                    <input type="search" wire:model.live.debounce.200ms="stockSearch" placeholder="Search item name or code..." class="w-64 text-sm" />
                </div>
                <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500"><tr><th class="p-3 text-left">Store</th><th class="p-3 text-left">Item</th><th class="p-3 text-right">{{ __('m15.qty') }}</th><th class="p-3 text-right">{{ __('m15.weight_kg') }}</th><th class="p-3 text-right">Avg Cost</th><th class="p-3 text-right">Stock Value</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($stocks as $st)
                                @php $stockBasis = (float) $st->weight > 0 ? (float) $st->weight : (float) $st->qty; @endphp
                                <tr><td class="p-3">{{ $st->store?->name }}</td><td class="p-3 font-semibold">{{ $st->item?->name }}</td><td class="p-3 text-right tabular-nums">{{ $st->qty }}</td><td class="p-3 text-right tabular-nums">{{ weight($st->weight) }}</td><td class="p-3 text-right tabular-nums font-bold">Rs {{ money($st->avg_cost) }}</td><td class="p-3 text-right tabular-nums font-bold text-emerald-700 dark:text-emerald-400">Rs {{ money($stockBasis * (float) $st->avg_cost) }}</td></tr>
                            @empty
                                <tr><td colspan="6" class="p-6 text-center text-slate-400">No shop stock yet</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div>{{ $stocks->links() }}</div>
            </div>
        @elseif ($activeTab === 'wastage')
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-4 shadow-xs">
                @error('wastage')
                    <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
                @enderror
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-7 gap-3 items-end">
                    <div><label class="block text-xs font-bold mb-1">Date *</label><input type="date" wire:model="wastageDate" class="w-full" /></div>
                    <div><label class="block text-xs font-bold mb-1">Shop Store *</label><select wire:model="wastageStoreId" class="w-full">@foreach ($shopStores as $st) <option value="{{ $st->id }}">{{ $st->name }}</option> @endforeach</select></div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Item *</label>
                        <select wire:model="wastageItemId" class="w-full"><option value="">-- Item --</option>@foreach ($allItems as $it) <option value="{{ $it->id }}">{{ $it->name }}</option> @endforeach</select>
                        @error('wastageItemId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Weight (kg) *</label>
                        <input type="number" min="0" step="0.001" wire:model="wastageWeight" class="w-full tabular-nums" />
                        @error('wastageWeight') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div><label class="block text-xs font-bold mb-1">Reason</label><select wire:model="wastageReasonType" class="w-full"><option value="rotten">{{ __('m15.rotten') }}</option><option value="trimmed">{{ __('m15.trimmed') }}</option></select></div>
                    <div><label class="block text-xs font-bold mb-1">Remarks</label><input type="text" wire:model="wastageRemarks" placeholder="Optional note..." class="w-full" /></div>
                    <button type="button" wire:click="saveWastage" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold transition cursor-pointer disabled:opacity-60">Record Wastage</button>
                </div>
                <div class="flex flex-wrap gap-2 items-center pt-2 border-t border-slate-100 dark:border-slate-800">
                    <input type="search" wire:model.live.debounce.200ms="wastageSearch" placeholder="Search item..." class="w-56 text-sm" />
                    <select wire:model.live="wastageFilterReason" class="text-sm">
                        <option value="">All Reasons</option>
                        <option value="rotten">{{ __('m15.rotten') }}</option>
                        <option value="trimmed">{{ __('m15.trimmed') }}</option>
                    </select>
                </div>
                <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500"><tr><th class="p-3 text-left">Date</th><th class="p-3 text-left">Store</th><th class="p-3 text-left">Item</th><th class="p-3 text-left">Reason</th><th class="p-3 text-left">Remarks</th><th class="p-3 text-right">Weight</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($wastages as $w)
                                <tr><td class="p-3">{{ dmy($w->date) }}</td><td class="p-3 text-slate-500 dark:text-slate-400">{{ $w->store?->name }}</td><td class="p-3 font-semibold">{{ $w->item?->name }}</td><td class="p-3 capitalize">{{ $w->reason_type }}</td><td class="p-3 text-slate-500 dark:text-slate-400">{{ $w->remarks ?? '—' }}</td><td class="p-3 text-right tabular-nums">{{ weight($w->weight) }}</td></tr>
                            @empty
                                <tr><td colspan="6" class="p-6 text-center text-slate-400">No wastage recorded</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div>{{ $wastages->links() }}</div>
            </div>
        @else
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-4 shadow-xs">
                <div class="flex flex-wrap gap-2 items-center">
                    <input type="search" wire:model.live.debounce.200ms="deliverySearch" placeholder="Search bill, customer, delivery boy..." class="w-64 text-sm" />
                    <select wire:model.live="deliveryStatusFilter" class="text-sm">
                        <option value="">All Statuses</option>
                        <option value="new">{{ __('m15.delivery_new') }}</option>
                        <option value="out">{{ __('m15.delivery_out') }}</option>
                        <option value="delivered">{{ __('m15.delivery_delivered') }}</option>
                    </select>
                </div>
                <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500"><tr><th class="p-3 text-left">Bill</th><th class="p-3 text-left">Date</th><th class="p-3 text-left">Customer</th><th class="p-3 text-left">Address</th><th class="p-3 text-left">Boy</th><th class="p-3 text-right">Amount</th><th class="p-3 text-left">Status</th><th class="p-3 text-right">Action</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($deliveries as $del)
                                <tr>
                                    <td class="p-3 font-mono text-xs font-bold">{{ $del->bill_no }}</td>
                                    <td class="p-3">{{ dmy($del->date) }}</td>
                                    <td class="p-3 font-semibold">{{ $del->customer?->display_name ?? $del->walk_in_name }}</td>
                                    <td class="p-3">{{ $del->delivery_address }}</td>
                                    <td class="p-3">{{ $del->delivery_boy_name }}</td>
                                    <td class="p-3 text-right tabular-nums font-bold">Rs {{ money($del->total) }}</td>
                                    <td class="p-3">
                                        @php
                                            $badgeClass = match($del->delivery_status) {
                                                'delivered' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
                                                'out' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
                                                default => 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300',
                                            };
                                        @endphp
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase {{ $badgeClass }}">{{ $del->delivery_status }}</span>
                                    </td>
                                    <td class="p-3 text-right space-x-1">
                                        @if ($del->delivery_status !== 'delivered')
                                            @if ($del->delivery_status !== 'out')
                                                <button type="button" wire:click="markDelivery({{ $del->id }}, 'out')" class="px-2.5 py-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 text-xs font-bold transition cursor-pointer">Out</button>
                                            @endif
                                            <button type="button" wire:click="markDelivery({{ $del->id }}, 'delivered')" class="px-2.5 py-1 rounded-lg bg-emerald-100 hover:bg-emerald-200 text-emerald-900 text-xs font-bold transition cursor-pointer">Delivered</button>
                                        @else
                                            <span class="text-xs text-slate-400">Completed</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="p-6 text-center text-slate-400">No home delivery orders</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div>{{ $deliveries->links() }}</div>
            </div>
        @endif
    </div>
</div>
