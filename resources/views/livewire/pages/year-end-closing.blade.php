<div class="space-y-5">
    <div class="max-w-2xl bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6 space-y-5">
        <p class="text-sm text-gray-600 dark:text-gray-300">
            {{ __('m12.year_end_desc') }}
        </p>

        <form wire:submit="closeYear" class="space-y-4">
            <div>
                <label class="block text-sm font-semibold mb-1.5">{{ __('m12.closing_year') }}</label>
                <select wire:model="closingYearId" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                    @foreach($this->openYears as $fy)
                        <option value="{{ $fy->id }}">{{ $fy->name }} ({{ dmy($fy->start_date) }} - {{ dmy($fy->end_date) }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1.5">{{ __('m12.new_fy_name') }}</label>
                    <input type="text" wire:model="newFyName" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">{{ __('m01.fy_start_date') }}</label>
                    <input type="date" wire:model="newStartDate" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">{{ __('m01.fy_end_date') }}</label>
                    <input type="date" wire:model="newEndDate" required class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="px-4 py-2 rounded-xl text-sm font-bold shadow-xs transition bg-emerald-600 hover:bg-emerald-700 text-white">{{ __('m12.run_year_end_closing') }}</button>
            </div>
        </form>
    </div>
</div>
