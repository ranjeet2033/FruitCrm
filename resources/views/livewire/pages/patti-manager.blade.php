<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m07_m08.patti_manager') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Generate Supplier Patti (Lot / Date / Vehicle), Approve, Finalise, Revise & Record Payments</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($isOwner)
                <a href="{{ route('patti.adjustments') }}" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold transition">
                    {{ __('m07_m08.adjustment_rules') }}
                </a>
            @endif
        </div>
    </div>

    {{-- Generate Draft Patti Card --}}
    <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="font-extrabold text-slate-900 dark:text-slate-100">{{ __('m07_m08.generate_patti') }}</h3>
        </div>

        @error('patti')
            <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
        @enderror

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m04.supplier') }} *</label>
                <select wire:model.live="supplierId" class="w-full">
                    <option value="">-- {{ __('m04.supplier') }} --</option>
                    @foreach($suppliers as $s)
                        <option value="{{ $s->id }}">{{ $s->code }} - {{ $s->localizedName() }}</option>
                    @endforeach
                </select>
                @error('supplierId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Basis</label>
                <select wire:model.live="basis" class="w-full">
                    @foreach($bases as $b)
                        <option value="{{ $b->value }}">{{ $b->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Patti Date *</label>
                <input type="date" wire:model="pattiDate" class="w-full">
                @error('pattiDate') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            @if($basis === 'lot')
                <div class="lg:col-span-2">
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m04.lot') }}</label>
                    <select wire:model="lotId" class="w-full">
                        <option value="">All Open/Sold Lots</option>
                        @foreach($lots as $l)
                            <option value="{{ $l->id }}">{{ $l->lot_no }} ({{ $l->item?->name }}{{ $l->supplier ? ' - ' . $l->supplier->name : '' }})</option>
                        @endforeach
                    </select>
                </div>
            @elseif($basis === 'vehicle')
                <div class="lg:col-span-2">
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m04.vehicle') }} / Challan</label>
                    <select wire:model="challanId" class="w-full">
                        <option value="">All Challans</option>
                        @foreach($challans as $ch)
                            <option value="{{ $ch->id }}">{{ $ch->challan_no }} ({{ $ch->vehicle?->number }})</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">From Date</label>
                    <input type="date" wire:model="fromDate" class="w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">To Date</label>
                    <input type="date" wire:model="toDate" class="w-full">
                </div>
            @endif

            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Advance Adj. (Rs.)</label>
                <input type="number" min="0" step="0.01" wire:model="advanceAdjusted" class="w-full text-right tabular-nums">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Other Deductions (Rs.)</label>
                <input type="number" min="0" step="0.01" wire:model="otherDeductions" class="w-full text-right tabular-nums">
            </div>

            <div>
                <button type="button" wire:click="generateDraft" wire:loading.attr="disabled" class="w-full px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs transition cursor-pointer disabled:opacity-60">
                    {{ __('m07_m08.generate_patti') }}
                </button>
            </div>
        </div>
    </div>

    {{-- Pattis Register --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-extrabold text-slate-900 dark:text-slate-100">Patti Register</h3>
            <div class="flex flex-wrap items-center gap-2">
                <input type="search" wire:model.live.debounce.200ms="pattiSearch" placeholder="Search patti no. or supplier..." class="w-60 text-sm">
                <select wire:model.live="statusFilter" class="text-sm">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}">{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                    <tr>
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
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($pattis as $p)
                        @php
                            $statusVal = $p->status?->value ?? '';
                            $statusBadge = match($statusVal) {
                                'paid' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
                                'final' => 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300',
                                'approved' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
                                'cancelled' => 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300',
                                default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
                            };
                        @endphp
                        <tr>
                            <td class="p-3 font-bold">
                                <button type="button" wire:click="$set('viewPattiId', {{ $p->id }})" class="text-left hover:text-emerald-600 cursor-pointer">
                                    {{ $p->patti_no }} <span class="text-xs text-slate-500">v{{ $p->version }}</span>
                                </button>
                                @if($p->needs_revision)
                                    <div class="text-xs font-bold text-rose-600">{{ __('m07_m08.needs_revision_badge') }}</div>
                                @endif
                            </td>
                            <td class="p-3">{{ dmy($p->patti_date) }}</td>
                            <td class="p-3 font-semibold">{{ $p->supplier?->localizedName() }}</td>
                            <td class="p-3 text-right tabular-nums">Rs. {{ money($p->gross_amount) }}</td>
                            <td class="p-3 text-right tabular-nums">Rs. {{ money((float)$p->total_commission + (float)$p->total_charges) }}</td>
                            @if($isOwner)
                                <td class="p-3 text-right tabular-nums font-bold text-emerald-700 dark:text-emerald-400">Rs. {{ money($p->adjustment_margin) }}</td>
                            @endif
                            <td class="p-3 text-right tabular-nums font-extrabold">
                                Rs. {{ money($p->net_payable) }}
                                <div class="text-xs font-normal text-slate-500 dark:text-slate-400">Paid: Rs. {{ money($p->paid_amount) }}</div>
                            </td>
                            <td class="p-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $statusBadge }}">{{ $p->status?->label() }}</span>
                            </td>
                            <td class="p-3 text-right space-x-1 whitespace-nowrap text-xs">
                                <button type="button" wire:click="$set('viewPattiId', {{ $p->id }})" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 font-bold cursor-pointer">Details</button>
                                @if($p->status === \App\Enums\PattiStatus::DRAFT)
                                    <button type="button" wire:click="approve({{ $p->id }})" class="px-2 py-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold cursor-pointer">{{ __('m07_m08.approve') }}</button>
                                @endif
                                @if(in_array($p->status, [\App\Enums\PattiStatus::DRAFT, \App\Enums\PattiStatus::APPROVED], true))
                                    <button type="button" wire:click="finalise({{ $p->id }})" wire:confirm="Finalise and post accounting entries for {{ $p->patti_no }}?" class="px-2 py-1 rounded-lg bg-emerald-100 hover:bg-emerald-200 text-emerald-900 font-bold cursor-pointer">{{ __('m07_m08.finalise') }}</button>
                                @endif
                                @if(in_array($p->status, [\App\Enums\PattiStatus::FINAL, \App\Enums\PattiStatus::PAID], true))
                                    <button type="button" wire:click="openPay({{ $p->id }})" class="px-2 py-1 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-900 font-bold cursor-pointer">{{ __('m07_m08.pay_now') }}</button>
                                    <button type="button" wire:click="revise({{ $p->id }})" wire:confirm="Create a revised draft version of {{ $p->patti_no }}?" class="px-2 py-1 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-900 font-bold cursor-pointer">{{ __('m07_m08.revise') }}</button>
                                @endif
                                @if($p->status !== \App\Enums\PattiStatus::CANCELLED)
                                    <button type="button" wire:click="cancelPatti({{ $p->id }})" wire:confirm="Cancel {{ $p->patti_no }} and reverse accounting entries?" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold cursor-pointer">{{ __('m07_m08.cancel_patti') }}</button>
                                @endif
                                <a href="{{ route('patti.print', ['patti' => $p, 'format' => 'bilingual']) }}" target="_blank" class="px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 font-semibold">{{ __('m07_m08.print_bilingual') }}</a>
                                <a href="{{ route('patti.print', ['patti' => $p, 'format' => 'nakal']) }}" target="_blank" class="px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 font-semibold">{{ __('m07_m08.print_nakal') }}</a>
                                <a href="{{ route('patti.print', ['patti' => $p, 'format' => '10day']) }}" target="_blank" class="px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 font-semibold">{{ __('m07_m08.print_10day') }}</a>
                                <a href="{{ route('patti.print', ['patti' => $p, 'format' => 'pdf']) }}" target="_blank" class="px-2 py-1 rounded-lg bg-slate-800 text-white font-bold">PDF</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $isOwner ? 9 : 8 }}" class="p-6 text-center text-slate-400">No pattis found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $pattis->links() }}</div>
    </div>

    {{-- Pay Patti Modal --}}
    @if($payPattiId)
        <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" wire:click.self="$set('payPattiId', null)">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-lg w-full p-5 shadow-2xl space-y-4">
                <div class="flex justify-between items-center border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h3 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">{{ __('m07_m08.pay_now') }}</h3>
                    <button type="button" wire:click="$set('payPattiId', null)" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 font-bold cursor-pointer">✕</button>
                </div>

                @error('pay')
                    <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
                @enderror

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Date *</label>
                        <input type="date" wire:model="payDate" class="w-full">
                        @error('payDate') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Payment Mode</label>
                        <select wire:model="payMode" class="w-full">
                            @foreach($paymentModes as $pm)
                                <option value="{{ $pm->value }}">{{ $pm->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Amount (Rs.) *</label>
                        <input type="number" min="0.01" step="0.01" wire:model="payAmount" class="w-full text-right tabular-nums">
                        @error('payAmount') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Ref / Cheque / UTR No.</label>
                        <input type="text" wire:model="payRef" placeholder="Optional reference..." class="w-full">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                    <button type="button" wire:click="$set('payPattiId', null)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 font-bold text-sm cursor-pointer">{{ __('app.cancel') }}</button>
                    <button type="button" wire:click="submitPay" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-xs transition cursor-pointer disabled:opacity-60">{{ __('app.save') }}</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Patti Breakdown Modal --}}
    @if($selectedPatti)
        <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" wire:click.self="$set('viewPattiId', null)">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-2xl w-full p-5 shadow-2xl space-y-4 max-h-[85vh] overflow-y-auto">
                <div class="flex justify-between items-center border-b border-slate-200 dark:border-slate-800 pb-3">
                    <div>
                        <h3 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">{{ $selectedPatti->patti_no }} (v{{ $selectedPatti->version }})</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $selectedPatti->supplier?->localizedName() }} • {{ dmy($selectedPatti->patti_date) }}</p>
                    </div>
                    <button type="button" wire:click="$set('viewPattiId', null)" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 font-bold cursor-pointer">✕</button>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-sm">
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60"><div class="text-xs text-slate-500">Gross</div><div class="font-extrabold tabular-nums">Rs. {{ money($selectedPatti->gross_amount) }}</div></div>
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60"><div class="text-xs text-slate-500">Commission</div><div class="font-extrabold tabular-nums">Rs. {{ money($selectedPatti->total_commission) }}</div></div>
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60"><div class="text-xs text-slate-500">Charges + Ded.</div><div class="font-extrabold tabular-nums">Rs. {{ money((float)$selectedPatti->total_charges + (float)$selectedPatti->advance_adjusted + (float)$selectedPatti->other_deductions) }}</div></div>
                    <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/20"><div class="text-xs text-emerald-700 dark:text-emerald-300">Net Payable</div><div class="font-extrabold tabular-nums text-emerald-900 dark:text-emerald-200">Rs. {{ money($selectedPatti->net_payable) }}</div></div>
                </div>

                @if($selectedPatti->charges->isNotEmpty())
                    <div>
                        <h4 class="text-xs font-bold uppercase text-slate-500 mb-2">Charges Breakdown</h4>
                        <div class="border border-slate-200 dark:border-slate-800 rounded-xl divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                            @foreach($selectedPatti->charges as $ch)
                                <div class="px-3 py-2 flex justify-between">
                                    <span>{{ $ch->chargeMaster?->name ?? $ch->label ?? 'Charge' }}</span>
                                    <span class="font-bold tabular-nums">Rs. {{ money($ch->amount) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($selectedPatti->payments->isNotEmpty())
                    <div>
                        <h4 class="text-xs font-bold uppercase text-slate-500 mb-2">Payments Recorded</h4>
                        <div class="border border-slate-200 dark:border-slate-800 rounded-xl divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                            @foreach($selectedPatti->payments as $pm)
                                <div class="px-3 py-2 flex justify-between">
                                    <span>{{ dmy($pm->date) }} • {{ strtoupper((string) ($pm->mode?->value ?? $pm->mode)) }} {{ $pm->ref_no ? "({$pm->ref_no})" : '' }}</span>
                                    <span class="font-bold tabular-nums text-emerald-700 dark:text-emerald-400">Rs. {{ money($pm->amount) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
