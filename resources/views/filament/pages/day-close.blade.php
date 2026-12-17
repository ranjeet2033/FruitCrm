<x-filament-panels::page>
    <div class="space-y-6">
        <form wire:submit="closeDay" class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5 space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1.5">{{ __('m12.date') }}</label>
                    <input type="date" wire:model.live="closeDate" required
                           class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-base" />
                </div>

                <div class="rounded-xl bg-gray-50 dark:bg-gray-800 p-3">
                    <div class="text-xs font-bold uppercase text-gray-500">{{ __('m12.cash_book_balance') }}</div>
                    <div class="text-xl font-extrabold tabular-nums">Rs. {{ money($this->bookBalance) }}</div>
                </div>

                <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/30 p-3">
                    <div class="text-xs font-bold uppercase text-emerald-700">{{ __('m12.physical_cash') }}</div>
                    <div class="text-xl font-extrabold tabular-nums text-emerald-700">Rs. {{ money($this->physicalTotal) }}</div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border max-w-xl">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2">{{ __('m12.denomination') }}</th>
                            <th class="px-3 py-2">{{ __('m12.count') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('m12.amount') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach($counts as $denom => $qty)
                            <tr>
                                <td class="px-3 py-2 font-bold">Rs. {{ $denom }}</td>
                                <td class="px-3 py-2">
                                    <input type="number" min="0" wire:model.live="counts.{{ $denom }}"
                                           class="w-28 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 tabular-nums" />
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums font-semibold">
                                    Rs. {{ money(bcmul((string)$denom, (string)max(0, (int)$qty), 2)) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1.5">{{ __('m03.notes') }}</label>
                <input type="text" wire:model="notes" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
            </div>

            <div class="flex items-center justify-between">
                <div class="text-base font-bold">
                    {{ __('m12.cash_difference') }}:
                    <span class="{{ bccomp($this->physicalTotal, $this->bookBalance, 2) === 0 ? 'text-emerald-600' : 'text-amber-600' }}">
                        Rs. {{ money(bcsub($this->physicalTotal, $this->bookBalance, 2)) }}
                    </span>
                </div>

                <x-filament::button type="submit" color="danger" size="lg">
                    🔒 {{ __('m12.close_and_lock_day') }}
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
