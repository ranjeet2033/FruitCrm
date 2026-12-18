<x-filament-panels::page>
    <div class="space-y-4 text-[15px]">
        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
            <h3 class="font-bold">{{ __('m07_m08.generate_patti') }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold mb-1">{{ __('m04.supplier') }}</label>
                    <select wire:model="supplierId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        <option value="">-- {{ __('m04.supplier') }} --</option>
                        @foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->code }} - {{ $s->localizedName() }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Basis</label>
                    <select wire:model.live="basis" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        @foreach($bases as $b)<option value="{{ $b->value }}">{{ $b->label() }}</option>@endforeach
                    </select>
                </div>
                @if($basis === 'lot')
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m04.lot') }}</label>
                        <select wire:model="lotId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"><option value="">All Lots</option>@foreach($lots as $l)<option value="{{ $l->id }}">{{ $l->lot_no }} ({{ $l->item?->name }})</option>@endforeach</select>
                    </div>
                @elseif($basis === 'vehicle')
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m04.vehicle') }}</label>
                        <select wire:model="challanId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"><option value="">All Challans</option>@foreach($challans as $ch)<option value="{{ $ch->id }}">{{ $ch->challan_no }} ({{ $ch->vehicle?->number }})</option>@endforeach</select>
                    </div>
                @else
                    <div><label class="block text-xs font-bold mb-1">From</label><input type="date" wire:model="fromDate" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                @endif
                <div><label class="block text-xs font-bold mb-1">Advance Adj.</label><input type="number" step="0.01" wire:model="advanceAdjusted" class="w-full rounded-lg border-gray-300 dark:bg-gray-800 text-right"></div>
                <div class="flex items-end"><button type="button" wire:click="generateDraft" class="w-full px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">{{ __('m07_m08.generate_patti') }}</button></div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase">
                        <th class="p-3">Patti No</th>
                        <th class="p-3">Date</th>
                        <th class="p-3">Supplier</th>
                        <th class="p-3 text-right">Gross</th>
                        <th class="p-3 text-right">Comm + Charges</th>
                        @if($isOwner)
                            <th class="p-3 text-right">Margin</th>
                        @endif
                        <th class="p-3 text-right">Net Payable</th>
                        <th class="p-3">Status</th>
                        <th class="p-3 text-right">Actions & Prints</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @foreach($pattis as $p)
                        <tr>
                            <td class="p-3 font-bold">
                                {{ $p->patti_no }} <span class="text-xs text-gray-500">v{{ $p->version }}</span>
                                @if($p->needs_revision)
                                    <div class="text-xs font-bold text-rose-600">{{ __('m07_m08.needs_revision_badge') }}</div>
                                @endif
                            </td>
                            <td class="p-3">{{ dmy($p->patti_date) }}</td>
                            <td class="p-3">{{ $p->supplier?->localizedName() }}</td>
                            <td class="p-3 text-right">Rs. {{ money($p->gross_amount) }}</td>
                            <td class="p-3 text-right">Rs. {{ money((float)$p->total_commission + (float)$p->total_charges) }}</td>
                            @if($isOwner)
                                <td class="p-3 text-right font-bold text-emerald-700">Rs. {{ money($p->adjustment_margin) }}</td>
                            @endif
                            <td class="p-3 text-right font-extrabold">Rs. {{ money($p->net_payable) }}<div class="text-xs text-gray-500">Paid: {{ money($p->paid_amount) }}</div></td>
                            <td class="p-3">{{ $p->status?->label() }}</td>
                            <td class="p-3 text-right space-x-1.5 whitespace-nowrap text-xs">
                                @if($p->status === \App\Enums\PattiStatus::DRAFT)
                                    <button type="button" wire:click="approve({{ $p->id }})" class="text-amber-600 font-bold hover:underline">{{ __('m07_m08.approve') }}</button>
                                @endif
                                @if(in_array($p->status, [\App\Enums\PattiStatus::DRAFT, \App\Enums\PattiStatus::APPROVED], true))
                                    <button type="button" wire:click="finalise({{ $p->id }})" class="text-emerald-600 font-bold hover:underline">{{ __('m07_m08.finalise') }}</button>
                                @endif
                                @if(in_array($p->status, [\App\Enums\PattiStatus::FINAL, \App\Enums\PattiStatus::PAID], true))
                                    <button type="button" wire:click="openPay({{ $p->id }})" class="text-primary-600 font-bold hover:underline">{{ __('m07_m08.pay_now') }}</button>
                                    <button type="button" wire:click="revise({{ $p->id }})" class="text-rose-600 font-bold hover:underline">{{ __('m07_m08.revise') }}</button>
                                @endif
                                <a href="{{ route('patti.print', ['patti' => $p, 'format' => 'bilingual']) }}" target="_blank" class="underline">{{ __('m07_m08.print_bilingual') }}</a>
                                <a href="{{ route('patti.print', ['patti' => $p, 'format' => 'nakal']) }}" target="_blank" class="underline">{{ __('m07_m08.print_nakal') }}</a>
                                <a href="{{ route('patti.print', ['patti' => $p, 'format' => '10day']) }}" target="_blank" class="underline">{{ __('m07_m08.print_10day') }}</a>
                                <a href="{{ route('patti.print', ['patti' => $p, 'format' => 'pdf']) }}" target="_blank" class="font-bold underline">PDF</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($payPattiId)
            <div class="p-4 rounded-xl bg-white dark:bg-gray-900 border-2 border-primary-500 flex flex-wrap gap-3 items-end">
                <div><label class="block text-xs font-bold">Date</label><input type="date" wire:model="payDate" class="rounded-lg border-gray-300 dark:bg-gray-800"></div>
                <div><label class="block text-xs font-bold">Mode</label><select wire:model="payMode" class="rounded-lg border-gray-300 dark:bg-gray-800">@foreach($paymentModes as $pm)<option value="{{ $pm->value }}">{{ $pm->label() }}</option>@endforeach</select></div>
                <div><label class="block text-xs font-bold">Amount</label><input type="number" step="0.01" wire:model="payAmount" class="rounded-lg border-gray-300 dark:bg-gray-800 text-right"></div>
                <div><label class="block text-xs font-bold">Ref No</label><input type="text" wire:model="payRef" class="rounded-lg border-gray-300 dark:bg-gray-800"></div>
                <button type="button" wire:click="submitPay" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">{{ __('app.save') }}</button>
                <button type="button" wire:click="$set('payPattiId', null)" class="px-4 py-2 rounded-lg border">{{ __('app.cancel') }}</button>
            </div>
        @endif
    </div>
</x-filament-panels::page>
