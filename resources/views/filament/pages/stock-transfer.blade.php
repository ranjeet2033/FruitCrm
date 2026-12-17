<x-filament-panels::page>
    <div class="space-y-4 text-[15px]">
        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1">{{ __('m04.date') }}</label>
                    <input type="date" wire:model="date" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">{{ __('m05.stock_transfer') }}</label>
                    <select wire:model.live="transferType" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        @foreach($transferTypes as $tt)
                            <option value="{{ $tt->value }}">{{ $tt->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold mb-1">{{ __('m04.lot') }}</label>
                    <select wire:model.live="lotId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        <option value="">-- {{ __('m04.lot') }} --</option>
                        @foreach($lots as $l)
                            <option value="{{ $l->id }}">{{ $l->lot_no }} - {{ $l->item?->localizedName() }} (Bal: {{ number_format((float)$l->balance_qty,0) }} / {{ weight($l->balance_weight) }}kg)</option>
                        @endforeach
                    </select>
                </div>
                @if($transferType === 'store_to_store')
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m05.to_store') }}</label>
                        <select wire:model="toStoreId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                            <option value="">--</option>
                            @foreach($stores as $st)
                                <option value="{{ $st->id }}">{{ $st->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m05.destination_mandi') }}</label>
                        <input type="text" wire:model="destinationMandi" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m05.vehicle_no') }}</label>
                        <input type="text" wire:model="vehicleNo" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                    </div>
                @endif
                <div>
                    <label class="block text-xs font-bold mb-1">{{ __('m05.qty') }}</label>
                    <input type="number" step="0.001" wire:model="qty" class="w-full rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">{{ __('m05.weight') }}</label>
                    <input type="number" step="0.001" wire:model="weight" class="w-full rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="button" wire:click="submitTransfer" class="px-5 py-2.5 rounded-xl bg-primary-600 text-white font-bold">
                    {{ __('app.save') }}
                </button>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase">
                        <th class="p-3">#</th>
                        <th class="p-3">{{ __('m04.date') }}</th>
                        <th class="p-3">{{ __('m04.lot_no') }}</th>
                        <th class="p-3">{{ __('m05.to_store') }} / {{ __('m05.destination_mandi') }}</th>
                        <th class="p-3 text-right">{{ __('m05.qty') }} / {{ __('m05.weight') }}</th>
                        <th class="p-3">{{ __('app.status') }}</th>
                        <th class="p-3 text-right">{{ __('app.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @foreach($transfers as $tr)
                        <tr>
                            <td class="p-3 font-bold">{{ $tr->transfer_no }}</td>
                            <td class="p-3">{{ dmy($tr->date) }}</td>
                            <td class="p-3">{{ $tr->lot?->lot_no }} ({{ $tr->item?->localizedName() }})</td>
                            <td class="p-3">{{ $tr->toStore?->name ?? $tr->destination_mandi }}</td>
                            <td class="p-3 text-right">{{ number_format((float)$tr->qty, 0) }} / {{ weight($tr->weight) }} kg</td>
                            <td class="p-3">{{ $tr->status?->label() }} @if($tr->proceeds_net_amount > 0) (Rs. {{ money($tr->proceeds_net_amount) }}) @endif</td>
                            <td class="p-3 text-right">
                                @if($tr->transfer_type === \App\Enums\StockTransferType::OTHER_MANDI && $tr->status === \App\Enums\StockTransferStatus::TRANSFERRED)
                                    <button type="button" wire:click="openProceeds({{ $tr->id }})" class="text-primary-600 font-bold hover:underline">
                                        {{ __('m05.receive_proceeds') }}
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($proceedsTransferId)
            <div class="p-4 rounded-xl bg-white dark:bg-gray-900 border-2 border-primary-500 space-y-3">
                <h3 class="font-bold">{{ __('m05.receive_proceeds') }}</h3>
                <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                    <div><label class="block text-xs font-bold mb-1">{{ __('m04.date') }}</label><input type="date" wire:model="proceedsDate" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                    <div><label class="block text-xs font-bold mb-1">{{ __('m05.qty_sold') }}</label><input type="number" step="0.001" wire:model="proceedsQtySold" class="w-full rounded-lg border-gray-300 dark:bg-gray-800 text-right"></div>
                    <div><label class="block text-xs font-bold mb-1">{{ __('m05.weight_sold') }}</label><input type="number" step="0.001" wire:model="proceedsWeightSold" class="w-full rounded-lg border-gray-300 dark:bg-gray-800 text-right"></div>
                    <div><label class="block text-xs font-bold mb-1">{{ __('m05.gross_amount') }}</label><input type="number" step="0.01" wire:model="proceedsGross" class="w-full rounded-lg border-gray-300 dark:bg-gray-800 text-right"></div>
                    <div><label class="block text-xs font-bold mb-1">{{ __('m05.expenses') }}</label><input type="number" step="0.01" wire:model="proceedsExpenses" class="w-full rounded-lg border-gray-300 dark:bg-gray-800 text-right"></div>
                </div>
                <div class="flex gap-2 justify-end">
                    <button type="button" wire:click="$set('proceedsTransferId', null)" class="px-4 py-2 rounded-lg border">{{ __('app.cancel') }}</button>
                    <button type="button" wire:click="submitProceeds" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">{{ __('app.save') }}</button>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
