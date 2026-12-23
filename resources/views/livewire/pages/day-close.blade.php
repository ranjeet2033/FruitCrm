<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m12.day_close') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Cash Denomination Count, Book vs Physical Comparison & Date Lock</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('accounts.day-book', ['book' => 'cash']) }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition">{{ __('m12.cash_book') }}</a>
            <a href="{{ route('modules.show', 'accounts') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition">← Accounts Hub</a>
        </div>
    </div>

    {{-- Day Close Form --}}
    <form wire:submit="closeDay" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs space-y-5">
        @error('dayclose')
            <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
        @enderror

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">{{ __('m12.date') }} *</label>
                <input type="date" wire:model.live="closeDate" required class="w-full" />
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">Cash Account *</label>
                <select wire:model.live="cashAccountId" class="w-full">
                    @foreach($cashAccounts as $ca)
                        <option value="{{ $ca->id }}">{{ $ca->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 p-3.5">
                <div class="text-xs font-bold uppercase text-slate-500">{{ __('m12.cash_book_balance') }}</div>
                <div class="text-xl font-extrabold tabular-nums text-slate-900 dark:text-slate-100 mt-0.5">Rs. {{ money($this->bookBalance) }}</div>
            </div>

            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 p-3.5">
                <div class="text-xs font-bold uppercase text-emerald-700 dark:text-emerald-300">{{ __('m12.physical_cash') }}</div>
                <div class="text-xl font-extrabold tabular-nums text-emerald-700 dark:text-emerald-300 mt-0.5">Rs. {{ money($this->physicalTotal) }}</div>
            </div>
        </div>

        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl max-w-2xl">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5">{{ __('m12.denomination') }}</th>
                        <th class="px-4 py-2.5">{{ __('m12.count') }}</th>
                        <th class="px-4 py-2.5 text-right">{{ __('m12.amount') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($counts as $denom => $qty)
                        <tr>
                            <td class="px-4 py-2 font-bold">Rs. {{ $denom }}</td>
                            <td class="px-4 py-2">
                                <input type="number" min="0" wire:model.live="counts.{{ $denom }}" class="w-28 tabular-nums text-right" />
                            </td>
                            <td class="px-4 py-2 text-right tabular-nums font-semibold">
                                Rs. {{ money(bcmul((string)$denom, (string)max(0, (int)$qty), 2)) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50 dark:bg-slate-800 font-extrabold border-t-2 border-slate-200 dark:border-slate-700">
                    <tr>
                        <td colspan="2" class="px-4 py-2.5 text-right text-xs uppercase text-slate-500">{{ __('m12.physical_cash') }}</td>
                        <td class="px-4 py-2.5 text-right tabular-nums">Rs. {{ money($this->physicalTotal) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">{{ __('m03.notes') }}</label>
            <input type="text" wire:model="notes" placeholder="Optional closing notes..." class="w-full" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
            <div class="text-base font-extrabold">
                {{ __('m12.cash_difference') }}:
                <span class="tabular-nums {{ bccomp($this->physicalTotal, $this->bookBalance, 2) === 0 ? 'text-emerald-600' : 'text-amber-600' }}">
                    Rs. {{ money(bcsub($this->physicalTotal, $this->bookBalance, 2)) }}
                </span>
            </div>

            <button type="submit" wire:confirm="Close and lock entries up to {{ dmy($closeDate) }}?" wire:loading.attr="disabled" class="px-5 py-2.5 rounded-xl text-sm font-extrabold shadow-xs transition bg-rose-600 hover:bg-rose-700 text-white cursor-pointer disabled:opacity-60">🔒 {{ __('m12.close_and_lock_day') }}</button>
        </div>
    </form>

    {{-- Recent Day Closes --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs space-y-4">
        <h3 class="font-extrabold text-slate-900 dark:text-slate-100">Day Close History</h3>
        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="p-3">Date</th>
                        <th class="p-3">Cash Account</th>
                        <th class="p-3 text-right">Book Balance</th>
                        <th class="p-3 text-right">Physical Cash</th>
                        <th class="p-3 text-right">Difference</th>
                        <th class="p-3">Notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($recentCloses as $dc)
                        <tr>
                            <td class="p-3 font-bold">{{ dmy($dc->close_date) }}</td>
                            <td class="p-3">{{ $dc->cashAccount?->name ?? 'Cash' }}</td>
                            <td class="p-3 text-right tabular-nums">Rs. {{ money($dc->book_balance) }}</td>
                            <td class="p-3 text-right tabular-nums font-bold">Rs. {{ money($dc->physical_cash) }}</td>
                            <td class="p-3 text-right tabular-nums font-bold {{ (float) $dc->difference === 0.0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-600' }}">Rs. {{ money($dc->difference) }}</td>
                            <td class="p-3 text-slate-500 dark:text-slate-400">{{ $dc->notes ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-6 text-center text-slate-400">No day closes recorded yet</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $recentCloses->links() }}</div>
    </div>
</div>
