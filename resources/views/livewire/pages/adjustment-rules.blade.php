<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m07_m08.adjustment_rules') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Owner-Only Rate & Weight Adjustment Rules, Margin Report & Manual Line Overrides</p>
        </div>
        <a href="{{ route('patti.manager') }}" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold transition">
            ← {{ __('m07_m08.patti_manager') }}
        </a>
    </div>

    @if(! $unlocked)
        <div class="max-w-md mx-auto bg-white dark:bg-slate-900 p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <div>
                <h3 class="font-extrabold text-lg text-slate-900 dark:text-slate-100">{{ __('m07_m08.password_reentry_title') }}</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ __('m07_m08.password_reentry_hint') }}</p>
            </div>
            <input type="password" wire:model="passwordInput" wire:keydown.enter="verifyPassword" placeholder="Enter password..." class="w-full">
            <button type="button" wire:click="verifyPassword" class="w-full px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs transition cursor-pointer">
                {{ __('m07_m08.unlock') }}
            </button>
        </div>
    @else
        {{-- Tabs --}}
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="$set('activeTab', 'rules')" class="px-4 py-2.5 rounded-xl font-bold text-sm transition cursor-pointer {{ $activeTab === 'rules' ? 'bg-slate-900 dark:bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-emerald-500' }}">
                {{ __('m07_m08.adjustment_rules') }}
            </button>
            <button type="button" wire:click="$set('activeTab', 'margin')" class="px-4 py-2.5 rounded-xl font-bold text-sm transition cursor-pointer {{ $activeTab === 'margin' ? 'bg-slate-900 dark:bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-emerald-500' }}">
                {{ __('m07_m08.adjustment_margin_report') }}
            </button>
        </div>

        @if($activeTab === 'rules')
            {{-- Create Rule Form --}}
            <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
                <h3 class="font-extrabold text-slate-900 dark:text-slate-100">Add Adjustment Rule</h3>
                @error('rule')
                    <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
                @enderror

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Supplier</label>
                        <select wire:model="supplierId" class="w-full">
                            <option value="">All Suppliers</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}">{{ $s->localizedName() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Item</label>
                        <select wire:model="itemId" class="w-full">
                            <option value="">All Items</option>
                            @foreach($items as $it)
                                <option value="{{ $it->id }}">{{ $it->localizedName() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Type</label>
                        <select wire:model="type" class="w-full">
                            @foreach($types as $t)
                                <option value="{{ $t->value }}">{{ $t->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Mode</label>
                        <select wire:model="mode" class="w-full">
                            @foreach($modes as $m)
                                <option value="{{ $m->value }}">{{ $m->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Value (+/-) *</label>
                        <input type="number" step="0.001" wire:model="value" placeholder="e.g. -20 or -1" class="w-full text-right tabular-nums">
                        @error('value') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Priority</label>
                        <input type="number" min="0" wire:model="priority" class="w-full text-right tabular-nums">
                        @error('priority') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">From Date</label>
                        <input type="date" wire:model="fromDate" class="w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">To Date</label>
                        <input type="date" wire:model="toDate" class="w-full">
                        @error('toDate') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <button type="button" wire:click="createRule" wire:loading.attr="disabled" class="w-full px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs transition cursor-pointer disabled:opacity-60">
                            {{ __('app.save') }}
                        </button>
                    </div>
                </div>
            </div>

            {{-- Rules Table --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
                <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                            <tr>
                                <th class="p-3">Supplier</th>
                                <th class="p-3">Item</th>
                                <th class="p-3">Type</th>
                                <th class="p-3">Mode</th>
                                <th class="p-3 text-right">Value</th>
                                <th class="p-3">Date Range</th>
                                <th class="p-3 text-right">Priority</th>
                                <th class="p-3">Status</th>
                                <th class="p-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($rules as $r)
                                <tr>
                                    <td class="p-3 font-semibold">{{ $r->supplier?->localizedName() ?? 'All Suppliers' }}</td>
                                    <td class="p-3">{{ $r->item?->localizedName() ?? 'All Items' }}</td>
                                    <td class="p-3">{{ $r->type?->label() }}</td>
                                    <td class="p-3">{{ $r->mode?->label() }}</td>
                                    <td class="p-3 text-right font-bold tabular-nums">{{ $r->value }}</td>
                                    <td class="p-3 text-xs text-slate-500 dark:text-slate-400">
                                        {{ $r->from_date ? dmy($r->from_date) : '—' }} → {{ $r->to_date ? dmy($r->to_date) : '—' }}
                                    </td>
                                    <td class="p-3 text-right tabular-nums">{{ $r->priority }}</td>
                                    <td class="p-3">
                                        <button type="button" wire:click="toggleRule({{ $r->id }})" class="px-2.5 py-1 rounded-full text-xs font-bold cursor-pointer {{ $r->is_active ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                            {{ $r->is_active ? 'Active' : 'Inactive' }}
                                        </button>
                                    </td>
                                    <td class="p-3 text-right">
                                        <button type="button" wire:click="deleteRule({{ $r->id }})" wire:confirm="Delete this adjustment rule?" class="px-2.5 py-1 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-800 text-xs font-bold cursor-pointer">
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="p-6 text-center text-slate-400">No adjustment rules configured yet</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            {{-- Margin Report Filters --}}
            <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Filter Supplier</label>
                        <select wire:model.live="supplierId" class="w-full">
                            <option value="">All Suppliers</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}">{{ $s->localizedName() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">From Date</label>
                        <input type="date" wire:model.live="fromDate" class="w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">To Date</label>
                        <input type="date" wire:model.live="toDate" class="w-full">
                    </div>
                </div>
            </div>

            {{-- Summary KPI Strip --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
                    <div class="text-xs font-bold uppercase text-slate-500">Actual Sale</div>
                    <div class="text-xl font-extrabold tabular-nums text-slate-900 dark:text-slate-100 mt-1">Rs. {{ money($marginData['actual_total']) }}</div>
                </div>
                <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
                    <div class="text-xs font-bold uppercase text-slate-500">Supplier Reported</div>
                    <div class="text-xl font-extrabold tabular-nums text-slate-900 dark:text-slate-100 mt-1">Rs. {{ money($marginData['supplier_total']) }}</div>
                </div>
                <div class="p-4 rounded-2xl bg-emerald-900 text-white shadow-xs">
                    <div class="text-xs font-bold uppercase text-emerald-200">Adjustment Margin</div>
                    <div class="text-xl font-extrabold tabular-nums mt-1">Rs. {{ money($marginData['margin_total']) }}</div>
                </div>
            </div>

            {{-- Margin Table --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
                <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                            <tr>
                                <th class="p-3">Bill</th>
                                <th class="p-3">Supplier</th>
                                <th class="p-3">Item</th>
                                <th class="p-3 text-right">Actual (Wt × Rate = Amt)</th>
                                <th class="p-3 text-right">Supplier (Wt × Rate = Amt)</th>
                                <th class="p-3 text-right">Margin</th>
                                <th class="p-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($marginData['rows'] as $row)
                                <tr>
                                    <td class="p-3 font-mono text-xs font-bold">{{ $row->saleLine?->sale?->bill_no }}</td>
                                    <td class="p-3 font-semibold">{{ $row->saleLine?->supplier?->localizedName() }}</td>
                                    <td class="p-3">{{ $row->saleLine?->item?->localizedName() }}</td>
                                    <td class="p-3 text-right tabular-nums">{{ weight($row->actual_weight) }} × {{ money($row->actual_rate) }} = <strong>{{ money($row->actual_amount) }}</strong></td>
                                    <td class="p-3 text-right tabular-nums">{{ weight($row->supplier_weight) }} × {{ money($row->supplier_rate) }} = <strong>{{ money($row->supplier_amount) }}</strong></td>
                                    <td class="p-3 text-right tabular-nums font-bold text-emerald-700 dark:text-emerald-400">Rs. {{ money((float)$row->actual_amount - (float)$row->supplier_amount) }}</td>
                                    <td class="p-3 text-right">
                                        <button type="button" wire:click="openOverride({{ $row->id }})" class="px-2.5 py-1 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-900 text-xs font-bold cursor-pointer">
                                            Override
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="p-6 text-center text-slate-400">No sale lines in selected range</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Override Modal --}}
            @if($overrideViewId)
                <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" wire:click.self="$set('overrideViewId', null)">
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-4">
                        <div class="flex justify-between items-center border-b border-slate-200 dark:border-slate-800 pb-3">
                            <h3 class="text-lg font-extrabold text-slate-900 dark:text-slate-100">Manual Supplier Override</h3>
                            <button type="button" wire:click="$set('overrideViewId', null)" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 font-bold cursor-pointer">✕</button>
                        </div>

                        @error('override')
                            <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
                        @enderror

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Supplier Weight *</label>
                                <input type="number" min="0" step="0.001" wire:model="overrideWeight" class="w-full text-right tabular-nums">
                                @error('overrideWeight') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Supplier Rate *</label>
                                <input type="number" min="0" step="0.01" wire:model="overrideRate" class="w-full text-right tabular-nums">
                                @error('overrideRate') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                            <button type="button" wire:click="$set('overrideViewId', null)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 font-bold text-sm cursor-pointer">{{ __('app.cancel') }}</button>
                            <button type="button" wire:click="saveOverride" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-xs transition cursor-pointer disabled:opacity-60">{{ __('app.save') }}</button>
                        </div>
                    </div>
                </div>
            @endif
        @endif
    @endif
</div>
