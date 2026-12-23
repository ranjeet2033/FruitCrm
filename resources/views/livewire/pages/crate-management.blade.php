<div class="space-y-5">
    <div class="space-y-6 text-[15px]">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            {{-- Quick In / Out --}}
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
                <h3 class="font-bold">{{ __('m10.quick_in_out') }}</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div><label class="block text-xs font-bold mb-1">{{ __('m04.date') }}</label><input type="date" wire:model="date" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m10.direction') }}</label>
                        <select wire:model="direction" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                            <option value="receive">{{ __('m10.receive_in') }}</option>
                            <option value="issue">{{ __('m10.issue_out') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m10.party') }}</label>
                        <select wire:model="partyId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                            <option value="">--</option>
                            @foreach($parties as $p)<option value="{{ $p->id }}">{{ $p->code }} - {{ $p->localizedName() }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m10.crate_type') }}</label>
                        <select wire:model="crateTypeId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                            <option value="">--</option>
                            @foreach($crateTypes as $ct)<option value="{{ $ct->id }}">{{ $ct->name }}</option>@endforeach
                        </select>
                    </div>
                    <div><label class="block text-xs font-bold mb-1">{{ __('m10.qty') }}</label><input type="number" step="1" wire:model="qty" class="w-full rounded-lg border-gray-300 dark:bg-gray-800 text-right"></div>
                    <div><label class="block text-xs font-bold mb-1">{{ __('m10.remarks') }}</label><input type="text" wire:model="remarks" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                </div>
                <div class="flex justify-end"><button type="button" wire:click="submitQuickEntry" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">{{ __('app.save') }}</button></div>
            </div>

            {{-- Return to Supplier --}}
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
                <h3 class="font-bold">{{ __('m10.return_to_supplier') }}</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m04.supplier') }}</label>
                        <select wire:model="returnSupplierId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                            <option value="">--</option>
                            @foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->localizedName() }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m10.crate_type') }}</label>
                        <select wire:model="returnCrateTypeId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                            <option value="">--</option>
                            @foreach($crateTypes as $ct)<option value="{{ $ct->id }}">{{ $ct->name }}</option>@endforeach
                        </select>
                    </div>
                    <div><label class="block text-xs font-bold mb-1">{{ __('m10.qty') }}</label><input type="number" step="1" wire:model="returnQty" class="w-full rounded-lg border-gray-300 dark:bg-gray-800 text-right"></div>
                    <div><label class="block text-xs font-bold mb-1">{{ __('m10.vehicle_no') }}</label><input type="text" wire:model="returnVehicleNo" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                </div>
                <div class="flex justify-end"><button type="button" wire:click="submitReturnToSupplier" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">{{ __('app.save') }}</button></div>
            </div>

            {{-- Own Crate Stock / Loss --}}
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
                <h3 class="font-bold">{{ __('m10.own_crate_stock') }}</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <select wire:model="ownCrateTypeId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                            <option value="">-- {{ __('m10.crate_type') }} --</option>
                            @foreach($crateTypes->where('is_own', true) as $ct)<option value="{{ $ct->id }}">{{ $ct->name }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <select wire:model="ownMode" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                            <option value="purchase">{{ __('m10.tx_type_own_purchase') }}</option>
                            <option value="loss">{{ __('m10.tx_type_own_loss') }}</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <input type="number" step="1" wire:model="ownQty" class="w-full rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                        <button type="button" wire:click="submitOwnStock" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">{{ __('app.save') }}</button>
                    </div>
                </div>
                @if($ownStocks->isNotEmpty())
                    <div class="overflow-x-auto">
<table class="w-full text-xs">
                        <thead><tr class="bg-gray-50 dark:bg-gray-800"><th class="p-1.5 text-left">{{ __('m10.crate_type') }}</th><th class="p-1.5 text-right">Total</th><th class="p-1.5 text-right">Godown</th><th class="p-1.5 text-right">Parties</th><th class="p-1.5 text-right">Lost</th></tr></thead>
                        <tbody>
                            @foreach($ownStocks as $os)
                                <tr class="border-t"><td class="p-1.5">{{ $os->crateType?->name }}</td><td class="p-1.5 text-right">{{ number_format((float)$os->total_own_qty,0) }}</td><td class="p-1.5 text-right">{{ number_format((float)$os->in_godown_qty,0) }}</td><td class="p-1.5 text-right">{{ number_format((float)$os->with_parties_qty,0) }}</td><td class="p-1.5 text-right">{{ number_format((float)$os->lost_damaged_qty,0) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
</div>
                @endif
            </div>

            {{-- Lost Crate Charge --}}
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
                <h3 class="font-bold">{{ __('m10.lost_crate_charge') }}</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <select wire:model="lostPartyId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        <option value="">-- {{ __('m10.party') }} --</option>
                        @foreach($parties as $p)<option value="{{ $p->id }}">{{ $p->localizedName() }}</option>@endforeach
                    </select>
                    <select wire:model="lostCrateTypeId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        <option value="">-- {{ __('m10.crate_type') }} --</option>
                        @foreach($crateTypes as $ct)<option value="{{ $ct->id }}">{{ $ct->name }} (Rs. {{ money($ct->value_amount) }})</option>@endforeach
                    </select>
                    <div class="flex gap-2">
                        <input type="number" step="1" wire:model="lostQty" class="w-full rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                        <button type="button" wire:click="submitLostCharge" class="px-4 py-2 rounded-lg bg-rose-600 text-white font-bold">{{ __('app.save') }}</button>
                    </div>
                </div>

                <h4 class="font-bold text-xs uppercase text-gray-500 pt-2">{{ __('m10.charge_rules') }}</h4>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-2 items-center">
                    <select wire:model="ruleCrateTypeId" class="rounded-lg border-gray-300 dark:bg-gray-800 text-xs">
                        <option value="">All Types</option>
                        @foreach($crateTypes as $ct)<option value="{{ $ct->id }}">{{ $ct->name }}</option>@endforeach
                    </select>
                    <input type="number" wire:model="ruleFreeDays" placeholder="{{ __('m10.free_days') }}" class="rounded-lg border-gray-300 dark:bg-gray-800 text-xs text-right">
                    <input type="number" step="0.01" wire:model="ruleChargePerCrate" placeholder="{{ __('m10.lost_charge_per_crate') }}" class="rounded-lg border-gray-300 dark:bg-gray-800 text-xs text-right">
                    <button type="button" wire:click="saveRule" class="px-3 py-1.5 rounded-lg bg-gray-800 text-white text-xs font-bold">{{ __('app.save') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>
