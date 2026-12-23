<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m10.crate_management') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Quick Crate In/Out, Return to Supplier, Own Crate Stock & Lost Crate Charges</p>
        </div>
        <a href="{{ route('crates.reports') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs transition">
            {{ __('m10.crate_reports') }} →
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        {{-- Quick In / Out --}}
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h3 class="font-extrabold text-slate-900 dark:text-slate-100">{{ __('m10.quick_in_out') }}</h3>
            @error('quick')
                <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
            @enderror
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m04.date') }} *</label>
                    <input type="date" wire:model="date" class="w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m10.direction') }}</label>
                    <select wire:model="direction" class="w-full">
                        <option value="receive">{{ __('m10.receive_in') }}</option>
                        <option value="issue">{{ __('m10.issue_out') }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m10.party') }} *</label>
                    <select wire:model="partyId" class="w-full">
                        <option value="">-- Select Party --</option>
                        @foreach($parties as $p)
                            <option value="{{ $p->id }}">{{ $p->code }} - {{ $p->localizedName() }}</option>
                        @endforeach
                    </select>
                    @error('partyId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m10.crate_type') }} *</label>
                    <select wire:model="crateTypeId" class="w-full">
                        <option value="">-- Select Type --</option>
                        @foreach($crateTypes as $ct)
                            <option value="{{ $ct->id }}">{{ $ct->name }}</option>
                        @endforeach
                    </select>
                    @error('crateTypeId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m10.qty') }} *</label>
                    <input type="number" min="1" step="1" wire:model="qty" class="w-full text-right tabular-nums">
                    @error('qty') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m10.remarks') }}</label>
                    <input type="text" wire:model="remarks" placeholder="Optional note..." class="w-full">
                </div>
            </div>
            <div class="flex justify-end pt-1">
                <button type="button" wire:click="submitQuickEntry" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs transition cursor-pointer disabled:opacity-60">{{ __('app.save') }}</button>
            </div>
        </div>

        {{-- Return to Supplier --}}
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h3 class="font-extrabold text-slate-900 dark:text-slate-100">{{ __('m10.return_to_supplier') }}</h3>
            @error('return')
                <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
            @enderror
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m04.supplier') }} *</label>
                    <select wire:model="returnSupplierId" class="w-full">
                        <option value="">-- Select Supplier --</option>
                        @foreach($suppliers as $s)
                            <option value="{{ $s->id }}">{{ $s->localizedName() }}</option>
                        @endforeach
                    </select>
                    @error('returnSupplierId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m10.crate_type') }} *</label>
                    <select wire:model="returnCrateTypeId" class="w-full">
                        <option value="">-- Select Type --</option>
                        @foreach($crateTypes as $ct)
                            <option value="{{ $ct->id }}">{{ $ct->name }}</option>
                        @endforeach
                    </select>
                    @error('returnCrateTypeId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m10.qty') }} *</label>
                    <input type="number" min="1" step="1" wire:model="returnQty" class="w-full text-right tabular-nums">
                    @error('returnQty') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m10.vehicle_no') }}</label>
                    <input type="text" wire:model="returnVehicleNo" placeholder="Optional vehicle no..." class="w-full">
                </div>
            </div>
            <div class="flex justify-end pt-1">
                <button type="button" wire:click="submitReturnToSupplier" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs transition cursor-pointer disabled:opacity-60">{{ __('app.save') }}</button>
            </div>
        </div>

        {{-- Own Crate Stock / Loss --}}
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h3 class="font-extrabold text-slate-900 dark:text-slate-100">{{ __('m10.own_crate_stock') }}</h3>
            @error('own')
                <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
            @enderror
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m10.crate_type') }} *</label>
                    <select wire:model="ownCrateTypeId" class="w-full">
                        <option value="">-- {{ __('m10.crate_type') }} --</option>
                        @foreach($crateTypes->where('is_own', true) as $ct)
                            <option value="{{ $ct->id }}">{{ $ct->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Mode</label>
                    <select wire:model="ownMode" class="w-full">
                        <option value="purchase">{{ __('m10.tx_type_own_purchase') }}</option>
                        <option value="loss">{{ __('m10.tx_type_own_loss') }}</option>
                    </select>
                </div>
                <div class="flex gap-2 items-end">
                    <div class="flex-1">
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m10.qty') }} *</label>
                        <input type="number" min="1" step="1" wire:model="ownQty" class="w-full text-right tabular-nums">
                    </div>
                    <button type="button" wire:click="submitOwnStock" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs transition cursor-pointer disabled:opacity-60">{{ __('app.save') }}</button>
                </div>
            </div>
            @if($ownStocks->isNotEmpty())
                <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-slate-500 uppercase">
                            <tr><th class="p-2 text-left">{{ __('m10.crate_type') }}</th><th class="p-2 text-right">Total</th><th class="p-2 text-right">Godown</th><th class="p-2 text-right">Parties</th><th class="p-2 text-right">Lost</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($ownStocks as $os)
                                <tr><td class="p-2 font-semibold">{{ $os->crateType?->name }}</td><td class="p-2 text-right tabular-nums">{{ number_format((float)$os->total_own_qty,0) }}</td><td class="p-2 text-right tabular-nums text-emerald-700 dark:text-emerald-400 font-bold">{{ number_format((float)$os->in_godown_qty,0) }}</td><td class="p-2 text-right tabular-nums">{{ number_format((float)$os->with_parties_qty,0) }}</td><td class="p-2 text-right tabular-nums text-rose-600">{{ number_format((float)$os->lost_damaged_qty,0) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Lost Crate Charge & Rules --}}
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h3 class="font-extrabold text-slate-900 dark:text-slate-100">{{ __('m10.lost_crate_charge') }}</h3>
            @error('lost')
                <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
            @enderror
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m10.party') }} *</label>
                    <select wire:model="lostPartyId" class="w-full">
                        <option value="">-- {{ __('m10.party') }} --</option>
                        @foreach($parties as $p)
                            <option value="{{ $p->id }}">{{ $p->localizedName() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m10.crate_type') }} *</label>
                    <select wire:model="lostCrateTypeId" class="w-full">
                        <option value="">-- {{ __('m10.crate_type') }} --</option>
                        @foreach($crateTypes as $ct)
                            <option value="{{ $ct->id }}">{{ $ct->name }} (Rs. {{ money($ct->value_amount) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2 items-end">
                    <div class="flex-1">
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m10.qty') }} *</label>
                        <input type="number" min="1" step="1" wire:model="lostQty" class="w-full text-right tabular-nums">
                    </div>
                    <button type="button" wire:click="submitLostCharge" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold shadow-xs transition cursor-pointer disabled:opacity-60">{{ __('app.save') }}</button>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-2">
                <h4 class="font-bold text-xs uppercase text-slate-500">{{ __('m10.charge_rules') }}</h4>
                @error('rule')
                    <div class="p-2 rounded-lg bg-rose-50 text-rose-700 text-xs font-semibold">{{ $message }}</div>
                @enderror
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-2 items-center">
                    <select wire:model="ruleCrateTypeId" class="text-xs">
                        <option value="">All Types</option>
                        @foreach($crateTypes as $ct)
                            <option value="{{ $ct->id }}">{{ $ct->name }}</option>
                        @endforeach
                    </select>
                    <input type="number" min="0" wire:model="ruleFreeDays" placeholder="{{ __('m10.free_days') }}" class="text-xs text-right tabular-nums">
                    <input type="number" min="0" step="0.01" wire:model="ruleChargePerCrate" placeholder="{{ __('m10.lost_charge_per_crate') }}" class="text-xs text-right tabular-nums">
                    <button type="button" wire:click="saveRule" class="px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition cursor-pointer">{{ __('app.save') }}</button>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-400 cursor-pointer">
                    <input type="checkbox" wire:model="ruleAutoAdd" class="rounded text-emerald-600">
                    Auto-add lost crate charge to next bill
                </label>
                @if($rules->isNotEmpty())
                    <div class="text-xs text-slate-500 dark:text-slate-400 space-y-1 pt-1">
                        @foreach($rules as $rl)
                            <div class="flex justify-between bg-slate-50 dark:bg-slate-800/60 px-2.5 py-1.5 rounded-lg">
                                <span>{{ $rl->crateType?->name ?? 'All Types' }} • Free {{ $rl->free_days }}d</span>
                                <span class="font-bold">Rs. {{ money($rl->lost_charge_per_crate) }}/crate</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Recent Crate Transactions --}}
    <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-extrabold text-slate-900 dark:text-slate-100">Recent Crate Transactions</h3>
            <input type="search" wire:model.live.debounce.200ms="txSearch" placeholder="Search party, crate type, or remarks..." class="w-64 text-sm">
        </div>
        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="p-3">{{ __('m04.date') }}</th>
                        <th class="p-3">{{ __('m10.party') }}</th>
                        <th class="p-3">{{ __('m10.crate_type') }}</th>
                        <th class="p-3">Type</th>
                        <th class="p-3 text-right">Issued</th>
                        <th class="p-3 text-right">Received</th>
                        <th class="p-3">{{ __('m10.remarks') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($transactions as $tx)
                        <tr>
                            <td class="p-3">{{ dmy($tx->date) }}</td>
                            <td class="p-3 font-semibold">{{ $tx->party?->localizedName() ?? 'Own Stock' }}</td>
                            <td class="p-3">{{ $tx->crateType?->name }}</td>
                            <td class="p-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold">{{ $tx->transaction_type?->label() }}</span></td>
                            <td class="p-3 text-right tabular-nums text-rose-700 dark:text-rose-400 font-bold">{{ (float) $tx->issued > 0 ? number_format((float) $tx->issued, 0) : '—' }}</td>
                            <td class="p-3 text-right tabular-nums text-emerald-700 dark:text-emerald-400 font-bold">{{ (float) $tx->received > 0 ? number_format((float) $tx->received, 0) : '—' }}</td>
                            <td class="p-3 text-slate-500 dark:text-slate-400">{{ $tx->remarks ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-6 text-center text-slate-400">No crate transactions recorded</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $transactions->links() }}</div>
    </div>
</div>
