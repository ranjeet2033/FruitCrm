<div class="space-y-4 text-[15px]">
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-white">{{ __('m04.challan_register') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('m04.module_title') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                wire:click="exportCsv"
                class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 font-semibold hover:bg-slate-50 dark:hover:bg-slate-800"
            >
                {{ __('m04.export_csv') }}
            </button>
            @can('create', \App\Models\Challan::class)
                <a
                    href="{{ route('inward.challans.create') }}"
                    class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white font-extrabold hover:bg-emerald-700 shadow-sm"
                >
                    + {{ __('m04.challan_entry') }}
                </a>
            @endcan
        </div>
    </div>

    @if($errorBanner)
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 font-semibold">
            {{ $errorBanner }}
        </div>
    @endif

    {{-- Filters --}}
    <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <div class="lg:col-span-2">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('m04.filter_search') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-[15px] py-2">
        </div>
        <div>
            <input type="date" wire:model.live="fromDate" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-[15px] py-2">
        </div>
        <div>
            <input type="date" wire:model.live="toDate" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-[15px] py-2">
        </div>
        <div>
            <select wire:model.live="vehicleId" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-[15px] py-2">
                <option value="">{{ __('m04.filter_vehicle') }}</option>
                @foreach($this->vehicles as $v)
                    <option value="{{ $v->id }}">{{ $v->number }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <select wire:model.live="status" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-[15px] py-2">
                <option value="">{{ __('m04.filter_status') }}</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Register Table --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-slate-100 dark:bg-slate-800 text-left text-xs uppercase text-slate-600 dark:text-slate-300">
                    <th class="p-3">{{ __('m04.challan_no') }}</th>
                    <th class="p-3">{{ __('m04.date') }}</th>
                    <th class="p-3">{{ __('m04.vehicle') }}</th>
                    <th class="p-3">{{ __('m04.supplier') }}</th>
                    <th class="p-3 text-right">{{ __('m04.total_crates') }}</th>
                    <th class="p-3 text-right">{{ __('m04.total_net_weight') }}</th>
                    <th class="p-3">{{ __('app.status') }}</th>
                    <th class="p-3 text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                @forelse($challans as $challan)
                    @php
                        $supplierNames = $challan->lines->map(fn ($l) => $l->supplier?->localizedName())->filter()->unique()->implode(', ');
                    @endphp
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                        <td class="p-3 font-extrabold text-emerald-700 dark:text-emerald-400">
                            {{ $challan->challan_no }}
                            <div class="text-xs text-slate-500 font-normal">{{ $challan->lots->count() }} {{ __('m04.lot') }}</div>
                        </td>
                        <td class="p-3">{{ dmy($challan->date) }}</td>
                        <td class="p-3">
                            <div class="font-semibold">{{ $challan->vehicle?->number ?? '-' }}</div>
                            <div class="text-xs text-slate-500">{{ $challan->driver_name }} @if($challan->source_place) • {{ $challan->source_place }} @endif</div>
                        </td>
                        <td class="p-3 max-w-xs truncate">{{ $supplierNames ?: '-' }}</td>
                        <td class="p-3 text-right font-bold">{{ number_format((float) $challan->total_crates, 0) }}</td>
                        <td class="p-3 text-right font-extrabold">{{ weight($challan->total_net_weight) }} kg</td>
                        <td class="p-3">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold uppercase {{ $challan->status === \App\Enums\ChallanStatus::CONFIRMED ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $challan->status?->label() }}
                            </span>
                        </td>
                        <td class="p-3 text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('inward.challans.print', ['challan' => $challan, 'format' => 'a5']) }}" target="_blank" class="text-slate-700 dark:text-slate-300 font-semibold hover:underline">A5</a>
                            <a href="{{ route('inward.challans.print', ['challan' => $challan, 'format' => '80mm']) }}" target="_blank" class="text-slate-700 dark:text-slate-300 font-semibold hover:underline">80mm</a>
                            @can('update', $challan)
                                <a href="{{ route('inward.challans.edit', $challan) }}" class="text-emerald-700 dark:text-emerald-400 font-bold hover:underline">{{ __('app.edit') }}</a>
                            @endcan
                            @can('delete', $challan)
                                <button
                                    type="button"
                                    wire:click="deleteChallan({{ $challan->id }})"
                                    wire:confirm="Delete challan {{ $challan->challan_no }}?"
                                    class="text-rose-600 font-bold hover:underline"
                                >
                                    {{ __('app.delete') }}
                                </button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="p-8 text-center text-slate-500">
                            {{ __('m04.no_challans_found') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $challans->links() }}
    </div>
</div>
