<x-filament-panels::page>
    <div class="space-y-4 text-[15px]">
        {{-- Alerts Hook Banner --}}
        @if($alerts['ageing_lots']->isNotEmpty() || $alerts['low_stock_lots']->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @if($alerts['ageing_lots']->isNotEmpty())
                    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900">
                        <div class="font-bold">{{ __('m05.ageing_alerts', ['days' => $alerts['ageing_threshold_days']]) }}: {{ $alerts['ageing_lots']->count() }}</div>
                        <div class="text-xs mt-1">{{ $alerts['ageing_lots']->take(4)->pluck('lot_no')->implode(', ') }}</div>
                    </div>
                @endif
                @if($alerts['low_stock_lots']->isNotEmpty())
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-300 text-rose-900">
                        <div class="font-bold">{{ __('m05.low_stock_alerts', ['qty' => $alerts['low_stock_qty']]) }}: {{ $alerts['low_stock_lots']->count() }}</div>
                        <div class="text-xs mt-1">{{ $alerts['low_stock_lots']->take(4)->pluck('lot_no')->implode(', ') }}</div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Filters --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('app.search') }}..." class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800">
            <select wire:model.live="storeFilter" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                <option value="">{{ __('m04.store') }} (All)</option>
                @foreach($stores as $st)
                    <option value="{{ $st->id }}">{{ $st->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="statusFilter" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                <option value="">{{ __('app.status') }} (All)</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>

        {{-- Lots Table --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase">
                        <th class="p-3">{{ __('m04.lot_no') }}</th>
                        <th class="p-3">{{ __('m04.item') }}</th>
                        <th class="p-3">{{ __('m04.supplier') }}</th>
                        <th class="p-3">{{ __('m04.store') }}</th>
                        <th class="p-3 text-right">{{ __('m05.balance_qty') }}</th>
                        <th class="p-3 text-right">{{ __('m05.balance_weight') }}</th>
                        <th class="p-3">{{ __('m05.age_days') }}</th>
                        <th class="p-3">{{ __('m05.ripening_stage') }}</th>
                        <th class="p-3">{{ __('app.status') }}</th>
                        <th class="p-3 text-right">{{ __('app.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @foreach($lots as $lot)
                        @php
                            $age = $lot->ageInDays();
                            $color = $lot->ageingColor();
                            $badgeCls = match($color) {
                                'emerald' => 'bg-emerald-100 text-emerald-800',
                                'amber' => 'bg-amber-100 text-amber-800',
                                'orange' => 'bg-orange-100 text-orange-800',
                                default => 'bg-rose-100 text-rose-800',
                            };
                        @endphp
                        <tr>
                            <td class="p-3 font-bold">{{ $lot->lot_no }}<div class="text-xs text-gray-500">{{ dmy($lot->lot_date) }}</div></td>
                            <td class="p-3">{{ $lot->item?->localizedName() }} @if($lot->grade_label) <span class="text-xs font-bold">({{ $lot->grade_label }})</span> @endif</td>
                            <td class="p-3">{{ $lot->supplier?->localizedName() }}</td>
                            <td class="p-3">{{ $lot->store?->name ?? '-' }}</td>
                            <td class="p-3 text-right font-bold">{{ number_format((float) $lot->balance_qty, 0) }}</td>
                            <td class="p-3 text-right font-bold">{{ weight($lot->balance_weight) }}</td>
                            <td class="p-3"><span class="px-2 py-0.5 rounded text-xs font-bold {{ $badgeCls }}">{{ $age }} {{ __('m05.days') }}</span></td>
                            <td class="p-3 text-xs">{{ $lot->ripening_stage?->label() ?? '-' }} @if($lot->box_size) • {{ $lot->box_size }} @endif</td>
                            <td class="p-3"><span class="px-2 py-0.5 rounded text-xs font-bold bg-gray-100 dark:bg-gray-800">{{ $lot->status?->label() }}</span></td>
                            <td class="p-3 text-right space-x-2 whitespace-nowrap">
                                <button type="button" wire:click="openEditFruit({{ $lot->id }})" class="text-primary-600 font-semibold hover:underline">{{ __('app.edit') }}</button>
                                @if($lot->status === \App\Enums\LotStatus::OPEN)
                                    @can('close', $lot)
                                        <button type="button" wire:click="closeLot({{ $lot->id }})" class="text-rose-600 font-semibold hover:underline">{{ __('m05.close_lot') }}</button>
                                    @endcan
                                @elseif($lot->status === \App\Enums\LotStatus::CLOSED)
                                    @can('reopen', $lot)
                                        <button type="button" wire:click="reopenLot({{ $lot->id }})" class="text-emerald-600 font-semibold hover:underline">{{ __('m05.reopen_lot') }}</button>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($editingLotId)
            <div class="p-4 rounded-xl bg-white dark:bg-gray-900 border-2 border-primary-500 space-y-3">
                <h3 class="font-bold">{{ __('m05.save_fruit_details') }}</h3>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m05.grade_label') }}</label>
                        <input type="text" wire:model="editGradeLabel" placeholder="A / B / C" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m05.box_size') }}</label>
                        <input type="text" wire:model="editBoxSize" placeholder="20kg" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m05.ripening_stage') }}</label>
                        <select wire:model="editRipeningStage" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                            <option value="">--</option>
                            @foreach($ripeningStages as $rs)
                                <option value="{{ $rs->value }}">{{ $rs->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m05.best_before_date') }}</label>
                        <input type="date" wire:model="editBestBefore" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                    </div>
                </div>
                <div class="flex gap-2 justify-end">
                    <button type="button" wire:click="$set('editingLotId', null)" class="px-4 py-2 rounded-lg border">{{ __('app.cancel') }}</button>
                    <button type="button" wire:click="saveFruitDetails" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">{{ __('m05.save_fruit_details') }}</button>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
