<div
    x-data="{
        handleKey(e) {
            if (e.key === 'F2') { e.preventDefault(); $wire.saveVoucher(); }
        }
    }"
    @keydown.window="handleKey($event)"
    class="space-y-5 text-[15px]"
>
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m12.voucher_entry') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Receipt, Payment, Journal, Contra, Debit/Credit Notes (F2 to Post)</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('accounts.ledger') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition">{{ __('m12.ledger_and_party_statement') }}</a>
            <a href="{{ route('accounts.day-book') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition">{{ __('m12.day_cash_bank_book') }}</a>
            <a href="{{ route('modules.show', 'accounts') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition">← Accounts Hub</a>
        </div>
    </div>

    {{-- Voucher Entry Form --}}
    <form wire:submit="saveVoucher" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs space-y-5">
        @error('voucher')
            <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
        @enderror

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">{{ __('m12.voucher_type') }}</label>
                <select wire:model.live="type" class="w-full">
                    @foreach($this->manualTypes as $vt)
                        <option value="{{ $vt->value }}">{{ $vt->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">{{ __('m12.date') }}</label>
                <input type="date" wire:model="date" required class="w-full" />
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">{{ __('m12.narration') }}</label>
                <input type="text" wire:model="narration" placeholder="{{ __('m12.narration_placeholder') }}" class="w-full" />
            </div>
        </div>

        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-3 py-2.5">{{ __('m12.account') }} *</th>
                        <th class="px-3 py-2.5">{{ __('m03.parties') }}</th>
                        <th class="px-3 py-2.5">{{ __('m12.bill_ref') }}</th>
                        <th class="px-3 py-2.5 text-right">{{ __('m12.debit') }} (Rs.)</th>
                        <th class="px-3 py-2.5 text-right">{{ __('m12.credit') }} (Rs.)</th>
                        <th class="px-3 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($lines as $index => $line)
                        <tr>
                            <td class="px-2 py-2 min-w-[220px]">
                                <select wire:model="lines.{{ $index }}.account_id" required class="w-full text-sm">
                                    <option value="">{{ __('components.select_option') }}</option>
                                    @foreach($this->accounts as $acct)
                                        <option value="{{ $acct->id }}">{{ $acct->name }} {{ $acct->code ? "({$acct->code})" : '' }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-2 py-2 min-w-[180px]">
                                <select wire:model="lines.{{ $index }}.party_id" class="w-full text-sm">
                                    <option value="">-</option>
                                    @foreach($this->parties as $p)
                                        <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->code }})</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-2 py-2">
                                <input type="text" wire:model="lines.{{ $index }}.bill_no" placeholder="Bill #" class="w-28 text-sm" />
                            </td>
                            <td class="px-2 py-2">
                                <input type="number" step="0.01" min="0" wire:model.live="lines.{{ $index }}.debit" class="w-32 text-right tabular-nums text-sm font-semibold" />
                            </td>
                            <td class="px-2 py-2">
                                <input type="number" step="0.01" min="0" wire:model.live="lines.{{ $index }}.credit" class="w-32 text-right tabular-nums text-sm font-semibold" />
                            </td>
                            <td class="px-2 py-2 text-center">
                                @if(count($lines) > 2)
                                    <button type="button" wire:click="removeLine({{ $index }})" class="text-rose-600 hover:text-rose-800 font-bold cursor-pointer">✕</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50 dark:bg-slate-800 font-extrabold border-t-2 border-slate-200 dark:border-slate-700">
                    <tr>
                        <td colspan="3" class="px-3 py-2.5 text-right text-xs uppercase text-slate-500">{{ __('m12.total') }}:</td>
                        <td class="px-3 py-2.5 text-right tabular-nums">Rs. {{ money($this->totalDebit) }}</td>
                        <td class="px-3 py-2.5 text-right tabular-nums">Rs. {{ money($this->totalCredit) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <button type="button" wire:click="addLine" class="px-4 py-2 rounded-xl text-sm font-bold shadow-xs transition border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 cursor-pointer">+ {{ __('m12.add_line') }}</button>

            <div class="flex flex-wrap items-center gap-4">
                @if(bccomp($this->totalDebit, $this->totalCredit, 2) !== 0)
                    <span class="text-sm font-bold text-rose-600">
                        {{ __('m12.diff_warning', ['diff' => money(abs((float)$this->totalDebit - (float)$this->totalCredit))]) }}
                    </span>
                @elseif((float)$this->totalDebit > 0)
                    <span class="text-sm font-bold text-emerald-600">✓ {{ __('m12.balanced') }}</span>
                @endif

                <button type="submit" wire:loading.attr="disabled" class="px-5 py-2.5 rounded-xl text-sm font-extrabold shadow-xs transition bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer disabled:opacity-60">✓ {{ __('m12.post_voucher') }} (F2)</button>
            </div>
        </div>
    </form>

    {{-- Recent Vouchers Register --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-extrabold text-slate-900 dark:text-slate-100">Posted Vouchers</h3>
            <div class="flex flex-wrap gap-2">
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
                <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="p-3">Voucher No.</th>
                        <th class="p-3">Type</th>
                        <th class="p-3">Date</th>
                        <th class="p-3">Narration</th>
                        <th class="p-3 text-right">Amount</th>
                        <th class="p-3">Status</th>
                        <th class="p-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($recentVouchers as $v)
                        @php $isCancelled = $v->status === \App\Enums\VoucherStatus::CANCELLED; @endphp
                        <tr>
                            <td class="p-3 font-mono text-xs font-bold">{{ $v->voucher_no }}</td>
                            <td class="p-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold">{{ $v->type?->label() }}</span></td>
                            <td class="p-3">{{ dmy($v->date) }}</td>
                            <td class="p-3 text-slate-600 dark:text-slate-300">{{ $v->narration ?: '—' }}</td>
                            <td class="p-3 text-right tabular-nums font-bold">Rs. {{ money($v->total_debit) }}</td>
                            <td class="p-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $isCancelled ? 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' }}">
                                    {{ $v->status?->label() }}
                                </span>
                            </td>
                            <td class="p-3 text-right space-x-1 whitespace-nowrap text-xs">
                                <a href="{{ route('billing.voucher', ['voucher' => $v, 'format' => 'a5']) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-900 font-bold">Print</a>
                                <a href="{{ route('billing.voucher', ['voucher' => $v, 'format' => 'pdf']) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 font-bold">PDF</a>
                                @if(! $isCancelled && ! $v->reversal_of_id)
                                    <button type="button" wire:click="cancelVoucher({{ $v->id }})" wire:confirm="Cancel voucher {{ $v->voucher_no }} and post a reversal?" class="px-2.5 py-1 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-900 font-bold cursor-pointer">
                                        Cancel
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-6 text-center text-slate-400">No vouchers found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $recentVouchers->links() }}</div>
    </div>
</div>
