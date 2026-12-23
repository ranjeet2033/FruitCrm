<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m11.ugrahi_dashboard') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Ugrahi Register, Overdue Ageing, Absent Customers, Follow-Ups & Bad Debt Write-Offs</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-xs font-bold transition cursor-pointer">
                🖨 Print
            </button>
            <a href="{{ route('collection.agent') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition">
                {{ __('m11.agent_view') }}
            </a>
            <a href="{{ route('collection.receipt') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs transition">
                + {{ __('m11.fast_receipt') }}
            </a>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2 print:hidden">
        @foreach([
            'register' => 'Ugrahi Register',
            'ageing' => 'Overdue Ageing & Absent',
            'followups' => 'Follow-Up Manager',
            'bad_debts' => 'Bad Debt Write-Off',
            'reports' => 'Collection Reports',
        ] as $tab => $label)
            <button type="button" wire:click="$set('activeTab', '{{ $tab }}')"
                class="px-4 py-2.5 rounded-xl font-bold text-sm transition cursor-pointer {{ $activeTab === $tab ? 'bg-slate-900 dark:bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-emerald-500' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        @if($activeTab === 'register')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end print:hidden">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Cycle (Days)</label>
                    <select wire:model.live="cycleDays" class="w-full">
                        <option value="1">Daily (1)</option>
                        <option value="4">4-Day</option>
                        <option value="7">7-Day</option>
                        <option value="10">10-Day</option>
                        <option value="0">All</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Area</label>
                    <select wire:model.live="areaId" class="w-full">
                        <option value="">All Areas</option>
                        @foreach($areas as $a)
                            <option value="{{ $a->id }}">{{ $a->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">From</label>
                    <input type="date" wire:model.live="fromDate" class="w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">To</label>
                    <input type="date" wire:model.live="toDate" class="w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Search Party / Area</label>
                    <input type="search" wire:model.live.debounce.200ms="registerSearch" placeholder="Name, code or area..." class="w-full">
                </div>
            </div>

            @php
                $regBills = $register->sum(fn ($r) => (float) ($r['cycle_bills'] ?? 0));
                $regCollected = $register->sum(fn ($r) => (float) ($r['collected'] ?? 0));
                $regBalance = $register->sum(fn ($r) => (float) ($r['balance'] ?? 0));
            @endphp

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="p-3">Party</th>
                            <th class="p-3">Area / Route</th>
                            <th class="p-3">Salesman</th>
                            <th class="p-3 text-right">Cycle Bills</th>
                            <th class="p-3 text-right">Collected</th>
                            <th class="p-3 text-right">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($register as $r)
                            <tr>
                                <td class="p-3 font-bold">{{ $r['code'] }} - {{ $r['name'] }}</td>
                                <td class="p-3 text-slate-600 dark:text-slate-300">{{ $r['area'] }} / {{ $r['route'] }}</td>
                                <td class="p-3">{{ $r['salesman'] }}</td>
                                <td class="p-3 text-right tabular-nums">Rs. {{ money($r['cycle_bills']) }}</td>
                                <td class="p-3 text-right tabular-nums text-emerald-700 dark:text-emerald-400">Rs. {{ money($r['collected']) }}</td>
                                <td class="p-3 text-right tabular-nums font-extrabold">Rs. {{ money($r['balance']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-slate-400">No parties in this Ugrahi cycle</td></tr>
                        @endforelse
                    </tbody>
                    @if($register->isNotEmpty())
                        <tfoot class="bg-slate-50 dark:bg-slate-800 font-extrabold border-t-2 border-slate-200 dark:border-slate-700">
                            <tr>
                                <td colspan="3" class="p-3 text-right text-xs uppercase text-slate-500">Totals</td>
                                <td class="p-3 text-right tabular-nums">Rs. {{ money($regBills) }}</td>
                                <td class="p-3 text-right tabular-nums text-emerald-700 dark:text-emerald-400">Rs. {{ money($regCollected) }}</td>
                                <td class="p-3 text-right tabular-nums">Rs. {{ money($regBalance) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        @elseif($activeTab === 'ageing')
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach($ageing as $idx => $b)
                    @php
                        $bucketColors = [
                            0 => 'bg-emerald-50 dark:bg-emerald-900/20 border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200',
                            1 => 'bg-amber-50 dark:bg-amber-900/20 border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200',
                            2 => 'bg-orange-50 dark:bg-orange-900/20 border-orange-200 dark:border-orange-800 text-orange-900 dark:text-orange-200',
                            3 => 'bg-rose-50 dark:bg-rose-900/20 border-rose-200 dark:border-rose-800 text-rose-900 dark:text-rose-200',
                        ];
                        $cls = $bucketColors[$idx] ?? 'bg-slate-50 border-slate-200 text-slate-900';
                    @endphp
                    <div class="p-4 rounded-2xl border {{ $cls }}">
                        <div class="text-xs font-bold uppercase opacity-80">{{ $b['bucket'] }} Days ({{ $b['count'] }} bills)</div>
                        <div class="text-xl font-extrabold tabular-nums mt-1">Rs. {{ money($b['amount']) }}</div>
                    </div>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                <span class="font-bold text-sm">{{ __('m11.absent_days') }}:</span>
                <input type="number" min="1" wire:model.live="absentDays" class="w-24 text-right tabular-nums">
                <span class="text-xs text-slate-500">Customers with no purchase for {{ $absentDays }}+ days</span>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="p-3">Customer</th>
                            <th class="p-3">Mobile</th>
                            <th class="p-3">Last Sale</th>
                            <th class="p-3 text-right">Due</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($absent as $ab)
                            <tr>
                                <td class="p-3 font-bold">{{ $ab['code'] }} - {{ $ab['name'] }}</td>
                                <td class="p-3">{{ $ab['mobile'] }}</td>
                                <td class="p-3">{{ $ab['last_sale_date'] }} <span class="text-xs font-bold text-rose-600">({{ $ab['absent_days'] ?? '-' }}d)</span></td>
                                <td class="p-3 text-right tabular-nums font-bold">Rs. {{ money($ab['due']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-6 text-center text-slate-400">No absent customers for {{ $absentDays }}+ days</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @elseif($activeTab === 'followups')
            @error('followup')
                <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
            @enderror
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Customer *</label>
                    <select wire:model="followupPartyId" class="w-full">
                        <option value="">-- Customer --</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Promised Date</label>
                    <input type="date" wire:model="followupPromisedDate" class="w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Promised Amount</label>
                    <input type="number" min="0" step="0.01" wire:model="followupPromisedAmount" class="w-full text-right tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Note *</label>
                    <input type="text" wire:model="followupNote" placeholder="Call note / promise..." class="w-full">
                </div>
                <button type="button" wire:click="addFollowup" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs transition cursor-pointer disabled:opacity-60">
                    Add Follow-Up
                </button>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="p-3">Party</th>
                            <th class="p-3">Promised Date</th>
                            <th class="p-3 text-right">Promised Amt</th>
                            <th class="p-3">Note</th>
                            <th class="p-3">Status</th>
                            <th class="p-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($followups as $fu)
                            <tr>
                                <td class="p-3 font-bold">{{ $fu->party?->name }}</td>
                                <td class="p-3">{{ dmy($fu->promised_date) }}</td>
                                <td class="p-3 text-right tabular-nums">Rs. {{ money($fu->promised_amount) }}</td>
                                <td class="p-3">{{ $fu->note }}</td>
                                <td class="p-3"><span class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold">{{ $fu->status?->label() }}</span></td>
                                <td class="p-3 text-right space-x-1">
                                    @if($fu->status === \App\Enums\FollowupStatus::PENDING)
                                        <button type="button" wire:click="markFollowupStatus({{ $fu->id }}, 'done')" class="px-2.5 py-1 rounded-lg bg-emerald-100 hover:bg-emerald-200 text-emerald-900 text-xs font-bold cursor-pointer">Done</button>
                                        <button type="button" wire:click="markFollowupStatus({{ $fu->id }}, 'missed')" class="px-2.5 py-1 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-900 text-xs font-bold cursor-pointer">Missed</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-slate-400">No follow-ups scheduled</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @elseif($activeTab === 'bad_debts')
            @error('bad_debt')
                <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
            @enderror
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Customer *</label>
                    <select wire:model="bdPartyId" class="w-full">
                        <option value="">-- Customer --</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Amount (Rs.) *</label>
                    <input type="number" min="0.01" step="0.01" wire:model="bdAmount" placeholder="Amount" class="w-full text-right tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Reason *</label>
                    <input type="text" wire:model="bdReason" placeholder="Reason..." class="w-full">
                </div>
                <button type="button" wire:click="requestWriteOff" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold shadow-xs transition cursor-pointer disabled:opacity-60">
                    Request Write-Off
                </button>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="p-3">No</th>
                            <th class="p-3">Party</th>
                            <th class="p-3 text-right">Amount</th>
                            <th class="p-3">Reason</th>
                            <th class="p-3">Status</th>
                            <th class="p-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($writeOffs as $wo)
                            <tr>
                                <td class="p-3 font-mono text-xs font-bold">{{ $wo->write_off_no }}</td>
                                <td class="p-3 font-semibold">{{ $wo->party?->name }}</td>
                                <td class="p-3 text-right tabular-nums font-bold">Rs. {{ money($wo->amount) }}</td>
                                <td class="p-3">{{ $wo->reason }}</td>
                                <td class="p-3"><span class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold">{{ $wo->approval_status?->label() }}</span></td>
                                <td class="p-3 text-right">
                                    @if($wo->approval_status === \App\Enums\ApprovalStatus::PENDING)
                                        <button type="button" wire:click="approveWriteOff({{ $wo->id }})" wire:confirm="Approve and post bad debt write-off {{ $wo->write_off_no }}?" class="px-3 py-1 rounded-lg bg-emerald-100 hover:bg-emerald-200 text-emerald-900 text-xs font-bold cursor-pointer">
                                            Approve
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-slate-400">No write-off requests</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="flex flex-wrap gap-2 items-end">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Search Receipt / Party</label>
                        <input type="search" wire:model.live.debounce.200ms="reportSearch" placeholder="Receipt no. or customer..." class="w-60 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">From</label>
                        <input type="date" wire:model.live="fromDate" class="text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">To</label>
                        <input type="date" wire:model.live="toDate" class="text-sm">
                    </div>
                </div>
                <div class="px-4 py-2 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 text-sm font-extrabold tabular-nums">
                    Total Collected: Rs. {{ money($reportTotal) }}
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="p-3">Receipt No</th>
                            <th class="p-3">Date</th>
                            <th class="p-3">Party</th>
                            <th class="p-3">Mode</th>
                            <th class="p-3 text-right">Amount</th>
                            <th class="p-3 text-right">Print</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($dayReceipts as $rc)
                            <tr>
                                <td class="p-3 font-mono text-xs font-bold">{{ $rc->receipt_no }}</td>
                                <td class="p-3">{{ dmy($rc->date) }}</td>
                                <td class="p-3 font-semibold">{{ $rc->party?->name }}</td>
                                <td class="p-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold">{{ $rc->mode?->label() }}</span></td>
                                <td class="p-3 text-right tabular-nums font-bold">Rs. {{ money($rc->amount) }}</td>
                                <td class="p-3 text-right space-x-1">
                                    @if($rc->voucher_id)
                                        <a href="{{ route('billing.voucher', ['voucher' => $rc->voucher_id, 'format' => 'a5']) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-900 text-xs font-bold">Print</a>
                                        <a href="{{ route('billing.voucher', ['voucher' => $rc->voucher_id, 'format' => 'pdf']) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-xs font-bold">PDF</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-6 text-center text-slate-400">No receipts in selected range</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($dayReceipts, 'links'))
                <div>{{ $dayReceipts->links() }}</div>
            @endif
        @endif
    </div>
</div>
