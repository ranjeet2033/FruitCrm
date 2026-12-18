<x-filament-panels::page>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        {{-- Left Sidebar: Search, Categories, Report List --}}
        <div class="lg:col-span-3 bg-white rounded-xl border p-3 space-y-3">
            <input type="text" wire:model.live.debounce.150ms="search" placeholder="{{ __('m21.search_reports') }}" class="w-full rounded-lg border-gray-300 text-sm" />

            <select wire:model.live="selectedCategory" class="w-full rounded-lg border-gray-300 text-sm font-semibold">
                <option value="ALL">{{ __('m21.all_categories') }}</option>
                <option value="FAVOURITES">★ {{ __('m21.favourites') }}</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>

            <div class="divide-y max-h-[68vh] overflow-y-auto">
                @foreach ($catalog as $rep)
                    <div class="py-1.5 flex items-center justify-between gap-1">
                        <button type="button" wire:click="selectReport('{{ $rep->key() }}')"
                            class="text-left text-sm flex-1 px-2 py-1 rounded {{ $activeReport?->key() === $rep->key() ? 'bg-primary-600 text-white font-bold' : 'text-gray-700 hover:bg-gray-100' }}">
                            <div class="text-[10px] opacity-75">{{ $rep->category() }}</div>
                            <div>{{ $rep->title() }}</div>
                        </button>
                        <button type="button" wire:click="toggleFavourite('{{ $rep->key() }}')" class="px-1 text-amber-500 text-base">
                            {{ in_array($rep->key(), $favKeys, true) ? '★' : '☆' }}
                        </button>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Right: Filters, Export Toolbar, Paginated Table + Totals --}}
        <div class="lg:col-span-9 bg-white rounded-xl border p-4 space-y-4">
            @if ($activeReport)
                <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-3">
                    <h2 class="text-lg font-bold">{{ $activeReport->title() }}</h2>
                    <div class="flex flex-wrap gap-1.5">
                        <a href="{{ route('reports.export', array_merge(['key' => $activeReport->key(), 'format' => 'excel'], $filters)) }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold">{{ __('m21.export_excel') }}</a>
                        <a href="{{ route('reports.export', array_merge(['key' => $activeReport->key(), 'format' => 'csv'], $filters)) }}" class="px-3 py-1.5 rounded-lg bg-slate-700 text-white text-xs font-bold">{{ __('m21.export_csv') }}</a>
                        <a href="{{ route('reports.export', array_merge(['key' => $activeReport->key(), 'format' => 'pdf'], $filters)) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-bold">{{ __('m21.export_pdf') }}</a>
                        <a href="{{ route('reports.export', array_merge(['key' => $activeReport->key(), 'format' => 'print'], $filters)) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-gray-200 text-gray-800 text-xs font-bold">{{ __('m21.print_view') }}</a>
                        <button type="button" wire:click="saveCurrentFilters" class="px-3 py-1.5 rounded-lg bg-primary-100 text-primary-800 text-xs font-bold">{{ __('m21.save_filter') }}</button>
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-6 gap-2">
                    @if (in_array('date_range', $activeReport->filters(), true))
                        <input type="date" wire:model.live="fromDate" class="rounded-lg border-gray-300 text-sm" />
                        <input type="date" wire:model.live="toDate" class="rounded-lg border-gray-300 text-sm" />
                    @endif
                    @if (in_array('party_id', $activeReport->filters(), true))
                        <select wire:model.live="partyId" class="rounded-lg border-gray-300 text-sm">
                            <option value="">All Parties</option>
                            @foreach ($parties as $p) <option value="{{ $p->id }}">{{ $p->name }}</option> @endforeach
                        </select>
                    @endif
                    @if (in_array('item_id', $activeReport->filters(), true))
                        <select wire:model.live="itemId" class="rounded-lg border-gray-300 text-sm">
                            <option value="">All Items</option>
                            @foreach ($items as $it) <option value="{{ $it->id }}">{{ $it->name }}</option> @endforeach
                        </select>
                    @endif
                    @if (in_array('area_id', $activeReport->filters(), true))
                        <select wire:model.live="areaId" class="rounded-lg border-gray-300 text-sm">
                            <option value="">All Areas</option>
                            @foreach ($areas as $ar) <option value="{{ $ar->id }}">{{ $ar->name }}</option> @endforeach
                        </select>
                    @endif
                    @if (in_array('salesman_id', $activeReport->filters(), true))
                        <select wire:model.live="salesmanId" class="rounded-lg border-gray-300 text-sm">
                            <option value="">All Salesmen</option>
                            @foreach ($salesmen as $sm) <option value="{{ $sm->id }}">{{ $sm->name }}</option> @endforeach
                        </select>
                    @endif
                </div>

                <div class="overflow-x-auto border rounded-lg">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                @foreach ($activeReport->columns() as $col)
                                    <th class="p-2 {{ ($col['align'] ?? '') === 'right' ? 'text-right' : 'text-left' }}">{{ $col['label'] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($paginator as $row)
                                <tr>
                                    @foreach ($activeReport->columns() as $col)
                                        @php $val = is_array($row) ? ($row[$col['key']] ?? '') : ($row->{$col['key']} ?? ''); @endphp
                                        <td class="p-2 {{ ($col['align'] ?? '') === 'right' ? 'text-right' : '' }}">
                                            @if (($col['type'] ?? '') === 'money' && $val !== '')
                                                {{ money($val) }}
                                            @elseif (($col['type'] ?? '') === 'weight' && $val !== '')
                                                {{ weight($val) }}
                                            @elseif (($col['type'] ?? '') === 'date' && $val !== '')
                                                {{ dmy($val) }}
                                            @else
                                                {{ $val }}
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($activeReport->columns()) }}" class="p-6 text-center text-gray-400">No records found</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($totals !== [])
                            <tfoot class="bg-gray-50 font-bold">
                                <tr>
                                    @foreach ($activeReport->columns() as $idx => $col)
                                        <td class="p-2 {{ ($col['align'] ?? '') === 'right' ? 'text-right' : '' }}">
                                            @if ($idx === 0)
                                                {{ __('m21.totals') }}
                                            @elseif (isset($totals[$col['key']]))
                                                {{ money($totals[$col['key']]) }}
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>

                <div>{{ $paginator?->links() }}</div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
