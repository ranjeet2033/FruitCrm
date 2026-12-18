<div class="space-y-5">
    <div
        x-data="{
            handleKey(e) {
                if (e.key === 'F2') { e.preventDefault(); $wire.saveVoucher(); }
            }
        }"
        @keydown.window="handleKey($event)"
        class="space-y-6"
    >
        <form wire:submit="saveVoucher" class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1.5">{{ __('m12.voucher_type') }}</label>
                    <select wire:model.live="type" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-base">
                        @foreach($this->manualTypes as $vt)
                            <option value="{{ $vt->value }}">{{ $vt->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-1.5">{{ __('m12.date') }}</label>
                    <input type="date" wire:model="date" required
                           class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-base" />
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-1.5">{{ __('m12.narration') }}</label>
                    <input type="text" wire:model="narration" placeholder="{{ __('m12.narration_placeholder') }}"
                           class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-base" />
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2">{{ __('m12.account') }} *</th>
                            <th class="px-3 py-2">{{ __('m03.parties') }}</th>
                            <th class="px-3 py-2">{{ __('m12.bill_ref') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('m12.debit') }} (Rs.)</th>
                            <th class="px-3 py-2 text-right">{{ __('m12.credit') }} (Rs.)</th>
                            <th class="px-3 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach($lines as $index => $line)
                            <tr>
                                <td class="px-2 py-2 min-w-[220px]">
                                    <select wire:model="lines.{{ $index }}.account_id" required
                                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                                        <option value="">{{ __('components.select_option') }}</option>
                                        @foreach($this->accounts as $acct)
                                            <option value="{{ $acct->id }}">{{ $acct->name }} {{ $acct->code ? "({$acct->code})" : '' }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-2 py-2 min-w-[180px]">
                                    <select wire:model="lines.{{ $index }}.party_id"
                                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                                        <option value="">-</option>
                                        @foreach($this->parties as $p)
                                            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->code }})</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-2 py-2">
                                    <input type="text" wire:model="lines.{{ $index }}.bill_no" placeholder="Bill #"
                                           class="w-28 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                                </td>
                                <td class="px-2 py-2">
                                    <input type="number" step="0.01" min="0" wire:model.live="lines.{{ $index }}.debit"
                                           class="w-32 text-right tabular-nums rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm font-semibold" />
                                </td>
                                <td class="px-2 py-2">
                                    <input type="number" step="0.01" min="0" wire:model.live="lines.{{ $index }}.credit"
                                           class="w-32 text-right tabular-nums rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm font-semibold" />
                                </td>
                                <td class="px-2 py-2 text-center">
                                    @if(count($lines) > 2)
                                        <button type="button" wire:click="removeLine({{ $index }})" class="text-rose-600 font-bold">✕</button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 dark:bg-gray-800 font-bold">
                        <tr>
                            <td colspan="3" class="px-3 py-2 text-right">{{ __('m12.total') }}:</td>
                            <td class="px-3 py-2 text-right tabular-nums">Rs. {{ money($this->totalDebit) }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">Rs. {{ money($this->totalCredit) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="button" wire:click="addLine" class="px-4 py-2 rounded-xl text-sm font-bold shadow-xs transition border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50">+ {{ __('m12.add_line') }}</button>

                <div class="flex items-center gap-4">
                    @if(bccomp($this->totalDebit, $this->totalCredit, 2) !== 0)
                        <span class="text-sm font-bold text-rose-600">
                            {{ __('m12.diff_warning', ['diff' => money(abs((float)$this->totalDebit - (float)$this->totalCredit))]) }}
                        </span>
                    @elseif((float)$this->totalDebit > 0)
                        <span class="text-sm font-bold text-emerald-600">✓ {{ __('m12.balanced') }}</span>
                    @endif

                    <button type="submit" class="px-4 py-2 rounded-xl text-sm font-bold shadow-xs transition bg-emerald-600 hover:bg-emerald-700 text-white">✓ {{ __('m12.post_voucher') }} (F2)</button>
                </div>
            </div>
        </form>
    </div>
</div>
