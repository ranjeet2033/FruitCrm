<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m17_m18.expense_manager') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Daily Expenses, Vehicle Expenses, Petty Cash, Recurring Reminders & Approval Workflow</p>
        </div>
        <a href="{{ route('masters.simple', ['type' => 'expense-heads']) }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition">
            {{ __('m03.expense_heads') }}
        </a>
    </div>

    {{-- Due Recurring Reminders --}}
    @if($dueReminders->isNotEmpty())
        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-900/20 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200 space-y-2">
            <div class="font-extrabold text-sm">Due Recurring Expenses ({{ $dueReminders->count() }})</div>
            <div class="text-xs space-y-1.5">
                @foreach($dueReminders as $rem)
                    <div class="flex flex-wrap justify-between items-center gap-2 bg-white/60 dark:bg-slate-900/40 px-3 py-2 rounded-xl">
                        <span class="font-semibold">{{ $rem->title }} (Due: {{ dmy($rem->next_due_date) }}) — <strong>Rs. {{ money($rem->amount) }}</strong></span>
                        <button type="button" wire:click="payRecurring({{ $rem->id }})" class="px-3 py-1 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold cursor-pointer">Pay Now</button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2">
        @foreach(['entry' => 'Expenses', 'recurring' => 'Recurring', 'reports' => 'Reports'] as $tab => $label)
            <button type="button" wire:click="$set('activeTab', '{{ $tab }}')"
                class="px-4 py-2.5 rounded-xl font-bold text-sm transition cursor-pointer {{ $activeTab === $tab ? 'bg-slate-900 dark:bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-emerald-500' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        @if($activeTab === 'entry')
            @error('expense')
                <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
            @enderror

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Date *</label>
                    <input type="date" wire:model="date" class="w-full">
                    @error('date') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Expense Head *</label>
                    <select wire:model="expenseHeadId" class="w-full">
                        <option value="">-- Head --</option>
                        @foreach($heads as $h)
                            <option value="{{ $h->id }}">{{ $h->name }}</option>
                        @endforeach
                    </select>
                    @error('expenseHeadId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Mode</label>
                    <select wire:model="paymentMode" class="w-full">
                        <option value="cash">Cash</option>
                        <option value="bank">Bank</option>
                        <option value="upi">UPI</option>
                        <option value="petty_cash">Petty Cash</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Vehicle (Opt)</label>
                    <select wire:model="vehicleId" class="w-full">
                        <option value="">-- Vehicle (Opt) --</option>
                        @foreach($vehicles as $v)
                            <option value="{{ $v->id }}">{{ $v->number }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Amount (Rs.) *</label>
                    <input type="number" min="0.01" step="0.01" wire:model="amount" placeholder="Amount" class="w-full text-right tabular-nums">
                    @error('amount') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Remarks</label>
                    <div class="flex gap-2">
                        <input type="text" wire:model="remarks" placeholder="Note..." class="w-full">
                        <button type="button" wire:click="saveExpense" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs transition cursor-pointer disabled:opacity-60">Save</button>
                    </div>
                </div>
            </div>

            {{-- Filter Bar --}}
            <div class="flex flex-wrap items-end justify-between gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                <div class="flex flex-wrap gap-2">
                    <input type="search" wire:model.live.debounce.200ms="search" placeholder="Search expense no, head, remarks..." class="w-56 text-sm">
                    <select wire:model.live="filterHeadId" class="text-sm">
                        <option value="">All Heads</option>
                        @foreach($heads as $h)
                            <option value="{{ $h->id }}">{{ $h->name }}</option>
                        @endforeach
                    </select>
                    <input type="date" wire:model.live="fromDate" class="text-sm">
                    <input type="date" wire:model.live="toDate" class="text-sm">
                </div>
                <div class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-sm font-extrabold tabular-nums">
                    Total: Rs. {{ money($totalFiltered) }}
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="p-3">No</th>
                            <th class="p-3">Date</th>
                            <th class="p-3">Head</th>
                            <th class="p-3">Mode / Vehicle</th>
                            <th class="p-3">Remarks</th>
                            <th class="p-3 text-right">Amount</th>
                            <th class="p-3">Status</th>
                            <th class="p-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($expenses as $ex)
                            <tr>
                                <td class="p-3 font-mono text-xs font-bold">{{ $ex->expense_no }}</td>
                                <td class="p-3">{{ dmy($ex->date) }}</td>
                                <td class="p-3 font-semibold">{{ $ex->expenseHead?->name }}</td>
                                <td class="p-3 text-xs uppercase text-slate-500">{{ $ex->payment_mode }} @if($ex->vehicle) • {{ $ex->vehicle->number }} @endif</td>
                                <td class="p-3 text-slate-500 dark:text-slate-400">{{ $ex->remarks ?: '—' }}</td>
                                <td class="p-3 text-right tabular-nums font-bold">Rs. {{ money($ex->amount) }}</td>
                                <td class="p-3"><span class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold">{{ $ex->approval_status?->label() }}</span></td>
                                <td class="p-3 text-right">
                                    @if($ex->approval_status === $pendingStatus)
                                        <button type="button" wire:click="approve({{ $ex->id }})" wire:confirm="Approve and post expense {{ $ex->expense_no }}?" class="px-2.5 py-1 rounded-lg bg-emerald-100 hover:bg-emerald-200 text-emerald-900 text-xs font-bold cursor-pointer">Approve</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="p-6 text-center text-slate-400">No expenses found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $expenses->links() }}</div>
        @elseif($activeTab === 'recurring')
            @error('recurring')
                <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
            @enderror
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Title *</label>
                    <input type="text" wire:model="recTitle" placeholder="Title (e.g. Shop Rent)" class="w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Expense Head *</label>
                    <select wire:model="recHeadId" class="w-full">
                        <option value="">-- Head --</option>
                        @foreach($heads as $h)
                            <option value="{{ $h->id }}">{{ $h->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Amount (Rs.) *</label>
                    <input type="number" min="0.01" step="0.01" wire:model="recAmount" placeholder="Amount" class="w-full text-right tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Next Due Date *</label>
                    <input type="date" wire:model="recNextDueDate" class="w-full">
                </div>
                <button type="button" wire:click="saveRecurring" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs transition cursor-pointer disabled:opacity-60">Add Recurring</button>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr><th class="p-3">Title</th><th class="p-3">Head</th><th class="p-3 text-right">Amount</th><th class="p-3">Next Due</th><th class="p-3 text-right">Action</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($recurrings as $rc)
                            <tr>
                                <td class="p-3 font-bold">{{ $rc->title }}</td>
                                <td class="p-3">{{ $rc->expenseHead?->name }}</td>
                                <td class="p-3 text-right tabular-nums font-bold">Rs. {{ money($rc->amount) }}</td>
                                <td class="p-3">{{ dmy($rc->next_due_date) }}</td>
                                <td class="p-3 text-right">
                                    <button type="button" wire:click="payRecurring({{ $rc->id }})" class="px-3 py-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 text-xs font-bold cursor-pointer">Pay Now</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-6 text-center text-slate-400">No recurring expenses configured</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="flex flex-wrap gap-2 items-end">
                <div><label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">From</label><input type="date" wire:model.live="fromDate" class="text-sm"></div>
                <div><label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">To</label><input type="date" wire:model.live="toDate" class="text-sm"></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                    <h4 class="font-extrabold text-xs uppercase bg-slate-50 dark:bg-slate-800 px-3 py-2.5 text-slate-600 dark:text-slate-300">Expense by Head</h4>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($byHead as $bh)
                                <tr><td class="p-3">{{ $bh->head_name }}</td><td class="p-3 text-right tabular-nums font-bold">Rs. {{ money($bh->total_amount) }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="p-5 text-center text-slate-400">No head-wise expenses</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                    <h4 class="font-extrabold text-xs uppercase bg-slate-50 dark:bg-slate-800 px-3 py-2.5 text-slate-600 dark:text-slate-300">Vehicle-Wise Expense</h4>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($byVehicle as $bv)
                                <tr><td class="p-3">{{ $bv->vehicle_no }}</td><td class="p-3 text-right tabular-nums font-bold">Rs. {{ money($bv->total_amount) }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="p-5 text-center text-slate-400">No vehicle expenses</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>
