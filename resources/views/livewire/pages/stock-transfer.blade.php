<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m05.stock_transfers') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Store-to-Store Stock Transfers & Send Unsold Goods to Other Mandi (with Sale Proceeds)</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('stock.lots') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition">{{ __('m05.lot_management') }}</a>
            <a href="{{ route('stock.adjustments') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition">{{ __('m05.stock_adjustments') }}</a>
            <a href="{{ route('stock.reports') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition">{{ __('m05.stock_reports') }}</a>
        </div>
    </div>

    {{-- Transfer Form --}}
    <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        @error('transfer')
            <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
        @enderror

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-start">
            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m04.date') }} *</label>
                <input type="date" wire:model="date" class="w-full">
                @error('date') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m05.stock_transfer') }}</label>
                <select wire:model.live="transferType" class="w-full">
                    @foreach($transferTypes as $tt)
                        <option value="{{ $tt->value }}">{{ $tt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m04.lot') }} *</label>
                <select wire:model.live="lotId" class="w-full">
                    <option value="">-- {{ __('m04.lot') }} --</option>
                    @foreach($lots as $l)
                        <option value="{{ $l->id }}">{{ $l->lot_no }} - {{ $l->item?->localizedName() }} (Bal: {{ number_format((float)$l->balance_qty,0) }} / {{ weight($l->balance_weight) }}kg)</option>
                    @endforeach
                </select>
                @error('lotId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>

            @if($transferType === 'store_to_store')
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m05.to_store') }} *</label>
                    <select wire:model="toStoreId" class="w-full">
                        <option value="">-- Select Store --</option>
                        @foreach($stores as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </select>
                    @error('toStoreId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
            @else
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m05.destination_mandi') }} *</label>
                    <input type="text" wire:model="destinationMandi" placeholder="e.g. Azadpur Mandi" class="w-full">
                    @error('destinationMandi') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m05.vehicle_no') }}</label>
                    <input type="text" wire:model="vehicleNo" placeholder="Optional vehicle no..." class="w-full">
                </div>
            @endif

            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m05.qty') }}</label>
                <input type="number" min="0" step="0.001" wire:model="qty" class="w-full text-right tabular-nums">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m05.weight') }}</label>
                <input type="number" min="0" step="0.001" wire:model="weight" class="w-full text-right tabular-nums">
            </div>
            <div class="{{ $transferType === 'store_to_store' ? 'lg:col-span-1' : 'lg:col-span-4' }}">
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Remarks</label>
                <input type="text" wire:model="remarks" placeholder="Optional note..." class="w-full">
            </div>
        </div>

        <div class="flex justify-end pt-2 border-t border-slate-100 dark:border-slate-800">
            <button type="button" wire:click="submitTransfer" wire:loading.attr="disabled" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs transition cursor-pointer disabled:opacity-60">
                {{ __('app.save') }}
            </button>
        </div>
    </div>

    {{-- Transfers Register --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-extrabold text-slate-900 dark:text-slate-100">Transfer History</h3>
            <div class="flex flex-wrap gap-2">
                <input type="search" wire:model.live.debounce.200ms="search" placeholder="Search transfer, lot, mandi, vehicle..." class="w-64 text-sm">
                <select wire:model.live="typeFilter" class="text-sm">
                    <option value="">All Types</option>
                    @foreach($transferTypes as $tt)
                        <option value="{{ $tt->value }}">{{ $tt->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="p-3">#</th>
                        <th class="p-3">{{ __('m04.date') }}</th>
                        <th class="p-3">{{ __('m04.lot_no') }}</th>
                        <th class="p-3">{{ __('m05.to_store') }} / {{ __('m05.destination_mandi') }}</th>
                        <th class="p-3 text-right">{{ __('m05.qty') }} / {{ __('m05.weight') }}</th>
                        <th class="p-3">{{ __('app.status') }}</th>
                        <th class="p-3 text-right">{{ __('app.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($transfers as $tr)
                        <tr>
                            <td class="p-3 font-mono text-xs font-bold">{{ $tr->transfer_no }}</td>
                            <td class="p-3">{{ dmy($tr->date) }}</td>
                            <td class="p-3 font-semibold">{{ $tr->lot?->lot_no }} <span class="text-xs text-slate-500">({{ $tr->item?->localizedName() }})</span></td>
                            <td class="p-3">{{ $tr->toStore?->name ?? $tr->destination_mandi }} @if($tr->vehicle_no) <span class="text-xs text-slate-500">• {{ $tr->vehicle_no }}</span> @endif</td>
                            <td class="p-3 text-right tabular-nums">{{ number_format((float)$tr->qty, 0) }} / {{ weight($tr->weight) }} kg</td>
                            <td class="p-3">
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold">{{ $tr->status?->label() }}</span>
                                @if($tr->proceeds_net_amount > 0)
                                    <span class="text-xs font-bold text-emerald-700 dark:text-emerald-400 ml-1">(Rs. {{ money($tr->proceeds_net_amount) }})</span>
                                @endif
                            </td>
                            <td class="p-3 text-right">
                                @if($tr->transfer_type === \App\Enums\StockTransferType::OTHER_MANDI && $tr->status === \App\Enums\StockTransferStatus::TRANSFERRED)
                                    <button type="button" wire:click="openProceeds({{ $tr->id }})" class="px-3 py-1 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-900 text-xs font-bold cursor-pointer">
                                        {{ __('m05.receive_proceeds') }}
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-6 text-center text-slate-400">No stock transfers found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $transfers->links() }}</div>
    </div>

    {{-- Receive Other-Mandi Proceeds Modal --}}
    @if($proceedsTransferId)
        <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" wire:click.self="$set('proceedsTransferId', null)">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-xl w-full p-5 shadow-2xl space-y-4">
                <div class="flex justify-between items-center border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h3 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">{{ __('m05.receive_proceeds') }}</h3>
                    <button type="button" wire:click="$set('proceedsTransferId', null)" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 font-bold cursor-pointer">✕</button>
                </div>

                @error('proceeds')
                    <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
                @enderror

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m04.date') }} *</label>
                        <input type="date" wire:model="proceedsDate" class="w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m05.qty_sold') }}</label>
                        <input type="number" min="0" step="0.001" wire:model="proceedsQtySold" class="w-full text-right tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m05.weight_sold') }}</label>
                        <input type="number" min="0" step="0.001" wire:model="proceedsWeightSold" class="w-full text-right tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m05.gross_amount') }} *</label>
                        <input type="number" min="0" step="0.01" wire:model.live="proceedsGross" class="w-full text-right tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m05.expenses') }}</label>
                        <input type="number" min="0" step="0.01" wire:model.live="proceedsExpenses" class="w-full text-right tabular-nums">
                    </div>
                    <div class="flex flex-col justify-end p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800">
                        <span class="text-[11px] font-bold uppercase text-emerald-700 dark:text-emerald-300">Net Proceeds</span>
                        <span class="text-base font-extrabold tabular-nums text-emerald-900 dark:text-emerald-200">
                            Rs. {{ money((float) ($proceedsGross ?: 0) - (float) ($proceedsExpenses ?: 0)) }}
                        </span>
                    </div>
                </div>

                <div class="flex gap-2 justify-end pt-2 border-t border-slate-200 dark:border-slate-800">
                    <button type="button" wire:click="$set('proceedsTransferId', null)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 font-bold text-sm cursor-pointer">{{ __('app.cancel') }}</button>
                    <button type="button" wire:click="submitProceeds" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-xs transition cursor-pointer disabled:opacity-60">{{ __('app.save') }}</button>
                </div>
            </div>
        </div>
    @endif
</div>
