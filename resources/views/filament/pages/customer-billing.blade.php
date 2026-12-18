<x-filament-panels::page>
    <div class="space-y-6 text-[15px]">
        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold mb-1">{{ __('m06.customer') }}</label>
                    <select wire:model.live="customerId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        <option value="">-- {{ __('m06.customer') }} --</option>
                        @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->code }} - {{ $c->localizedName() }}</option>@endforeach
                    </select>
                </div>
                <div><label class="block text-xs font-bold mb-1">From</label><input type="date" wire:model.live="fromDate" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                <div><label class="block text-xs font-bold mb-1">To / Date</label><input type="date" wire:model.live="toDate" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
            </div>

            @if($customerId)
                <div class="flex flex-wrap gap-2 pt-2">
                    <a href="{{ route('billing.daily', ['customer' => $customerId, 'date' => $toDate, 'format' => 'a5']) }}" target="_blank" class="px-3.5 py-2 rounded-lg bg-primary-600 text-white text-xs font-bold">{{ __('m09_m25.daily_consolidated') }} (Print)</a>
                    <a href="{{ route('billing.daily', ['customer' => $customerId, 'date' => $toDate, 'format' => 'pdf']) }}" target="_blank" class="px-3.5 py-2 rounded-lg bg-gray-800 text-white text-xs font-bold">{{ __('m09_m25.daily_consolidated') }} (PDF)</a>
                    <a href="{{ route('billing.statement', ['customer' => $customerId, 'format' => 'html', 'from' => $fromDate, 'to' => $toDate]) }}" target="_blank" class="px-3.5 py-2 rounded-lg bg-primary-600 text-white text-xs font-bold">{{ __('m09_m25.customer_statement') }}</a>
                    <a href="{{ route('billing.statement', ['customer' => $customerId, 'format' => 'pdf', 'from' => $fromDate, 'to' => $toDate]) }}" target="_blank" class="px-3.5 py-2 rounded-lg bg-gray-800 text-white text-xs font-bold">Statement PDF</a>
                    @if($stmtData)
                        <a href="{{ $stmtData['whatsapp_url'] }}" target="_blank" class="px-3.5 py-2 rounded-lg bg-emerald-600 text-white text-xs font-bold">WhatsApp</a>
                    @endif
                </div>
            @endif
        </div>

        @if($customerId)
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
                <h3 class="font-bold">{{ __('m09_m25.credit_debit_note') }}</h3>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <select wire:model="noteType" class="rounded-lg border-gray-300 dark:bg-gray-800">
                        <option value="credit_note">Credit Note (Sale Return / Discount)</option>
                        <option value="debit_note">Debit Note (Correction / Charge)</option>
                    </select>
                    <input type="number" step="0.01" wire:model="noteAmount" placeholder="Amount Rs." class="rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                    <input type="text" wire:model="noteNarration" placeholder="Reason / Narration" class="rounded-lg border-gray-300 dark:bg-gray-800">
                    <button type="button" wire:click="postNote" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">{{ __('app.save') }}</button>
                </div>
            </div>
        @endif

        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800">
            <h3 class="font-bold mb-2">Recent Vouchers (Receipt / Payment / Notes)</h3>
            <div class="space-y-1 text-sm">
                @foreach($recentVouchers as $v)
                    <div class="flex justify-between border-t py-1.5">
                        <span><strong>{{ $v->voucher_no }}</strong> ({{ $v->type?->label() }}) — {{ dmy($v->date) }} — Rs. {{ money($v->total_debit) }}</span>
                        <span class="space-x-2">
                            <a href="{{ route('billing.voucher', ['voucher' => $v, 'format' => 'a5']) }}" target="_blank" class="text-primary-600 font-bold underline">Print</a>
                            <a href="{{ route('billing.voucher', ['voucher' => $v, 'format' => 'pdf']) }}" target="_blank" class="font-bold underline">PDF</a>
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-filament-panels::page>
