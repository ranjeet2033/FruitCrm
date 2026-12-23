<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m13_m14.supplier_finance') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Supplier Bulk Patti Payments, NEFT CSV Export, Advances & Interest Loans</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('patti.manager') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition">{{ __('m07_m08.patti_manager') }}</a>
            <a href="{{ route('modules.show', 'accounts') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition">← Accounts Hub</a>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2">
        @foreach([
            'payments' => __('m13_m14.tab_payments'),
            'advances' => __('m13_m14.tab_advances'),
            'loans' => __('m13_m14.tab_loans'),
        ] as $tab => $label)
            <button type="button" wire:click="$set('activeTab', '{{ $tab }}')"
                class="px-4 py-2.5 rounded-xl font-bold text-sm transition cursor-pointer {{ $activeTab === $tab ? 'bg-slate-900 dark:bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-emerald-500' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        @if($activeTab === 'payments')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Supplier *</label>
                    <select wire:model.live="supplierId" class="w-full">
                        <option value="">-- All Suppliers --</option>
                        @foreach($suppliers as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Mode</label>
                    <select wire:model="payMode" class="w-full">
                        @foreach($paymentModes as $pm)
                            <option value="{{ $pm->value }}">{{ $pm->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Amount (Rs.) *</label>
                    <input type="number" min="0.01" step="0.01" wire:model="payAmount" placeholder="Amount" class="w-full text-right tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Ref / UTR</label>
                    <input type="text" wire:model="payRef" placeholder="Ref / UTR" class="w-full">
                </div>
                <div class="flex gap-2">
                    <button type="button" wire:click="payBulk" wire:loading.attr="disabled" class="flex-1 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs transition cursor-pointer disabled:opacity-60">Pay</button>
                    <button type="button" wire:click="downloadNeft" class="px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition cursor-pointer">NEFT CSV</button>
                </div>
            </div>

            <div class="flex justify-between items-center pt-2 border-t border-slate-100 dark:border-slate-800">
                <h3 class="font-extrabold text-sm text-slate-700 dark:text-slate-200">Unpaid / Partially Paid Pattis</h3>
                <input type="search" wire:model.live.debounce.200ms="search" placeholder="Search patti no. or supplier..." class="w-60 text-sm">
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="p-3">Patti</th>
                            <th class="p-3">Date</th>
                            <th class="p-3">Supplier</th>
                            <th class="p-3 text-right">Net Payable</th>
                            <th class="p-3 text-right">Paid</th>
                            <th class="p-3 text-right">Balance Due</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($unpaidPattis as $p)
                            @php $due = bcsub((string) $p->net_payable, (string) $p->paid_amount, 2); @endphp
                            <tr>
                                <td class="p-3 font-mono text-xs font-bold">{{ $p->patti_no }}</td>
                                <td class="p-3">{{ dmy($p->patti_date) }}</td>
                                <td class="p-3 font-semibold">{{ $p->supplier?->name }}</td>
                                <td class="p-3 text-right tabular-nums">Rs. {{ money($p->net_payable) }}</td>
                                <td class="p-3 text-right tabular-nums text-emerald-700 dark:text-emerald-400">Rs. {{ money($p->paid_amount) }}</td>
                                <td class="p-3 text-right tabular-nums font-extrabold text-rose-700 dark:text-rose-400">Rs. {{ money($due) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-slate-400">No unpaid pattis found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $unpaidPattis->links() }}</div>
        @elseif($activeTab === 'advances')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Supplier *</label>
                    <select wire:model.live="supplierId" class="w-full">
                        <option value="">-- Supplier --</option>
                        @foreach($suppliers as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Mode</label>
                    <select wire:model="advMode" class="w-full">
                        @foreach($paymentModes as $pm)
                            <option value="{{ $pm->value }}">{{ $pm->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Amount (Rs.) *</label>
                    <input type="number" min="0.01" step="0.01" wire:model="advAmount" placeholder="Amount" class="w-full text-right tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Remarks</label>
                    <input type="text" wire:model="advRemarks" placeholder="Remarks" class="w-full">
                </div>
                <button type="button" wire:click="giveAdvance" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs transition cursor-pointer disabled:opacity-60">Give Advance</button>
            </div>

            <div class="flex justify-between items-center pt-2 border-t border-slate-100 dark:border-slate-800">
                <h3 class="font-extrabold text-sm text-slate-700 dark:text-slate-200">Supplier Advances</h3>
                <input type="search" wire:model.live.debounce.200ms="search" placeholder="Search advance no. or supplier..." class="w-60 text-sm">
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="p-3">No</th>
                            <th class="p-3">Date</th>
                            <th class="p-3">Supplier</th>
                            <th class="p-3 text-right">Amount</th>
                            <th class="p-3 text-right">Adjusted</th>
                            <th class="p-3 text-right">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($advances as $a)
                            @php $advBal = bcsub((string) $a->amount, (string) $a->adjusted_amount, 2); @endphp
                            <tr>
                                <td class="p-3 font-mono text-xs font-bold">{{ $a->advance_no }}</td>
                                <td class="p-3">{{ dmy($a->date) }}</td>
                                <td class="p-3 font-semibold">{{ $a->supplier?->name }}</td>
                                <td class="p-3 text-right tabular-nums">Rs. {{ money($a->amount) }}</td>
                                <td class="p-3 text-right tabular-nums text-emerald-700 dark:text-emerald-400">Rs. {{ money($a->adjusted_amount) }}</td>
                                <td class="p-3 text-right tabular-nums font-bold">Rs. {{ money($advBal) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-slate-400">No supplier advances recorded</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $advances->links() }}</div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Supplier *</label>
                    <select wire:model.live="supplierId" class="w-full">
                        <option value="">-- Supplier --</option>
                        @foreach($suppliers as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Principal (Rs.) *</label>
                    <input type="number" min="0.01" step="0.01" wire:model="loanPrincipal" placeholder="Principal" class="w-full text-right tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Interest Rate %</label>
                    <input type="number" min="0" step="0.01" wire:model="loanRate" placeholder="Rate %" class="w-full text-right tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Interest Type</label>
                    <select wire:model="loanType" class="w-full">
                        <option value="simple">Simple</option>
                        <option value="compound">Compound</option>
                    </select>
                </div>
                <button type="button" wire:click="createLoan" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs transition cursor-pointer disabled:opacity-60">Create Loan</button>
            </div>

            <div class="flex justify-between items-center pt-2 border-t border-slate-100 dark:border-slate-800">
                <h3 class="font-extrabold text-sm text-slate-700 dark:text-slate-200">Supplier Loans</h3>
                <input type="search" wire:model.live.debounce.200ms="search" placeholder="Search loan no. or supplier..." class="w-60 text-sm">
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="p-3">Loan No</th>
                            <th class="p-3">Supplier</th>
                            <th class="p-3 text-right">Principal</th>
                            <th class="p-3 text-right">Rate %</th>
                            <th class="p-3">Type</th>
                            <th class="p-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($loans as $l)
                            <tr>
                                <td class="p-3 font-mono text-xs font-bold">{{ $l->loan_no }}</td>
                                <td class="p-3 font-semibold">{{ $l->supplier?->name }}</td>
                                <td class="p-3 text-right tabular-nums font-bold">Rs. {{ money($l->principal_amount) }}</td>
                                <td class="p-3 text-right tabular-nums">{{ $l->interest_rate_percent }}%</td>
                                <td class="p-3 capitalize">{{ $l->interest_type }}</td>
                                <td class="p-3"><span class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold uppercase">{{ $l->status->value }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-slate-400">No supplier loans recorded</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $loans->links() }}</div>
        @endif
    </div>
</div>
