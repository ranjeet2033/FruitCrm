<div
    x-data="{
        init() {
            window.addEventListener('open-print-receipt', (e) => {
                if (e.detail?.url) window.open(e.detail.url, '_blank');
            });
        }
    }"
    @keydown.window.f2.prevent="$wire.save(true)"
    class="space-y-5 text-[15px]"
>
    {{-- Page Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-slate-900 px-5 py-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m11.fast_receipt') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Fast Customer Receipt Entry, Oldest-First Bill Allocation & Instant Voucher Print (F2)</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('collection.agent') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 font-semibold text-xs transition">{{ __('m11.agent_view') }}</a>
            <a href="{{ route('collection.dashboard') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 font-semibold text-xs transition">{{ __('m11.ugrahi_dashboard') }}</a>
            <button type="button" wire:click="save(false)" wire:loading.attr="disabled" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs transition cursor-pointer disabled:opacity-60">{{ __('app.save') }}</button>
            <button type="button" wire:click="save(true)" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-xs transition cursor-pointer disabled:opacity-60">Save & Print (F2)</button>
        </div>
    </div>

    {{-- Receipt Entry Card --}}
    <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        @error('receipt')
            <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
        @enderror

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-start">
            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Date *</label>
                <input type="date" wire:model="date" class="w-full">
                @error('date') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div class="lg:col-span-2">
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m06.customer') }} *</label>
                <div class="flex gap-2">
                    <input type="search" wire:model.live.debounce.200ms="partySearch" placeholder="Search name/code/mobile..." class="w-5/12 text-sm">
                    <select wire:model.live="partyId" autofocus class="w-7/12 font-bold text-sm">
                        <option value="">-- Select Customer --</option>
                        @foreach($this->customers as $c)
                            <option value="{{ $c->id }}">{{ $c->code }} - {{ $c->localizedName() }}</option>
                        @endforeach
                    </select>
                </div>
                @error('partyId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Mode</label>
                <select wire:model.live="mode" class="w-full">
                    @foreach($modes as $m)
                        <option value="{{ $m->value }}">{{ $m->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400">Amount (Rs.) *</label>
                    @if((float) $totalPending > 0)
                        <button type="button" wire:click="fillFullPending" class="text-[11px] font-bold text-emerald-600 hover:underline cursor-pointer">
                            Full: Rs. {{ money($totalPending) }}
                        </button>
                    @endif
                </div>
                <input type="number" min="0.01" step="0.01" wire:model.live.debounce.200ms="amount" class="w-full text-right font-extrabold text-lg tabular-nums">
                @error('amount') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Ref / Cheque / UTR No.</label>
                <input type="text" wire:model="refNo" placeholder="Cheque no, UTR, or reference..." class="w-full">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Remarks</label>
                <input type="text" wire:model="remarks" placeholder="Optional note..." class="w-full">
            </div>
        </div>
    </div>

    {{-- Bill-Wise Allocation --}}
    @if($partyId)
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-extrabold text-slate-900 dark:text-slate-100">Bill-Wise Allocation (Oldest First)</h3>
                <div class="flex flex-wrap gap-3 text-xs font-bold">
                    <span class="px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800">Total Pending: Rs. {{ money($totalPending) }}</span>
                    <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">Allocated: Rs. {{ money($totalAllocated) }}</span>
                    @php $unallocated = bcsub((string) ($amount ?: 0), $totalAllocated, 2); @endphp
                    @if((float) $unallocated > 0)
                        <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">On Account: Rs. {{ money($unallocated) }}</span>
                    @endif
                </div>
            </div>
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="p-3">Bill No</th>
                            <th class="p-3">Date</th>
                            <th class="p-3 text-right">Pending</th>
                            <th class="p-3 text-right">Allocated (Rs.)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($allocations as $i => $al)
                            <tr>
                                <td class="p-3 font-mono text-xs font-bold">{{ $al['bill_no'] }}</td>
                                <td class="p-3">{{ $al['bill_date'] }}</td>
                                <td class="p-3 text-right tabular-nums">Rs. {{ money($al['pending']) }}</td>
                                <td class="p-3 text-right">
                                    <input type="number" min="0" step="0.01" wire:model="allocations.{{ $i }}.allocated" class="w-32 text-right font-bold tabular-nums">
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-5 text-center text-slate-400">No pending credit bills — receipt will be recorded On-Account.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Recent Receipts --}}
    <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-extrabold text-slate-900 dark:text-slate-100">
                Recent Receipts {{ $partyId ? '(Selected Customer)' : '(All Customers)' }}
            </h3>
            <input type="search" wire:model.live.debounce.200ms="receiptSearch" placeholder="Search receipt no. or customer..." class="w-64 text-sm">
        </div>
        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="p-3">Receipt No</th>
                        <th class="p-3">Date</th>
                        <th class="p-3">Customer</th>
                        <th class="p-3">Mode</th>
                        <th class="p-3">Ref No</th>
                        <th class="p-3 text-right">Amount</th>
                        <th class="p-3 text-right">Print</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($recentReceipts as $rec)
                        <tr>
                            <td class="p-3 font-mono text-xs font-bold">{{ $rec->receipt_no }}</td>
                            <td class="p-3">{{ dmy($rec->date) }}</td>
                            <td class="p-3 font-semibold">{{ $rec->party?->localizedName() }}</td>
                            <td class="p-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold uppercase">{{ $rec->mode?->value ?? $rec->mode }}</span></td>
                            <td class="p-3 text-slate-500 dark:text-slate-400">{{ $rec->ref_no ?: '—' }}</td>
                            <td class="p-3 text-right tabular-nums font-extrabold text-emerald-700 dark:text-emerald-400">Rs. {{ money($rec->amount) }}</td>
                            <td class="p-3 text-right space-x-1">
                                @if($rec->voucher_id)
                                    <a href="{{ route('billing.voucher', ['voucher' => $rec->voucher_id, 'format' => 'a5']) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-900 text-xs font-bold">Print</a>
                                    <a href="{{ route('billing.voucher', ['voucher' => $rec->voucher_id, 'format' => 'pdf']) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-xs font-bold">PDF</a>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-6 text-center text-slate-400">No receipts found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $recentReceipts->links() }}</div>
    </div>
</div>
