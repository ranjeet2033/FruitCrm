<div
    class="p-3 sm:p-4 max-w-[1600px] mx-auto"
    x-data="{
        readWeighingScale(index) {
            const enabled = @js((bool) config('mandi.webserial_enabled', false));
            if (!enabled || !('serial' in navigator)) {
                alert(@js(__('m15.scale_disabled')));
                return;
            }
            navigator.serial.requestPort().then(async (port) => {
                await port.open({ baudRate: 9600 });
                const reader = port.readable.getReader();
                const { value } = await reader.read();
                reader.releaseLock();
                const text = new TextDecoder().decode(value);
                const match = text.match(/([0-9]+\.?[0-9]*)/);
                if (match) {
                    $wire.set('cart.' + index + '.weight', parseFloat(match[1]).toFixed(3));
                }
            }).catch(() => {});
        }
    }"
    x-on:keydown.f2.window.prevent="$wire.checkout('active')"
    x-on:keydown.f3.window.prevent="$wire.newBill()"
    x-on:pos-print-receipt.window="window.open($event.detail.url, '_blank')"
>
    {{-- Top Bar: Counter, Shift, Actions --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3 bg-white p-3 rounded-xl border border-slate-200 shadow-sm">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-xl font-bold text-slate-900">{{ __('m15.title') }}</h1>
            <select wire:model.live="counterId" class="rounded-lg border-slate-300 text-sm font-medium">
                @foreach ($this->counters as $counter)
                    <option value="{{ $counter->id }}">{{ $counter->name }} ({{ $counter->code }})</option>
                @endforeach
            </select>

            @if ($shiftId)
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                    {{ __('m15.shift') }} #{{ $shiftId }}
                </span>
                <button type="button" wire:click="loadShiftReport" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-sm font-semibold hover:bg-slate-700">
                    {{ __('m15.x_report') }} / {{ __('m15.close_shift') }}
                </button>
            @else
                <button type="button" wire:click="$set('showShiftModal', true)" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                    {{ __('m15.open_shift') }}
                </button>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="$set('showHeldModal', true)" class="px-3 py-1.5 rounded-lg bg-amber-100 text-amber-900 text-sm font-semibold hover:bg-amber-200">
                {{ __('m15.recall_held') }} ({{ $this->heldBills->count() }})
            </button>
            <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-sm font-semibold cursor-pointer {{ $isReturn ? 'bg-rose-100 border-rose-400 text-rose-900' : 'bg-slate-50 border-slate-300 text-slate-700' }}">
                <input type="checkbox" wire:model.live="isReturn" class="rounded text-rose-600" />
                {{ __('m15.return_mode') }}
            </label>
            <a href="{{ route('pos.rates.print') }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-800 text-sm font-semibold hover:bg-slate-200">
                {{ __('m15.print_rate_list') }}
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-3 p-3 rounded-lg bg-rose-50 border border-rose-300 text-rose-800 text-sm font-medium">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        {{-- Left: Item Grid & Categories --}}
        <div class="lg:col-span-6 bg-white rounded-xl border border-slate-200 shadow-sm p-3 flex flex-col gap-3">
            <div class="flex gap-2">
                <input
                    type="text"
                    wire:model.live.debounce.150ms="search"
                    wire:keydown.enter.prevent="scanBarcodeOrEnter"
                    placeholder="{{ __('m15.search_item_barcode') }}"
                    autofocus
                    class="w-full rounded-lg border-slate-300 text-base px-3 py-2"
                />
            </div>

            <div class="flex flex-wrap gap-1.5">
                <button
                    type="button"
                    wire:click="$set('selectedGroupId', null)"
                    class="px-3 py-1.5 rounded-lg text-sm font-semibold {{ $selectedGroupId === null ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700' }}"
                >
                    {{ __('m15.all_groups') }}
                </button>
                @foreach ($this->itemGroups as $group)
                    <button
                        type="button"
                        wire:click="$set('selectedGroupId', {{ $group->id }})"
                        class="px-3 py-1.5 rounded-lg text-sm font-semibold {{ $selectedGroupId === $group->id ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700' }}"
                    >
                        {{ $group->name }}
                    </button>
                @endforeach
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5 max-h-[65vh] overflow-y-auto pr-1">
                @foreach ($this->items as $item)
                    <button
                        type="button"
                        wire:click="addItem({{ $item->id }})"
                        class="text-left p-3 rounded-xl border border-slate-200 bg-gradient-to-br from-emerald-50 to-white hover:border-emerald-500 hover:shadow active:scale-95 transition flex flex-col justify-between min-h-[90px]"
                    >
                        <div>
                            <div class="text-xs font-mono text-slate-500">{{ $item->code }}</div>
                            <div class="font-bold text-slate-900 text-sm leading-tight mt-0.5">{{ $item->name }}</div>
                        </div>
                        <div class="mt-2 text-sm font-extrabold text-emerald-700">
                            Rs {{ money($item->today_rate) }}
                        </div>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Right: Cart, Customer, Split Payments --}}
        <div class="lg:col-span-6 bg-white rounded-xl border border-slate-200 shadow-sm p-3 flex flex-col gap-3">
            {{-- Customer + Loyalty --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('m15.customer') }}</label>
                    <select wire:model.live="customerId" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">{{ __('m15.walk_in_customer') }}</option>
                        @foreach ($this->customers as $cust)
                            <option value="{{ $cust->id }}">{{ $cust->display_name }} ({{ $cust->mobile }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('m15.walk_in_customer') }}</label>
                    <input type="text" wire:model="walkInName" placeholder="{{ __('m15.walk_in_customer') }}" class="w-full rounded-lg border-slate-300 text-sm" />
                </div>
            </div>

            @if ($this->customerLoyalty)
                <div class="flex items-center justify-between px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-900">
                    <span>{{ __('m15.loyalty_points') }}: {{ $this->customerLoyalty->points_balance }} ({{ __('m15.tier') }}: {{ strtoupper($this->customerLoyalty->tier) }})</span>
                    <div class="flex items-center gap-1.5">
                        <span>{{ __('m15.redeem_points') }}:</span>
                        <input type="number" step="1" min="0" wire:model.live="loyaltyPointsToRedeem" class="w-20 rounded border-amber-300 text-xs px-1.5 py-0.5" />
                    </div>
                </div>
            @endif

            {{-- Cart Table --}}
            <div class="overflow-x-auto border border-slate-200 rounded-lg max-h-[34vh] overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-100 text-slate-700 sticky top-0">
                        <tr>
                            <th class="p-2 text-left">{{ __('m15.title') }}</th>
                            <th class="p-2 text-right w-20">{{ __('m15.qty') }}</th>
                            <th class="p-2 text-right w-28">{{ __('m15.weight_kg') }}</th>
                            <th class="p-2 text-right w-24">{{ __('m15.rate') }}</th>
                            <th class="p-2 text-right w-20">{{ __('m15.discount') }}</th>
                            <th class="p-2 text-right w-24">{{ __('m15.amount') }}</th>
                            <th class="p-2 w-8"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($cart as $idx => $row)
                            <tr wire:key="cart-row-{{ $idx }}">
                                <td class="p-1.5 font-semibold text-slate-800">{{ $row['name'] }}</td>
                                <td class="p-1.5">
                                    <input type="number" step="0.001" wire:model.live.debounce.200ms="cart.{{ $idx }}.qty" class="w-full text-right rounded border-slate-300 text-sm p-1" />
                                </td>
                                <td class="p-1.5">
                                    <div class="flex items-center gap-1">
                                        <input type="number" step="0.001" wire:model.live.debounce.200ms="cart.{{ $idx }}.weight" class="w-full text-right rounded border-slate-300 text-sm p-1" />
                                        @if (config('mandi.webserial_enabled'))
                                            <button type="button" x-on:click="readWeighingScale({{ $idx }})" title="{{ __('m15.read_scale') }}" class="px-1.5 py-1 rounded bg-slate-200 text-xs font-bold">⚖</button>
                                        @endif
                                    </div>
                                </td>
                                <td class="p-1.5">
                                    <input type="number" step="0.01" wire:model.live.debounce.200ms="cart.{{ $idx }}.rate" class="w-full text-right rounded border-slate-300 text-sm p-1" />
                                </td>
                                <td class="p-1.5">
                                    <input type="number" step="0.01" wire:model.live.debounce.200ms="cart.{{ $idx }}.discount_amount" class="w-full text-right rounded border-slate-300 text-sm p-1" />
                                </td>
                                <td class="p-1.5 text-right font-bold text-slate-900">{{ money($row['amount']) }}</td>
                                <td class="p-1.5 text-center">
                                    <button type="button" wire:click="removeLine({{ $idx }})" class="text-rose-600 font-bold px-1">✕</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-6 text-center text-slate-400">{{ __('m15.search_item_barcode') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Totals & Bill Discount --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 bg-slate-50 p-2.5 rounded-lg border border-slate-200 text-sm">
                <div>
                    <div class="text-xs text-slate-500">{{ __('m15.sub_total') }}</div>
                    <div class="font-bold">Rs {{ money($this->totals['sub_total']) }}</div>
                </div>
                <div>
                    <label class="block text-xs text-slate-500">{{ __('m15.bill_discount') }}</label>
                    <input type="number" step="0.01" wire:model.live.debounce.200ms="billDiscount" class="w-full rounded border-slate-300 text-sm p-1 font-semibold" />
                </div>
                <div>
                    <div class="text-xs text-slate-500">{{ __('m15.gst') }}</div>
                    <div class="font-bold">Rs {{ money($this->totals['gst']) }}</div>
                </div>
                <div class="text-right">
                    <div class="text-xs text-slate-500">{{ __('m15.grand_total') }}</div>
                    <div class="text-xl font-extrabold text-emerald-700">Rs {{ money($this->totals['grand_total']) }}</div>
                </div>
            </div>

            {{-- Split Payment --}}
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-600">{{ __('m15.cash_paid') }}</label>
                    <input type="number" step="0.01" wire:model.live.debounce.150ms="cashPaid" class="w-full rounded-lg border-slate-300 text-sm font-bold" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600">{{ __('m15.upi_paid') }}</label>
                    <input type="number" step="0.01" wire:model.live.debounce.150ms="upiPaid" class="w-full rounded-lg border-slate-300 text-sm font-bold" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600">{{ __('m15.card_paid') }}</label>
                    <input type="number" step="0.01" wire:model.live.debounce.150ms="cardPaid" class="w-full rounded-lg border-slate-300 text-sm font-bold" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600">{{ __('m15.credit_amount') }}</label>
                    <input type="number" step="0.01" wire:model.live.debounce.150ms="creditAmount" class="w-full rounded-lg border-slate-300 text-sm font-bold" />
                </div>
                <button type="button" wire:click="fillExactCash" class="px-2 py-2 rounded-lg bg-slate-200 hover:bg-slate-300 text-xs font-bold text-slate-800">
                    Exact Cash
                </button>
            </div>

            @if ((float) $this->totals['change'] > 0)
                <div class="px-3.5 py-2 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 text-sm font-bold flex justify-between items-center">
                    <span>{{ __('m15.change_returned') }}</span>
                    <span class="tabular-nums text-base">Rs {{ money($this->totals['change']) }}</span>
                </div>
            @endif

            {{-- Return / Home Delivery Options --}}
            @if ($isReturn)
                <div>
                    <input type="text" wire:model="returnReason" placeholder="{{ __('m15.return_reason') }}" class="w-full rounded-xl border-rose-300 dark:border-rose-700 dark:bg-slate-800 dark:text-slate-100 text-sm" />
                </div>
            @endif

            <div class="border-t border-slate-200 dark:border-slate-800 pt-3">
                <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                    <input type="checkbox" wire:model.live="isHomeDelivery" class="rounded text-emerald-600 focus:ring-emerald-500" />
                    {{ __('m15.home_delivery') }}
                </label>
                @if ($isHomeDelivery)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mt-2.5">
                        <input type="text" wire:model="deliveryAddress" placeholder="{{ __('m15.delivery_address') }}" class="rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm" />
                        <input type="text" wire:model="deliveryBoyName" placeholder="{{ __('m15.delivery_boy') }}" class="rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm" />
                    </div>
                @endif
            </div>

            {{-- Action Buttons --}}
            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                <select wire:model="printFormat" class="rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm font-semibold">
                    <option value="80mm">80mm</option>
                    <option value="58mm">58mm</option>
                    <option value="gst">GST Invoice</option>
                </select>
                <button type="button" wire:click="checkout('active')" wire:loading.attr="disabled" class="flex-1 min-w-[160px] py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-base shadow-sm transition cursor-pointer disabled:opacity-60">
                    {{ __('m15.pay_and_print') }}
                </button>
                <button type="button" wire:click="checkout('held')" wire:loading.attr="disabled" class="py-3 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-sm shadow-xs transition cursor-pointer disabled:opacity-60">
                    {{ __('m15.hold_bill') }}
                </button>
                <button type="button" wire:click="newBill" class="py-3 px-4 rounded-xl bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 font-bold text-sm transition cursor-pointer">
                    {{ __('m15.new_bill') }}
                </button>
            </div>
        </div>
    </div>

    {{-- Shift Open / X-Z Report Modal --}}
    @if ($showShiftModal)
        <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" wire:click.self="$set('showShiftModal', false)">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-lg w-full p-5 shadow-2xl space-y-4">
                <div class="flex justify-between items-center border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">
                        {{ $shiftReport ? ($shiftReport['shift']->status === 'closed' ? __('m15.z_report') : __('m15.x_report')) : __('m15.open_shift') }}
                    </h2>
                    <button type="button" wire:click="$set('showShiftModal', false)" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 font-bold cursor-pointer">✕</button>
                </div>

                @error('shift')
                    <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">
                        {{ $message }}
                    </div>
                @enderror

                @if (! $shiftReport)
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('m15.opening_cash') }}</label>
                        <input type="number" step="0.01" wire:model="openingCash" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                    </div>
                    <button type="button" wire:click="openShift" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs transition cursor-pointer">
                        {{ __('m15.open_shift') }}
                    </button>
                @else
                    <div class="grid grid-cols-2 gap-2.5 text-sm bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 p-3.5 rounded-xl text-slate-700 dark:text-slate-200">
                        <div>Bills: <strong class="tabular-nums">{{ $shiftReport['bill_count'] }}</strong></div>
                        <div>Returns: <strong class="tabular-nums">{{ $shiftReport['return_count'] }}</strong></div>
                        <div>Net Sales: <strong class="tabular-nums">Rs {{ money($shiftReport['net_sales']) }}</strong></div>
                        <div>Cash Sales: <strong class="tabular-nums">Rs {{ money($shiftReport['cash_sales']) }}</strong></div>
                        <div>UPI Sales: <strong class="tabular-nums">Rs {{ money($shiftReport['upi_sales']) }}</strong></div>
                        <div>Card Sales: <strong class="tabular-nums">Rs {{ money($shiftReport['card_sales']) }}</strong></div>
                        <div>Credit Sales: <strong class="tabular-nums">Rs {{ money($shiftReport['credit_sales']) }}</strong></div>
                        <div>{{ __('m15.expected_cash') }}: <strong class="tabular-nums text-emerald-700 dark:text-emerald-400">Rs {{ money($shiftReport['expected_cash_in_drawer']) }}</strong></div>
                    </div>

                    @if ($shiftReport['shift']->status === 'open')
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">{{ __('m15.closing_cash_counted') }}</label>
                                <input type="number" step="0.01" wire:model="closingCashCounted" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">{{ __('m15.cash_handover_to') }}</label>
                                <input type="text" wire:model="cashHandoverTo" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm" />
                            </div>
                        </div>
                        <button type="button" wire:click="closeShift" class="w-full py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold shadow-xs transition cursor-pointer">
                            {{ __('m15.close_shift') }}
                        </button>
                    @else
                        <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 text-sm font-bold">
                            {{ __('m15.cash_variance') }}: Rs {{ money($shiftReport['cash_variance']) }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    @endif

    {{-- Held Bills Modal --}}
    @if ($showHeldModal)
        <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" wire:click.self="$set('showHeldModal', false)">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-3">
                <div class="flex justify-between items-center border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">{{ __('m15.recall_held') }}</h2>
                    <button type="button" wire:click="$set('showHeldModal', false)" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 font-bold cursor-pointer">✕</button>
                </div>
                <div class="divide-y divide-slate-100 dark:divide-slate-800 max-h-80 overflow-y-auto">
                    @forelse ($this->heldBills as $held)
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <div>
                                <div class="font-bold text-sm text-slate-900 dark:text-slate-100">{{ $held->bill_no }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400">{{ $held->customer?->display_name ?? $held->walk_in_name ?? __('m15.walk_in_customer') }} — Rs {{ money($held->total) }}</div>
                            </div>
                            <button type="button" wire:click="recallHeld({{ $held->id }})" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer">Recall</button>
                        </div>
                    @empty
                        <div class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                            No held bills right now.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
