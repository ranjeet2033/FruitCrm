<div
    x-data="{
        online: navigator.onLine,
        init() {
            window.addEventListener('online', () => this.online = true);
            window.addEventListener('offline', () => this.online = false);
            window.addEventListener('open-print-bill', (e) => {
                if (e.detail?.url) window.open(e.detail.url, '_blank');
            });
        },
        handleGridKey(e) {
            if (e.key !== 'Enter') return;
            const cells = Array.from(this.$el.querySelectorAll('.sale-cell:not([disabled])'));
            const idx = cells.indexOf(e.target);
            if (idx === -1) return;
            e.preventDefault();
            if (idx + 1 < cells.length) {
                cells[idx + 1].focus();
                if (typeof cells[idx + 1].select === 'function') cells[idx + 1].select();
            } else {
                $wire.addRow().then(() => {
                    this.$nextTick(() => {
                        const updated = Array.from(this.$el.querySelectorAll('.sale-cell:not([disabled])'));
                        if (updated[idx + 1]) updated[idx + 1].focus();
                    });
                });
            }
        }
    }"
    @keydown.window.f2.prevent="$wire.save(false, true)"
    @keydown.window.f3.prevent="$wire.resetBill()"
    @keydown.window.f4.prevent="document.getElementById('sale-customer-search')?.focus()"
    @keydown.window.f5.prevent="$wire.save(true, false)"
    @keydown.window.escape="$wire.set('showHeldModal', false)"
    class="space-y-3 text-[15px]"
>
    {{-- Top Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-2 bg-white dark:bg-slate-900 p-3.5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
        <div class="flex flex-wrap items-center gap-2.5">
            <h1 class="text-xl font-extrabold">{{ $saleId ? __('m06.edit_sale') : __('m06.quick_sale') }}</h1>
            <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-100 text-emerald-800">{{ $billNo }}</span>
            <span wire:loading class="px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-100 text-amber-800">{{ __('m06.saving_status') }}</span>
            <span wire:loading.remove :class="online ? 'bg-slate-100 text-slate-600' : 'bg-rose-100 text-rose-700'" class="px-2.5 py-1 rounded-lg text-xs font-bold" x-text="online ? @js(__('m06.online_ready')) : @js(__('m06.offline_queue_hint'))"></span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="$toggle('auctionMode')" class="px-3.5 py-2 rounded-xl border font-bold text-sm transition {{ $auctionMode ? 'bg-purple-600 text-white border-purple-600' : 'border-slate-300 text-slate-700 hover:bg-slate-50' }}">
                {{ __('m06.auction_mode') }}
            </button>
            <button type="button" wire:click="openHeldModal" class="px-3.5 py-2 rounded-xl border border-slate-300 font-semibold text-sm text-slate-700 hover:bg-slate-50">
                {{ __('m06.held_bills') }} ({{ $this->heldBills->count() }})
            </button>
            <a href="{{ route('sales.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 font-semibold text-sm text-slate-700 hover:bg-slate-50">← {{ __('m06.sale_register') }}</a>
            <button type="button" wire:click="resetBill" class="px-3.5 py-2 rounded-xl border border-slate-300 font-semibold text-sm text-slate-700 hover:bg-slate-50">+ {{ __('m06.new_bill') }}</button>
        </div>
    </div>

    @if($errorBanner)
        <div class="p-3 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 font-semibold">{{ $errorBanner }}</div>
    @endif
    @if($creditWarning)
        <div class="p-3 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 font-semibold">{{ $creditWarning }}</div>
    @endif

    {{-- Customer & Header --}}
    <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div>
                <label class="block text-xs font-bold mb-1">{{ __('m06.date') }}</label>
                <input type="date" wire:model="date" class="w-full rounded-xl border-slate-300 dark:bg-slate-800 py-2">
            </div>
            <div class="lg:col-span-2">
                <label class="block text-xs font-bold mb-1">{{ __('m06.customer') }}</label>
                <div class="flex gap-2">
                    <input id="sale-customer-search" type="text" wire:model.live.debounce.200ms="customerSearch" placeholder="{{ __('m06.search_customer') }}" class="w-1/2 rounded-xl border-slate-300 dark:bg-slate-800 py-2 text-sm">
                    <select wire:model.live="customerId" autofocus class="w-1/2 rounded-xl border-slate-300 dark:bg-slate-800 py-2 text-sm font-bold">
                        <option value="">-- Walk-in / Cash --</option>
                        @foreach($this->filteredCustomers as $c)
                            <option value="{{ $c->id }}">{{ $c->code }} - {{ $c->localizedName() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">{{ __('m06.walk_in_name') }}</label>
                <input type="text" wire:model="walkInName" class="w-full rounded-xl border-slate-300 dark:bg-slate-800 py-2">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">{{ __('m06.salesman') }}</label>
                <select wire:model="salesmanId" class="w-full rounded-xl border-slate-300 dark:bg-slate-800 py-2">
                    <option value="">--</option>
                    @foreach($this->salesmen as $sm)
                        <option value="{{ $sm->id }}">{{ $sm->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">{{ __('m06.payment_mode') }}</label>
                <select wire:model.live="paymentMode" class="w-full rounded-xl border-slate-300 dark:bg-slate-800 py-2 font-bold">
                    @foreach(\App\Enums\PaymentMode::cases() as $pm)
                        <option value="{{ $pm->value }}">{{ $pm->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if($customerSnapshot)
            <div class="flex flex-wrap items-center gap-3 text-xs bg-slate-50 dark:bg-slate-800 p-2.5 rounded-xl">
                <span><strong>{{ __('m06.outstanding') }}:</strong> Rs. {{ money($customerSnapshot['outstanding']) }} {{ $customerSnapshot['dr_cr'] }}</span>
                <span><strong>{{ __('m06.credit_limit') }}:</strong> Rs. {{ money($customerSnapshot['credit_limit']) }}</span>
                <span><strong>{{ __('m06.last_visit') }}:</strong> {{ $customerSnapshot['days_since_last_visit'] !== null ? __('m06.days_ago', ['days' => $customerSnapshot['days_since_last_visit']]) : '-' }}</span>
                <span><strong>{{ __('m06.crate_balance') }}:</strong> {{ $customerSnapshot['crate_balance'] }}</span>
                @if(!empty($customerSnapshot['last_rates']))
                    <span class="font-bold">{{ __('m06.last_rates') }}:</span>
                    @foreach($customerSnapshot['last_rates'] as $lr)
                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-semibold">{{ $lr['item'] }}: Rs. {{ $lr['rate'] }}</span>
                    @endforeach
                @endif
            </div>
        @endif
    </div>

    {{-- Auction Mode Panel --}}
    @if($auctionMode)
        <div class="bg-purple-50 dark:bg-purple-950/30 p-4 rounded-2xl border border-purple-200 dark:border-purple-800 space-y-3">
            <div class="flex flex-wrap items-center gap-3">
                <span class="font-extrabold text-purple-900 dark:text-purple-200">{{ __('m06.auction_mode') }}</span>
                <select wire:model="auctionLotId" class="rounded-xl border-purple-300 dark:bg-slate-800 text-sm py-1.5">
                    <option value="">-- {{ __('m06.auction_lot') }} --</option>
                    @foreach($this->openLots as $ol)
                        <option value="{{ $ol->id }}">{{ $ol->lot_no }} • {{ $ol->item?->localizedName() }} ({{ $ol->supplier?->name }}) [{{ number_format((float)$ol->balance_qty,0) }}]</option>
                    @endforeach
                </select>
                <select wire:model="auctionBidCustomerId" class="rounded-xl border-purple-300 dark:bg-slate-800 text-sm py-1.5">
                    <option value="">-- {{ __('m06.bid_customer') }} --</option>
                    @foreach($this->filteredCustomers as $c)
                        <option value="{{ $c->id }}">{{ $c->localizedName() }}</option>
                    @endforeach
                </select>
                <input type="number" step="0.01" wire:model="auctionBidRate" placeholder="{{ __('m06.bid_rate') }}" class="w-32 rounded-xl border-purple-300 dark:bg-slate-800 text-sm py-1.5 text-right">
                <button type="button" wire:click="addAuctionBid" class="px-3.5 py-1.5 rounded-xl bg-purple-600 text-white font-bold text-sm">{{ __('m06.add_bid') }}</button>
                @if(!empty($auctionBids))
                    <button type="button" wire:click="sellToHighestBidder" class="px-4 py-1.5 rounded-xl bg-emerald-600 text-white font-extrabold text-sm">
                        {{ __('m06.sold_to', ['name' => $auctionBids[0]['customer_name'], 'rate' => money($auctionBids[0]['rate'])]) }}
                    </button>
                @endif
            </div>
        </div>
    @endif

    {{-- Fast Sale Grid --}}
    <div @keydown="handleGridKey($event)" class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-x-auto">
        <div class="flex items-center justify-between mb-2">
            <span class="text-xs text-slate-500">{{ __('m06.shortcuts_hint') }}</span>
            <button type="button" wire:click="addRow" class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-800 font-bold text-xs">+ {{ __('m06.add_row') }}</button>
        </div>
        <table class="w-full text-sm border-collapse min-w-[980px]">
            <thead>
                <tr class="bg-slate-100 dark:bg-slate-800 text-xs uppercase">
                    <th class="p-2 border w-10">#</th>
                    <th class="p-2 border min-w-[180px]">{{ __('m06.item') }}</th>
                    <th class="p-2 border min-w-[200px]">{{ __('m06.lot') }}</th>
                    <th class="p-2 border w-24 text-right">{{ __('m06.qty') }}</th>
                    <th class="p-2 border w-28 text-right">{{ __('m06.weight') }}</th>
                    <th class="p-2 border w-28 text-right">{{ __('m06.rate') }}</th>
                    <th class="p-2 border w-28 text-right">{{ __('m06.amount') }}</th>
                    <th class="p-2 border w-16 text-center">{{ __('m06.is_return') }}</th>
                    <th class="p-2 border w-12"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($lines as $idx => $line)
                    @php
                        $itemLots = ! empty($line['item_id'])
                            ? $this->openLots->where('item_id', (int) $line['item_id'])
                            : $this->openLots;
                    @endphp
                    <tr wire:key="sale-line-{{ $idx }}">
                        <td class="p-1.5 border text-center font-bold text-slate-500">{{ $idx + 1 }}</td>
                        <td class="p-1 border">
                            <select wire:model.live="lines.{{ $idx }}.item_id" class="sale-cell w-full rounded-lg border-slate-300 dark:bg-slate-800 py-1.5">
                                <option value="">-- {{ __('m06.item') }} --</option>
                                @foreach($this->items as $it)
                                    <option value="{{ $it->id }}">{{ $it->code ? $it->code . ' - ' : '' }}{{ $it->localizedName() }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="p-1 border">
                            <select wire:model.live="lines.{{ $idx }}.lot_id" class="sale-cell w-full rounded-lg border-slate-300 dark:bg-slate-800 py-1.5 text-xs">
                                <option value="">-- {{ __('m06.lot') }} --</option>
                                @foreach($itemLots as $lot)
                                    <option value="{{ $lot->id }}">{{ $lot->lot_no }} ({{ $lot->supplier?->name }}) [{{ number_format((float)$lot->balance_qty,0) }}/{{ weight($lot->balance_weight) }}kg]</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="p-1 border"><input type="number" step="0.001" wire:model.live="lines.{{ $idx }}.qty" class="sale-cell w-full rounded-lg border-slate-300 dark:bg-slate-800 py-1.5 text-right font-bold"></td>
                        <td class="p-1 border"><input type="number" step="0.001" wire:model.live="lines.{{ $idx }}.weight" class="sale-cell w-full rounded-lg border-slate-300 dark:bg-slate-800 py-1.5 text-right font-bold"></td>
                        <td class="p-1 border">
                            <input type="number" step="0.01" wire:model.live="lines.{{ $idx }}.rate" class="sale-cell w-full rounded-lg border-slate-300 dark:bg-slate-800 py-1.5 text-right font-bold">
                            @if(!empty($line['suggested_rate']) || !empty($line['today_avg_rate']))
                                <div class="text-[10px] text-slate-500 text-right">
                                    @if(!empty($line['suggested_rate'])) Last: {{ $line['suggested_rate'] }} @endif
                                    @if(!empty($line['today_avg_rate'])) Avg: {{ $line['today_avg_rate'] }} @endif
                                </div>
                            @endif
                        </td>
                        <td class="p-1.5 border text-right font-extrabold text-emerald-700">{{ money($line['amount'] ?? 0) }}</td>
                        <td class="p-1 border text-center"><input type="checkbox" wire:model.live="lines.{{ $idx }}.is_return" class="rounded"></td>
                        <td class="p-1 border text-center"><button type="button" wire:click="removeRow({{ $idx }})" class="text-rose-600 font-bold">✕</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Bottom Charges, Crates, Totals & Payment --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-2">
            <h3 class="font-bold text-sm">{{ __('m06.extra_charges') }}</h3>
            @foreach($charges as $ci => $ch)
                <div class="flex items-center justify-between gap-2 text-sm">
                    <span>{{ $ch['name'] }}</span>
                    <input type="number" step="0.01" wire:model.live="charges.{{ $ci }}.amount" class="w-28 rounded-lg border-slate-300 dark:bg-slate-800 text-right py-1">
                </div>
            @endforeach
        </div>

        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-2">
            <h3 class="font-bold text-sm">{{ __('m06.crate_issue') }}</h3>
            @foreach($crateIssues as $cri => $cr)
                <div class="flex gap-2">
                    <select wire:model="crateIssues.{{ $cri }}.crate_type_id" class="w-2/3 rounded-lg border-slate-300 dark:bg-slate-800 text-sm py-1">
                        <option value="">-- Crate --</option>
                        @foreach($this->crateTypes as $ct)
                            <option value="{{ $ct->id }}">{{ $ct->name }}</option>
                        @endforeach
                    </select>
                    <input type="number" step="1" wire:model="crateIssues.{{ $cri }}.qty" class="w-1/3 rounded-lg border-slate-300 dark:bg-slate-800 text-right py-1">
                </div>
            @endforeach
        </div>

        <div class="bg-emerald-900 text-white p-4 rounded-2xl space-y-2">
            <div class="flex justify-between text-sm"><span>{{ __('m06.sub_total') }}</span><span>Rs. {{ money($this->totals['sub_total']) }}</span></div>
            <div class="flex justify-between text-sm"><span>{{ __('m06.extra_charges') }}</span><span>Rs. {{ money($this->totals['extra_charges']) }}</span></div>
            <div class="flex justify-between items-center text-sm">
                <span>{{ __('m06.discount') }}</span>
                <input type="number" step="0.01" wire:model.live="discount" class="w-28 rounded-lg !bg-white !text-slate-900 font-bold text-right py-1.5 px-2.5 text-sm">
            </div>
            <div class="flex justify-between text-xl font-extrabold border-t border-emerald-700 pt-2">
                <span>{{ __('m06.grand_total') }}</span>
                <span class="tabular-nums">Rs. {{ money($this->totals['total']) }}</span>
            </div>
            @if($paymentMode === 'mixed')
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <input type="number" step="0.01" wire:model="cashAmount" placeholder="Cash Rs." class="rounded-lg !bg-white !text-slate-900 font-bold py-1.5 px-2.5 text-right text-sm">
                    <input type="number" step="0.01" wire:model="upiAmount" placeholder="UPI Rs." class="rounded-lg !bg-white !text-slate-900 font-bold py-1.5 px-2.5 text-right text-sm">
                </div>
            @else
                <div class="flex justify-between items-center text-sm pt-1">
                    <span>{{ __('m06.paid_amount') }}</span>
                    <input type="number" step="0.01" wire:model="paidAmount" class="w-28 rounded-lg !bg-white !text-slate-900 font-bold text-right py-1.5 px-2.5 text-sm">
                </div>
            @endif
        </div>
    </div>

    {{-- Bottom Save & Action Bar (Cancel Left, Hold & Save Right) --}}
    <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs flex flex-wrap items-center justify-between gap-3 no-print">
        <a href="{{ route('sales.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
            {{ __('app.cancel') }}
        </a>
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" wire:click="save(true, false)" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 text-sm font-bold">
                {{ __('m06.hold_bill') }}
            </button>
            <button type="button" wire:click="save(false, true)" wire:loading.attr="disabled" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-extrabold shadow-sm">
                ✓ {{ __('m06.save_print') }}
            </button>
        </div>
    </div>

    {{-- Held Bills Modal --}}
    @if($showHeldModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" wire:click.self="$set('showHeldModal', false)">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700 max-w-lg w-full p-5 space-y-3 shadow-2xl">
                <div class="flex justify-between items-center border-b border-slate-100 dark:border-slate-800 pb-2.5">
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">{{ __('m06.held_bills') }}</h3>
                    <button type="button" wire:click="$set('showHeldModal', false)" class="px-2 py-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 font-bold">✕</button>
                </div>
                <div class="space-y-2 max-h-72 overflow-y-auto">
                    @forelse($this->heldBills as $hb)
                        <div class="flex justify-between items-center p-3 rounded-xl border border-slate-200 dark:border-slate-700">
                            <div>
                                <div class="font-bold text-slate-900 dark:text-white">{{ $hb->bill_no }}</div>
                                <div class="text-xs text-slate-500">{{ $hb->customer?->localizedName() ?? $hb->walk_in_name ?? 'Walk-in' }} • Rs. {{ money($hb->total) }}</div>
                            </div>
                            <button type="button" wire:click="resumeHeldBill({{ $hb->id }})" class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">{{ __('m06.resume_bill') }}</button>
                        </div>
                    @empty
                        <div class="py-8 text-center text-sm text-slate-400">
                            No held bills right now. Use <strong>Hold (F5)</strong> to park a bill and resume it later.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
