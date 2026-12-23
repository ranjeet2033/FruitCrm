<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m21.title') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">All Sales, Inward, Supplier, Customer, Ugrahi, Stock, Crates, Accounts, Profit, Tax & Admin Reports</p>
        </div>
        <span class="px-3 py-1.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-xs font-extrabold">
            {{ count($catalog) }} Reports Available
        </span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
        {{-- Left Sidebar: Search, Categories, Report List --}}
        <div class="lg:col-span-3 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs space-y-3">
            <input type="search" wire:model.live.debounce.150ms="search" placeholder="{{ __('m21.search_reports') }}" class="w-full text-sm" />

            <select wire:model.live="selectedCategory" class="w-full text-sm font-semibold">
                <option value="ALL">{{ __('m21.all_categories') }}</option>
                <option value="FAVOURITES">★ {{ __('m21.favourites') }}</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>

            <div class="divide-y divide-slate-100 dark:divide-slate-800 max-h-[68vh] overflow-y-auto pr-1">
                @forelse ($catalog as $rep)
                    @php $isActive = $activeReport?->key() === $rep->key(); @endphp
                    <div class="py-1.5 flex items-center justify-between gap-1.5">
                        <button type="button" wire:click="selectReport('{{ $rep->key() }}')"
                            class="text-left text-sm flex-1 px-3 py-2 rounded-xl transition cursor-pointer {{ $isActive ? 'bg-slate-900 dark:bg-emerald-600 text-white font-bold shadow-xs' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                            <div class="text-[10px] uppercase tracking-wider {{ $isActive ? 'text-slate-300 dark:text-emerald-100' : 'text-slate-400' }}">{{ $rep->category() }}</div>
                            <div class="leading-snug">{{ $rep->title() }}</div>
                        </button>
                        <button type="button" wire:click="toggleFavourite('{{ $rep->key() }}')" title="Toggle Favourite" class="px-1.5 text-amber-500 hover:scale-110 transition text-base cursor-pointer">
                            {{ in_array($rep->key(), $favKeys, true) ? '★' : '☆' }}
                        </button>
                    </div>
                @empty
                    <div class="py-8 text-center text-xs text-slate-400">No reports match your search</div>
                @endforelse
            </div>
        </div>

        {{-- Right: Filters, Export Toolbar, Paginated Table + Totals --}}
        <div class="lg:col-span-9 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs space-y-4">
            @if ($activeReport)
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">{{ $activeReport->category() }}</span>
                        <h2 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">{{ $activeReport->title() }}</h2>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <a href="{{ route('reports.export', array_merge(['key' => $activeReport->key(), 'format' => 'excel'], $filters)) }}" class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">⬇ {{ __('m21.export_excel') }}</a>
                        <a href="{{ route('reports.export', array_merge(['key' => $activeReport->key(), 'format' => 'csv'], $filters)) }}" class="px-3 py-2 rounded-xl bg-slate-700 hover:bg-slate-600 text-white text-xs font-bold transition">⬇ {{ __('m21.export_csv') }}</a>
                        <a href="{{ route('reports.export', array_merge(['key' => $activeReport->key(), 'format' => 'pdf'], $filters)) }}" target="_blank" class="px-3 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition">📄 {{ __('m21.export_pdf') }}</a>
                        <a href="{{ route('reports.export', array_merge(['key' => $activeReport->key(), 'format' => 'print'], $filters)) }}" target="_blank" class="px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold transition">🖨 {{ __('m21.print_view') }}</a>
                        <button type="button" wire:click="saveCurrentFilters" class="px-3 py-2 rounded-xl bg-sky-100 hover:bg-sky-200 text-sky-900 text-xs font-bold transition cursor-pointer">{{ __('m21.save_filter') }}</button>
                        <button type="button" wire:click="resetFilters" class="px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition cursor-pointer">Reset</button>
                    </div>
                </div>

                @if ($activeReport->filters() !== [])
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 items-end">
                        @if (in_array('date_range', $activeReport->filters(), true))
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 mb-1">From Date</label>
                                <input type="date" wire:model.live="fromDate" class="w-full text-sm" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 mb-1">To Date</label>
                                <input type="date" wire:model.live="toDate" class="w-full text-sm" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 mb-1">Branch</label>
                                <select wire:model.live="branchId" class="w-full text-sm">
                                    <option value="">All Branches</option>
                                    @foreach ($branches as $br) <option value="{{ $br->id }}">{{ $br->name }}</option> @endforeach
                                </select>
                            </div>
                        @endif
                        @if (in_array('party_id', $activeReport->filters(), true))
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 mb-1">Party</label>
                                <select wire:model.live="partyId" class="w-full text-sm">
                                    <option value="">All Parties</option>
                                    @foreach ($parties as $p) <option value="{{ $p->id }}">{{ $p->name }}</option> @endforeach
                                </select>
                            </div>
                        @endif
                        @if (in_array('item_id', $activeReport->filters(), true))
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 mb-1">Item</label>
                                <select wire:model.live="itemId" class="w-full text-sm">
                                    <option value="">All Items</option>
                                    @foreach ($items as $it) <option value="{{ $it->id }}">{{ $it->name }}</option> @endforeach
                                </select>
                            </div>
                        @endif
                        @if (in_array('area_id', $activeReport->filters(), true))
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 mb-1">Area</label>
                                <select wire:model.live="areaId" class="w-full text-sm">
                                    <option value="">All Areas</option>
                                    @foreach ($areas as $ar) <option value="{{ $ar->id }}">{{ $ar->name }}</option> @endforeach
                                </select>
                            </div>
                        @endif
                        @if (in_array('salesman_id', $activeReport->filters(), true))
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 mb-1">Salesman</label>
                                <select wire:model.live="salesmanId" class="w-full text-sm">
                                    <option value="">All Salesmen</option>
                                    @foreach ($salesmen as $sm) <option value="{{ $sm->id }}">{{ $sm->name }}</option> @endforeach
                                </select>
                            </div>
                        @endif
                    </div>
                @endif

                <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                            <tr>
                                @foreach ($activeReport->columns() as $col)
                                    <th class="p-3 {{ ($col['align'] ?? '') === 'right' ? 'text-right' : 'text-left' }}">{{ $col['label'] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($paginator as $row)
                                <tr>
                                    @foreach ($activeReport->columns() as $col)
                                        @php $val = is_array($row) ? ($row[$col['key']] ?? '') : ($row->{$col['key']} ?? ''); @endphp
                                        <td class="p-3 {{ ($col['align'] ?? '') === 'right' ? 'text-right tabular-nums' : '' }}">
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
                                    <td colspan="{{ count($activeReport->columns()) }}" class="p-6 text-center text-slate-400">No records found</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($totals !== [])
                            <tfoot class="bg-slate-50 dark:bg-slate-800 font-extrabold border-t-2 border-slate-200 dark:border-slate-700">
                                <tr>
                                    @foreach ($activeReport->columns() as $idx => $col)
                                        <td class="p-3 {{ ($col['align'] ?? '') === 'right' ? 'text-right tabular-nums' : '' }}">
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
            @else
                <div class="p-8 text-center text-slate-400">Select a report from the left catalog.</div>
            @endif
        </div>
    </div>
</div>
