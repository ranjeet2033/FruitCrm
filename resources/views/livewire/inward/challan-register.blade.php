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
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-4">
        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
        <table class="w-full text-sm">
            <thead>
                <tr>
                    <th class="text-left">{{ __('m04.challan_no') }}</th>
                    <th class="text-left">{{ __('m04.date') }}</th>
                    <th class="text-left">{{ __('m04.vehicle') }}</th>
                    <th class="text-left">{{ __('m04.supplier') }}</th>
                    <th class="text-right">{{ __('m04.total_crates') }}</th>
                    <th class="text-right">{{ __('m04.total_net_weight') }}</th>
                    <th class="text-left">{{ __('app.status') }}</th>
                    <th class="text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($challans as $challan)
                    @php
                        $supplierNames = $challan->lines->map(fn ($l) => $l->supplier?->localizedName())->filter()->unique()->implode(', ');
                    @endphp
                    <tr>
                        <td class="whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-mono text-xs font-bold border border-emerald-200 dark:border-emerald-800">
                                {{ $challan->challan_no }}
                            </span>
                            <div class="text-[11px] text-slate-500 mt-0.5">{{ $challan->lots->count() }} {{ __('m04.lot') }}</div>
                        </td>
                        <td class="whitespace-nowrap tabular-nums">{{ dmy($challan->date) }}</td>
                        <td>
                            <div class="font-bold text-slate-900 dark:text-white">{{ $challan->vehicle?->number ?? '-' }}</div>
                            <div class="text-xs text-slate-500">{{ $challan->driver_name }} @if($challan->source_place) • {{ $challan->source_place }} @endif</div>
                        </td>
                        <td class="max-w-xs truncate">{{ $supplierNames ?: '-' }}</td>
                        <td class="text-right font-bold tabular-nums whitespace-nowrap">{{ number_format((float) $challan->total_crates, 0) }}</td>
                        <td class="text-right font-extrabold tabular-nums whitespace-nowrap">{{ weight($challan->total_net_weight) }} kg</td>
                        <td class="whitespace-nowrap">
                            @php
                                $badgeClass = match ($challan->status) {
                                    \App\Enums\ChallanStatus::CONFIRMED => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300',
                                    \App\Enums\ChallanStatus::CANCELLED => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300',
                                    default => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300',
                                };
                            @endphp
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold uppercase border {{ $badgeClass }}">
                                {{ $challan->status?->label() }}
                            </span>
                        </td>
                        <td class="text-right whitespace-nowrap space-x-1">
                            <a href="{{ route('inward.challans.print', ['challan' => $challan, 'format' => 'a5']) }}" target="_blank" title="Print A5" class="inline-flex items-center gap-1 px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                A5
                            </a>
                            <a href="{{ route('inward.challans.print', ['challan' => $challan, 'format' => '80mm']) }}" target="_blank" title="Print 80mm" class="inline-flex items-center px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50">
                                80mm
                            </a>
                            @if($challan->status !== \App\Enums\ChallanStatus::CANCELLED)
                                @can('update', $challan)
                                    <a href="{{ route('inward.challans.edit', $challan) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:border-emerald-500">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        {{ __('app.edit') }}
                                    </a>
                                @endcan
                                @can('delete', $challan)
                                    @if($challan->status === \App\Enums\ChallanStatus::CONFIRMED)
                                        <button
                                            type="button"
                                            wire:click="cancelChallan({{ $challan->id }})"
                                            wire:confirm="Cancel challan {{ $challan->challan_no }}? This will reverse stock, crates & vouchers."
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100 text-xs font-bold"
                                        >
                                            {{ __('m04.cancel_challan') }}
                                        </button>
                                    @endif
                                    <button
                                        type="button"
                                        wire:click="deleteChallan({{ $challan->id }})"
                                        wire:confirm="Delete challan {{ $challan->challan_no }}?"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-bold"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        {{ __('app.delete') }}
                                    </button>
                                @endcan
                            @endif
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
    </div>

    <div>
        {{ $challans->links() }}
    </div>
</div>
