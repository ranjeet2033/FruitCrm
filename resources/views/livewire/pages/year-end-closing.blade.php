<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m12.year_end_closing') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Carry Forward Balance Sheet Opening Balances, Transfer Net Profit/Loss & Lock Old Financial Year</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('accounts.statements') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition">{{ __('m12.financial_reports') }}</a>
            <a href="{{ route('modules.show', 'accounts') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition">← Accounts Hub</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
        {{-- Closing Form --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-5">
            <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 text-xs font-semibold leading-relaxed">
                {{ __('m12.year_end_desc') }}
            </div>

            @error('yearend')
                <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
            @enderror

            <form wire:submit="closeYear" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">{{ __('m12.closing_year') }} *</label>
                    <select wire:model.live="closingYearId" required class="w-full">
                        @forelse($this->openYears as $fy)
                            <option value="{{ $fy->id }}">{{ $fy->name }} ({{ dmy($fy->start_date) }} - {{ dmy($fy->end_date) }})</option>
                        @empty
                            <option value="">No open financial years</option>
                        @endforelse
                    </select>
                    @error('closingYearId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">{{ __('m12.new_fy_name') }} *</label>
                        <input type="text" wire:model="newFyName" required class="w-full" />
                        @error('newFyName') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">{{ __('m01.fy_start_date') }} *</label>
                        <input type="date" wire:model="newStartDate" required class="w-full" />
                        @error('newStartDate') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">{{ __('m01.fy_end_date') }} *</label>
                        <input type="date" wire:model="newEndDate" required class="w-full" />
                        @error('newEndDate') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="flex justify-end pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="submit"
                        wire:confirm="Run Year-End Closing and lock the selected financial year? This will carry forward all balance-sheet accounts to {{ $newFyName }}."
                        wire:loading.attr="disabled"
                        class="px-5 py-2.5 rounded-xl text-sm font-extrabold shadow-xs transition bg-rose-600 hover:bg-rose-700 text-white cursor-pointer disabled:opacity-60">
                        🔒 {{ __('m12.run_year_end_closing') }}
                    </button>
                </div>
            </form>
        </div>

        {{-- Financial Years Overview --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-4">
            <h3 class="font-extrabold text-slate-900 dark:text-slate-100">Financial Years</h3>
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="p-3">Year</th>
                            <th class="p-3">Period</th>
                            <th class="p-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($this->allYears as $fy)
                            <tr>
                                <td class="p-3 font-bold">
                                    {{ $fy->name }}
                                    @if($fy->is_current)
                                        <span class="ml-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 text-[11px] font-bold">Current</span>
                                    @endif
                                </td>
                                <td class="p-3 text-xs text-slate-600 dark:text-slate-300">{{ dmy($fy->start_date) }} → {{ dmy($fy->end_date) }}</td>
                                <td class="p-3">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $fy->is_locked ? 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300' : 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300' }}">
                                        {{ $fy->is_locked ? 'Locked' : 'Open' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="p-6 text-center text-slate-400">No financial years found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
