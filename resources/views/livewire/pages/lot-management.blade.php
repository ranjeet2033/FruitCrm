<div class="space-y-5 text-[15px]">
    {{-- Page Header & Stock Module Nav --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m05.lot_management') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Lot Balances, Ageing Alerts, Fruit Ripening / Grade Details & Lot Open/Close</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('stock.transfers') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition">{{ __('m05.stock_transfers') }}</a>
            <a href="{{ route('stock.adjustments') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition">{{ __('m05.stock_adjustments') }}</a>
            <a href="{{ route('stock.reports') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition">{{ __('m05.stock_reports') }}</a>
        </div>
    </div>

    {{-- Alerts Hook Banner --}}
    @if($alerts['ageing_lots']->isNotEmpty() || $alerts['low_stock_lots']->isNotEmpty())
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @if($alerts['ageing_lots']->isNotEmpty())
                <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-900/20 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200">
                    <div class="font-extrabold text-sm">{{ __('m05.ageing_alerts', ['days' => $alerts['ageing_threshold_days']]) }}: {{ $alerts['ageing_lots']->count() }}</div>
                    <div class="text-xs mt-1 opacity-90">{{ $alerts['ageing_lots']->take(5)->pluck('lot_no')->implode(', ') }}</div>
                </div>
            @endif
            @if($alerts['low_stock_lots']->isNotEmpty())
                <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-900/20 border border-rose-300 dark:border-rose-800 text-rose-900 dark:text-rose-200">
                    <div class="font-extrabold text-sm">{{ __('m05.low_stock_alerts', ['qty' => $alerts['low_stock_qty']]) }}: {{ $alerts['low_stock_lots']->count() }}</div>
                    <div class="text-xs mt-1 opacity-90">{{ $alerts['low_stock_lots']->take(5)->pluck('lot_no')->implode(', ') }}</div>
                </div>
            @endif
        </div>
    @endif

    {{-- Summary KPIs --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold uppercase text-slate-500">Matching Lots</div>
            <div class="text-xl font-extrabold tabular-nums text-slate-900 dark:text-slate-100 mt-1">{{ $summary['count'] }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold uppercase text-slate-500">{{ __('m05.balance_qty') }}</div>
            <div class="text-xl font-extrabold tabular-nums text-slate-900 dark:text-slate-100 mt-1">{{ number_format((float) $summary['balance_qty'], 0) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-emerald-900 text-white shadow-xs">
            <div class="text-xs font-bold uppercase text-emerald-200">{{ __('m05.balance_weight') }}</div>
            <div class="text-xl font-extrabold tabular-nums mt-1">{{ weight($summary['balance_weight']) }} kg</div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search lot no, item, or supplier..." class="w-full">
        <select wire:model.live="storeFilter" class="w-full">
            <option value="">{{ __('m04.store') }} (All)</option>
            @foreach($stores as $st)
                <option value="{{ $st->id }}">{{ $st->name }}</option>
            @endforeach
        </select>
        <select wire:model.live="statusFilter" class="w-full">
            <option value="">{{ __('app.status') }} (All)</option>
            @foreach($statuses as $status)
                <option value="{{ $status->value }}">{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>

    {{-- Lots Table --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs space-y-4">
        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                    <tr>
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
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($lots as $lot)
                        @php
                            $age = $lot->ageInDays();
                            $color = $lot->ageingColor();
                            $badgeCls = match($color) {
                                'emerald' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
                                'amber' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
                                'orange' => 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-300',
                                default => 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300',
                            };
                        @endphp
                        <tr>
                            <td class="p-3 font-bold">
                                <span class="font-mono text-xs">{{ $lot->lot_no }}</span>
                                <div class="text-xs font-normal text-slate-500">{{ dmy($lot->lot_date) }}</div>
                            </td>
                            <td class="p-3 font-semibold">{{ $lot->item?->localizedName() }} @if($lot->grade_label) <span class="text-xs font-bold text-emerald-700 dark:text-emerald-400">({{ $lot->grade_label }})</span> @endif</td>
                            <td class="p-3">{{ $lot->supplier?->localizedName() }}</td>
                            <td class="p-3 text-slate-600 dark:text-slate-300">{{ $lot->store?->name ?? '-' }}</td>
                            <td class="p-3 text-right tabular-nums font-bold">{{ number_format((float) $lot->balance_qty, 0) }}</td>
                            <td class="p-3 text-right tabular-nums font-bold">{{ weight($lot->balance_weight) }}</td>
                            <td class="p-3"><span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $badgeCls }}">{{ $age }} {{ __('m05.days') }}</span></td>
                            <td class="p-3 text-xs">{{ $lot->ripening_stage?->label() ?? '-' }} @if($lot->box_size) • {{ $lot->box_size }} @endif</td>
                            <td class="p-3"><span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 dark:bg-slate-800">{{ $lot->status?->label() }}</span></td>
                            <td class="p-3 text-right space-x-1 whitespace-nowrap text-xs">
                                <button type="button" wire:click="openEditFruit({{ $lot->id }})" class="px-2.5 py-1 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-900 font-bold cursor-pointer">{{ __('app.edit') }}</button>
                                @if($lot->status === \App\Enums\LotStatus::OPEN)
                                    @can('close', $lot)
                                        <button type="button" wire:click="closeLot({{ $lot->id }})" wire:confirm="Close lot {{ $lot->lot_no }}?" class="px-2.5 py-1 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-900 font-bold cursor-pointer">{{ __('m05.close_lot') }}</button>
                                    @endcan
                                @elseif($lot->status === \App\Enums\LotStatus::CLOSED)
                                    @can('reopen', $lot)
                                        <button type="button" wire:click="reopenLot({{ $lot->id }})" class="px-2.5 py-1 rounded-lg bg-emerald-100 hover:bg-emerald-200 text-emerald-900 font-bold cursor-pointer">{{ __('m05.reopen_lot') }}</button>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="p-6 text-center text-slate-400">No lots found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $lots->links() }}</div>
    </div>

    {{-- Fruit / Grade Edit Modal --}}
    @if($editingLotId)
        <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" wire:click.self="$set('editingLotId', null)">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-lg w-full p-5 shadow-2xl space-y-4">
                <div class="flex justify-between items-center border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h3 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">{{ __('m05.save_fruit_details') }}</h3>
                    <button type="button" wire:click="$set('editingLotId', null)" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 font-bold cursor-pointer">✕</button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m05.grade_label') }}</label>
                        <input type="text" wire:model="editGradeLabel" placeholder="A / B / C" class="w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m05.box_size') }}</label>
                        <input type="text" wire:model="editBoxSize" placeholder="20kg" class="w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m05.ripening_stage') }}</label>
                        <select wire:model="editRipeningStage" class="w-full">
                            <option value="">--</option>
                            @foreach($ripeningStages as $rs)
                                <option value="{{ $rs->value }}">{{ $rs->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m05.best_before_date') }}</label>
                        <input type="date" wire:model="editBestBefore" class="w-full">
                    </div>
                </div>
                <div class="flex gap-2 justify-end pt-2 border-t border-slate-200 dark:border-slate-800">
                    <button type="button" wire:click="$set('editingLotId', null)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 font-bold text-sm cursor-pointer">{{ __('app.cancel') }}</button>
                    <button type="button" wire:click="saveFruitDetails" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-xs transition cursor-pointer disabled:opacity-60">{{ __('m05.save_fruit_details') }}</button>
                </div>
            </div>
        </div>
    @endif
</div>
