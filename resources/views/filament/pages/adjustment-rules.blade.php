<x-filament-panels::page>
    <div class="space-y-4 text-[15px]">
        @if(! $unlocked)
            <div class="max-w-md mx-auto bg-white dark:bg-gray-900 p-6 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
                <h3 class="font-bold text-lg">{{ __('m07_m08.password_reentry_title') }}</h3>
                <p class="text-sm text-gray-500">{{ __('m07_m08.password_reentry_hint') }}</p>
                <input type="password" wire:model="passwordInput" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                <button type="button" wire:click="verifyPassword" class="w-full px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">{{ __('m07_m08.unlock') }}</button>
            </div>
        @else
            <div class="flex gap-2">
                <button type="button" wire:click="$set('activeTab', 'rules')" class="px-4 py-2 rounded-xl font-bold text-sm {{ $activeTab === 'rules' ? 'bg-primary-600 text-white' : 'bg-white dark:bg-gray-900 border' }}">{{ __('m07_m08.adjustment_rules') }}</button>
                <button type="button" wire:click="$set('activeTab', 'margin')" class="px-4 py-2 rounded-xl font-bold text-sm {{ $activeTab === 'margin' ? 'bg-primary-600 text-white' : 'bg-white dark:bg-gray-900 border' }}">{{ __('m07_m08.adjustment_margin_report') }}</button>
            </div>

            @if($activeTab === 'rules')
                <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                        <select wire:model="supplierId" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="">All Suppliers</option>@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->localizedName() }}</option>@endforeach</select>
                        <select wire:model="itemId" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="">All Items</option>@foreach($items as $it)<option value="{{ $it->id }}">{{ $it->localizedName() }}</option>@endforeach</select>
                        <select wire:model="type" class="rounded-lg border-gray-300 dark:bg-gray-800">@foreach($types as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach</select>
                        <select wire:model="mode" class="rounded-lg border-gray-300 dark:bg-gray-800">@foreach($modes as $m)<option value="{{ $m->value }}">{{ $m->label() }}</option>@endforeach</select>
                        <input type="number" step="0.001" wire:model="value" placeholder="Value (+/-)" class="rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                        <input type="date" wire:model="fromDate" class="rounded-lg border-gray-300 dark:bg-gray-800">
                        <input type="date" wire:model="toDate" class="rounded-lg border-gray-300 dark:bg-gray-800">
                        <button type="button" wire:click="createRule" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">{{ __('app.save') }}</button>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-3">Supplier</th><th class="p-3">Item</th><th class="p-3">Type</th><th class="p-3">Mode</th><th class="p-3 text-right">Value</th><th class="p-3">Status</th></tr></thead>
                        <tbody>
                            @foreach($rules as $r)
                                <tr class="border-t">
                                    <td class="p-3">{{ $r->supplier?->localizedName() ?? 'All' }}</td>
                                    <td class="p-3">{{ $r->item?->localizedName() ?? 'All' }}</td>
                                    <td class="p-3">{{ $r->type?->label() }}</td>
                                    <td class="p-3">{{ $r->mode?->label() }}</td>
                                    <td class="p-3 text-right font-bold">{{ $r->value }}</td>
                                    <td class="p-3"><button type="button" wire:click="toggleRule({{ $r->id }})" class="px-2 py-1 rounded text-xs font-bold {{ $r->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">{{ $r->is_active ? 'Active' : 'Inactive' }}</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="bg-emerald-900 text-white p-4 rounded-xl flex flex-wrap gap-6 text-sm font-bold">
                    <span>Actual Sale: Rs. {{ money($marginData['actual_total']) }}</span>
                    <span>Supplier Reported: Rs. {{ money($marginData['supplier_total']) }}</span>
                    <span>Adjustment Margin: Rs. {{ money($marginData['margin_total']) }}</span>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Bill</th><th class="p-2">Supplier</th><th class="p-2">Item</th><th class="p-2 text-right">Actual (Wt x Rate = Amt)</th><th class="p-2 text-right">Supplier (Wt x Rate = Amt)</th><th class="p-2 text-right">Margin</th><th class="p-2"></th></tr></thead>
                        <tbody>
                            @foreach($marginData['rows'] as $row)
                                <tr class="border-t">
                                    <td class="p-2">{{ $row->saleLine?->sale?->bill_no }}</td>
                                    <td class="p-2">{{ $row->saleLine?->supplier?->localizedName() }}</td>
                                    <td class="p-2">{{ $row->saleLine?->item?->localizedName() }}</td>
                                    <td class="p-2 text-right">{{ weight($row->actual_weight) }} x {{ money($row->actual_rate) }} = {{ money($row->actual_amount) }}</td>
                                    <td class="p-2 text-right">{{ weight($row->supplier_weight) }} x {{ money($row->supplier_rate) }} = {{ money($row->supplier_amount) }}</td>
                                    <td class="p-2 text-right font-bold text-emerald-700">{{ money((float)$row->actual_amount - (float)$row->supplier_amount) }}</td>
                                    <td class="p-2 text-right"><button type="button" wire:click="openOverride({{ $row->id }})" class="text-primary-600 text-xs font-bold hover:underline">Override</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($overrideViewId)
                    <div class="p-4 rounded-xl bg-white dark:bg-gray-900 border-2 border-primary-500 flex gap-3 items-end">
                        <div><label class="block text-xs font-bold">Supplier Weight</label><input type="number" step="0.001" wire:model="overrideWeight" class="rounded-lg border-gray-300 dark:bg-gray-800"></div>
                        <div><label class="block text-xs font-bold">Supplier Rate</label><input type="number" step="0.01" wire:model="overrideRate" class="rounded-lg border-gray-300 dark:bg-gray-800"></div>
                        <button type="button" wire:click="saveOverride" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">{{ __('app.save') }}</button>
                        <button type="button" wire:click="$set('overrideViewId', null)" class="px-4 py-2 rounded-lg border">{{ __('app.cancel') }}</button>
                    </div>
                @endif
            @endif
        @endif
    </div>
</x-filament-panels::page>
