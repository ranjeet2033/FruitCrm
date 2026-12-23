<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m09_m25.customer_billing') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Daily Consolidated Bills, Customer Statements, Credit/Debit Notes & Voucher Prints</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('sales.pos') }}" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold transition">
                {{ __('menu.items.quick_sale') }}
            </a>
            <a href="{{ route('collection.receipt') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition">
                {{ __('menu.items.fast_receipt') }}
            </a>
        </div>
    </div>

    {{-- Customer & Date Filter --}}
    <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">{{ __('m06.customer') }}</label>
                <select wire:model.live="customerId" class="w-full">
                    <option value="">-- {{ __('m06.customer') }} --</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->code }} - {{ $c->localizedName() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">From Date</label>
                <input type="date" wire:model.live="fromDate" class="w-full">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">To / Bill Date</label>
                <input type="date" wire:model.live="toDate" class="w-full">
            </div>
        </div>

        @if($customerId)
            <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                <a href="{{ route('billing.daily', ['customer' => $customerId, 'date' => $toDate, 'format' => 'a5']) }}" target="_blank" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition">
                    🖨 {{ __('m09_m25.daily_consolidated') }} (Print)
                </a>
                <a href="{{ route('billing.daily', ['customer' => $customerId, 'date' => $toDate, 'format' => 'pdf']) }}" target="_blank" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition">
                    📄 {{ __('m09_m25.daily_consolidated') }} (PDF)
                </a>
                <a href="{{ route('billing.statement', ['customer' => $customerId, 'format' => 'html', 'from' => $fromDate, 'to' => $toDate]) }}" target="_blank" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-xs transition">
                    📋 {{ __('m09_m25.customer_statement') }}
                </a>
                <a href="{{ route('billing.statement', ['customer' => $customerId, 'format' => 'pdf', 'from' => $fromDate, 'to' => $toDate]) }}" target="_blank" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition">
                    📄 Statement PDF
                </a>
                <button type="button" wire:click="exportStatementCsv" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold transition cursor-pointer">
                    ⬇ Export CSV
                </button>
                @if($stmtData)
                    <a href="{{ $stmtData['whatsapp_url'] }}" target="_blank" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold transition">
                        💬 WhatsApp
                    </a>
                @endif
            </div>
        @endif
    </div>

    {{-- Live Customer Statement Preview --}}
    @if($customerId && $stmtData)
        @php
            $rep = $stmtData['report'];
            $openDrCr = is_object($rep['opening_dr_cr']) ? $rep['opening_dr_cr']->value : ($rep['opening_dr_cr'] ?? 'dr');
            $closeDrCr = is_object($rep['closing_dr_cr']) ? $rep['closing_dr_cr']->value : ($rep['closing_dr_cr'] ?? 'dr');
            $crateTotal = number_format((float) ($stmtData['crate_balance'] ?? 0), 0);
        @endphp
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <div class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Opening Balance</div>
                    <div class="text-lg font-extrabold tabular-nums text-slate-900 dark:text-slate-100 mt-0.5">
                        Rs. {{ money($rep['opening_balance']) }} <span class="text-xs uppercase">{{ $openDrCr }}</span>
                    </div>
                </div>
                <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800">
                    <div class="text-xs font-bold uppercase text-emerald-700 dark:text-emerald-300">Closing Balance</div>
                    <div class="text-lg font-extrabold tabular-nums text-emerald-900 dark:text-emerald-200 mt-0.5">
                        Rs. {{ money($rep['closing_balance']) }} <span class="text-xs uppercase">{{ $closeDrCr }}</span>
                    </div>
                </div>
                <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800">
                    <div class="text-xs font-bold uppercase text-amber-700 dark:text-amber-300">Crates Held</div>
                    <div class="text-lg font-extrabold tabular-nums text-amber-900 dark:text-amber-200 mt-0.5">
                        {{ $crateTotal }}
                    </div>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <div class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Statement Entries</div>
                    <div class="text-lg font-extrabold tabular-nums text-slate-900 dark:text-slate-100 mt-0.5">
                        {{ count($rep['entries'] ?? []) }}
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl max-h-96 overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500 sticky top-0">
                        <tr>
                            <th class="p-3 text-left">Date</th>
                            <th class="p-3 text-left">Voucher No.</th>
                            <th class="p-3 text-left">Narration</th>
                            <th class="p-3 text-right">Debit (Rs.)</th>
                            <th class="p-3 text-right">Credit (Rs.)</th>
                            <th class="p-3 text-right">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr class="bg-slate-50/70 dark:bg-slate-800/40 font-semibold">
                            <td class="p-3">{{ dmy($fromDate) }}</td>
                            <td class="p-3 font-mono text-xs">—</td>
                            <td class="p-3">Opening Balance</td>
                            <td class="p-3 text-right tabular-nums">—</td>
                            <td class="p-3 text-right tabular-nums">—</td>
                            <td class="p-3 text-right tabular-nums font-bold">Rs. {{ money($rep['opening_balance']) }} {{ strtoupper($openDrCr) }}</td>
                        </tr>
                        @forelse($rep['entries'] ?? [] as $row)
                            @php $rowDrCr = is_object($row['dr_cr'] ?? null) ? $row['dr_cr']->value : ($row['dr_cr'] ?? 'dr'); @endphp
                            <tr>
                                <td class="p-3">{{ dmy($row['date']) }}</td>
                                <td class="p-3 font-mono text-xs font-bold">{{ $row['voucher_no'] ?? '—' }}</td>
                                <td class="p-3 text-slate-600 dark:text-slate-300">{{ $row['narration'] ?? '—' }}</td>
                                <td class="p-3 text-right tabular-nums text-rose-700 dark:text-rose-400">{{ (float) ($row['debit'] ?? 0) > 0 ? money($row['debit']) : '—' }}</td>
                                <td class="p-3 text-right tabular-nums text-emerald-700 dark:text-emerald-400">{{ (float) ($row['credit'] ?? 0) > 0 ? money($row['credit']) : '—' }}</td>
                                <td class="p-3 text-right tabular-nums font-bold">Rs. {{ money($row['balance'] ?? 0) }} {{ strtoupper($rowDrCr) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-slate-400">No transactions in selected date range</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Credit / Debit Note Form --}}
    @if($customerId)
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h3 class="font-extrabold text-slate-900 dark:text-slate-100">{{ __('m09_m25.credit_debit_note') }}</h3>
            @error('note')
                <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
            @enderror
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Note Date *</label>
                    <input type="date" wire:model="date" class="w-full">
                    @error('date') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Note Type</label>
                    <select wire:model="noteType" class="w-full">
                        <option value="credit_note">Credit Note (Sale Return / Discount)</option>
                        <option value="debit_note">Debit Note (Correction / Charge)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Amount (Rs.) *</label>
                    <input type="number" min="0.01" step="0.01" wire:model="noteAmount" placeholder="Amount Rs." class="w-full text-right tabular-nums">
                    @error('noteAmount') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Reason / Narration</label>
                    <input type="text" wire:model="noteNarration" placeholder="Reason / Narration" class="w-full">
                </div>
                <button type="button" wire:click="postNote" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs transition cursor-pointer disabled:opacity-60">
                    {{ __('app.save') }}
                </button>
            </div>
        </div>
    @endif

    {{-- Recent Vouchers --}}
    <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-extrabold text-slate-900 dark:text-slate-100">
                Recent Vouchers {{ $customerId ? '(Selected Customer)' : '(All Customers)' }}
            </h3>
            <div class="flex flex-wrap items-center gap-2">
                <input type="search" wire:model.live.debounce.200ms="voucherSearch" placeholder="Search voucher no. or narration..." class="w-60 text-sm">
                <select wire:model.live="voucherTypeFilter" class="text-sm">
                    <option value="">All Types</option>
                    @foreach(\App\Enums\VoucherType::cases() as $vt)
                        <option value="{{ $vt->value }}">{{ $vt->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="p-3 text-left">Voucher No.</th>
                        <th class="p-3 text-left">Type</th>
                        <th class="p-3 text-left">Date</th>
                        <th class="p-3 text-left">Narration</th>
                        <th class="p-3 text-right">Amount</th>
                        <th class="p-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($recentVouchers as $v)
                        <tr>
                            <td class="p-3 font-mono text-xs font-bold">{{ $v->voucher_no }}</td>
                            <td class="p-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold">{{ $v->type?->label() }}</span></td>
                            <td class="p-3">{{ dmy($v->date) }}</td>
                            <td class="p-3 text-slate-600 dark:text-slate-300">{{ $v->narration ?: '—' }}</td>
                            <td class="p-3 text-right tabular-nums font-bold">Rs. {{ money($v->total_debit) }}</td>
                            <td class="p-3 text-right space-x-2">
                                <a href="{{ route('billing.voucher', ['voucher' => $v, 'format' => 'a5']) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-900 text-xs font-bold transition">Print</a>
                                <a href="{{ route('billing.voucher', ['voucher' => $v, 'format' => 'pdf']) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold transition">PDF</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-6 text-center text-slate-400">No vouchers found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $recentVouchers->links() }}</div>
    </div>
</div>
