<x-filament-panels::page>
    <div class="space-y-6 text-[15px]">
        {{-- Damage / Shortage / Weight Loss / Sample --}}
        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
            <h3 class="font-bold">{{ __('m05.stock_adjustment') }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <div><label class="block text-xs font-bold mb-1">{{ __('m04.date') }}</label><input type="date" wire:model="date" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold mb-1">{{ __('m04.lot') }}</label>
                    <select wire:model="lotId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        <option value="">-- {{ __('m04.lot') }} --</option>
                        @foreach($lots as $l)
                            <option value="{{ $l->id }}">{{ $l->lot_no }} - {{ $l->item?->localizedName() }} ({{ number_format((float)$l->balance_qty,0) }} / {{ weight($l->balance_weight) }}kg)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">{{ __('app.type') }}</label>
                    <select wire:model="adjustmentType" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        @foreach($adjustmentTypes as $at)
                            <option value="{{ $at->value }}">{{ $at->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m05.qty') }}</label><input type="number" step="0.001" wire:model="qty" class="w-full rounded-lg border-gray-300 dark:bg-gray-800 text-right"></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m05.weight') }}</label><input type="number" step="0.001" wire:model="weight" class="w-full rounded-lg border-gray-300 dark:bg-gray-800 text-right"></div>
                <div class="sm:col-span-5"><label class="block text-xs font-bold mb-1">{{ __('m05.reason') }}</label><input type="text" wire:model="reason" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                <div class="flex items-end"><button type="button" wire:click="submitAdjustment" class="w-full px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">{{ __('app.save') }}</button></div>
            </div>
        </div>

        {{-- Physical Stock Verification --}}
        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
            <h3 class="font-bold">{{ __('m05.post_verification') }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold mb-1">{{ __('m04.lot') }}</label>
                    <select wire:model.live="verifyLotId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        <option value="">-- {{ __('m04.lot') }} --</option>
                        @foreach($lots as $l)
                            <option value="{{ $l->id }}">{{ $l->lot_no }} - {{ $l->item?->localizedName() }} (Book: {{ number_format((float)$l->balance_qty,0) }} / {{ weight($l->balance_weight) }}kg)</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m05.counted_qty') }}</label><input type="number" step="0.001" wire:model.live="countedQty" class="w-full rounded-lg border-gray-300 dark:bg-gray-800 text-right"></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m05.counted_weight') }}</label><input type="number" step="0.001" wire:model.live="countedWeight" class="w-full rounded-lg border-gray-300 dark:bg-gray-800 text-right"></div>
            </div>
            @if($verifyLot)
                <div class="flex items-center justify-between text-sm bg-gray-50 dark:bg-gray-800 p-3 rounded-lg">
                    <div>
                        <span class="font-bold">{{ __('m05.variance') }}:</span>
                        {{ number_format((float) $verifyLot->balance_qty - (float) $countedQty, 3) }} qty /
                        {{ weight((float) $verifyLot->balance_weight - (float) $countedWeight) }} kg
                    </div>
                    <button type="button" wire:click="submitVerification" class="px-4 py-2 rounded-lg bg-amber-600 text-white font-bold">{{ __('m05.post_verification') }}</button>
                </div>
            @endif
        </div>

        {{-- Adjustments Table --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase">
                        <th class="p-3">#</th>
                        <th class="p-3">{{ __('m04.date') }}</th>
                        <th class="p-3">{{ __('m04.lot_no') }}</th>
                        <th class="p-3">{{ __('app.type') }}</th>
                        <th class="p-3 text-right">{{ __('m05.qty') }} / {{ __('m05.weight') }}</th>
                        <th class="p-3">{{ __('m05.reason') }}</th>
                        <th class="p-3">{{ __('app.status') }}</th>
                        <th class="p-3 text-right">{{ __('app.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @foreach($adjustments as $adj)
                        <tr>
                            <td class="p-3 font-bold">{{ $adj->adjustment_no }}</td>
                            <td class="p-3">{{ dmy($adj->date) }}</td>
                            <td class="p-3">{{ $adj->lot?->lot_no }}</td>
                            <td class="p-3">{{ $adj->adjustment_type?->label() }}</td>
                            <td class="p-3 text-right">{{ number_format((float)$adj->qty, 0) }} / {{ weight($adj->weight) }} kg</td>
                            <td class="p-3">{{ $adj->reason }}</td>
                            <td class="p-3">{{ $adj->approval_status?->label() }}</td>
                            <td class="p-3 text-right">
                                @if($adj->approval_status === $pendingStatus)
                                    @can('approve', $adj)
                                        <button type="button" wire:click="approve({{ $adj->id }})" class="text-emerald-600 font-bold hover:underline">{{ __('m05.approve') }}</button>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
