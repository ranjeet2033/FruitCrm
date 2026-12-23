<div class="space-y-4 max-w-2xl mx-auto text-[15px]">
    {{-- Mobile-First Header --}}
    <div class="bg-emerald-900 text-white p-5 rounded-2xl shadow-sm space-y-3">
        <div class="flex flex-wrap justify-between items-start gap-3">
            <div>
                <h1 class="text-xl font-extrabold">{{ __('m11.agent_view') }}</h1>
                <p class="text-xs text-emerald-200">{{ $totalAssigned }} assigned parties</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('collection.receipt') }}" class="px-3 py-1.5 rounded-xl bg-emerald-800 hover:bg-emerald-700 text-white font-bold text-xs transition">
                    {{ __('m11.fast_receipt') }}
                </a>
                @if($lastVoucherId)
                    <a href="{{ route('billing.voucher', ['voucher' => $lastVoucherId, 'format' => '80mm']) }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-white text-emerald-900 font-bold text-xs shadow-xs">
                        🖨 Print Last
                    </a>
                @endif
                @if($lastWhatsappUrl)
                    <a href="{{ $lastWhatsappUrl }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-emerald-500 text-white font-bold text-xs shadow-xs">
                        💬 WhatsApp
                    </a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-2 gap-2.5 pt-1">
            <div class="bg-emerald-800/70 rounded-xl px-3.5 py-2.5">
                <div class="text-[11px] uppercase font-bold text-emerald-200">Today's Receipts</div>
                <div class="text-lg font-extrabold tabular-nums">{{ $todayCount }}</div>
            </div>
            <div class="bg-emerald-800/70 rounded-xl px-3.5 py-2.5">
                <div class="text-[11px] uppercase font-bold text-emerald-200">Today's Collected</div>
                <div class="text-lg font-extrabold tabular-nums">Rs. {{ money($todayAmount) }}</div>
            </div>
        </div>
    </div>

    {{-- Search & Area Filter Bar --}}
    <div class="bg-white dark:bg-slate-900 p-3 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs grid grid-cols-1 sm:grid-cols-3 gap-2">
        <input type="search" wire:model.live.debounce.200ms="search" placeholder="Search customer name, code, mobile, or area..." class="sm:col-span-2 w-full">
        <select wire:model.live="areaFilter" class="w-full">
            <option value="">All Areas</option>
            @foreach($areas as $a)
                <option value="{{ $a->id }}">{{ $a->name }}</option>
            @endforeach
        </select>
    </div>

    {{-- Assigned Customer List --}}
    <div class="space-y-2.5">
        @forelse($customers as $c)
            <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs flex justify-between items-center gap-3">
                <div class="min-w-0">
                    <div class="font-extrabold text-slate-900 dark:text-slate-100 truncate">{{ $c->code }} - {{ $c->localizedName() }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 flex flex-wrap items-center gap-2">
                        @if($c->area?->name)
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 font-semibold">{{ $c->area->name }}</span>
                        @endif
                        @if($c->mobile)
                            <a href="tel:{{ $c->mobile }}" class="text-sky-600 dark:text-sky-400 font-semibold hover:underline">📞 {{ $c->mobile }}</a>
                        @endif
                    </div>
                </div>
                <button type="button" wire:click="openCollect({{ $c->id }})" class="shrink-0 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-xs transition cursor-pointer">
                    Collect
                </button>
            </div>
        @empty
            <div class="p-8 text-center text-slate-500 dark:text-slate-400 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800">
                No assigned parties found.
            </div>
        @endforelse
    </div>

    <div>{{ $customers->links() }}</div>

    {{-- Collect Payment Modal --}}
    @if($collectPartyId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" wire:click.self="$set('collectPartyId', null)">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-4">
                <div class="flex justify-between items-start border-b border-slate-200 dark:border-slate-800 pb-3">
                    <div>
                        <h3 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">Collect Payment</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $collectPartyName }}</p>
                    </div>
                    <button type="button" wire:click="$set('collectPartyId', null)" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 font-bold cursor-pointer">✕</button>
                </div>

                @error('collect')
                    <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
                @enderror

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Payment Mode</label>
                        <select wire:model="collectMode" class="w-full">
                            @foreach($modes as $m)
                                <option value="{{ $m->value }}">{{ $m->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Amount (Rs.) *</label>
                        <input type="number" min="0.01" step="0.01" wire:model="collectAmount" placeholder="Amount Rs." class="w-full text-right font-extrabold text-xl tabular-nums">
                        @error('collectAmount') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Ref / Cheque / UTR No.</label>
                        <input type="text" wire:model="collectRef" placeholder="Optional reference..." class="w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Remarks</label>
                        <input type="text" wire:model="collectRemarks" placeholder="Optional note..." class="w-full">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                    <button type="button" wire:click="$set('collectPartyId', null)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 font-bold text-sm cursor-pointer">Cancel</button>
                    <button type="button" wire:click="submitCollect" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-xs transition cursor-pointer disabled:opacity-60">Save Receipt</button>
                </div>
            </div>
        </div>
    @endif
</div>
