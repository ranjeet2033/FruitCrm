<x-filament-panels::page>
    <div class="space-y-4 text-[15px]">
        <div class="flex flex-wrap gap-2">
            @foreach([
                'register' => 'Ugrahi Register',
                'ageing' => 'Overdue Ageing & Absent',
                'followups' => 'Follow-Up Manager',
                'bad_debts' => 'Bad Debt Write-Off',
                'reports' => 'Collection Reports',
            ] as $tab => $label)
                <button type="button" wire:click="$set('activeTab', '{{ $tab }}')" class="px-3.5 py-2 rounded-xl font-bold text-sm {{ $activeTab === $tab ? 'bg-primary-600 text-white' : 'bg-white dark:bg-gray-900 border' }}">{{ $label }}</button>
            @endforeach
        </div>

        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-4 overflow-x-auto">
            @if($activeTab === 'register')
                <div class="flex flex-wrap gap-3 items-end">
                    <div><label class="block text-xs font-bold">Cycle (Days)</label><select wire:model.live="cycleDays" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="1">Daily (1)</option><option value="4">4-Day</option><option value="7">7-Day</option><option value="10">10-Day</option><option value="0">All</option></select></div>
                    <div><label class="block text-xs font-bold">Area</label><select wire:model.live="areaId" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="">All Areas</option>@foreach($areas as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
                    <div><label class="block text-xs font-bold">From</label><input type="date" wire:model.live="fromDate" class="rounded-lg border-gray-300 dark:bg-gray-800"></div>
                    <div><label class="block text-xs font-bold">To</label><input type="date" wire:model.live="toDate" class="rounded-lg border-gray-300 dark:bg-gray-800"></div>
                </div>
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Party</th><th class="p-2">Area / Route</th><th class="p-2">Salesman</th><th class="p-2 text-right">Cycle Bills</th><th class="p-2 text-right">Collected</th><th class="p-2 text-right">Balance</th></tr></thead>
                    <tbody>
                        @foreach($register as $r)
                            <tr class="border-t"><td class="p-2 font-bold">{{ $r['code'] }} - {{ $r['name'] }}</td><td class="p-2">{{ $r['area'] }} / {{ $r['route'] }}</td><td class="p-2">{{ $r['salesman'] }}</td><td class="p-2 text-right">Rs. {{ money($r['cycle_bills']) }}</td><td class="p-2 text-right">Rs. {{ money($r['collected']) }}</td><td class="p-2 text-right font-bold">Rs. {{ money($r['balance']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($activeTab === 'ageing')
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @foreach($ageing as $b)
                        <div class="p-3 rounded-xl border">
                            <div class="text-xs font-bold uppercase">{{ $b['bucket'] }} Days ({{ $b['count'] }} bills)</div>
                            <div class="text-lg font-extrabold">Rs. {{ money($b['amount']) }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="flex items-center gap-3 pt-2">
                    <span class="font-bold">{{ __('m11.absent_days') }}:</span>
                    <input type="number" wire:model.live="absentDays" class="w-24 rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                </div>
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Customer</th><th class="p-2">Mobile</th><th class="p-2">Last Sale</th><th class="p-2 text-right">Due</th></tr></thead>
                    <tbody>
                        @foreach($absent as $ab)
                            <tr class="border-t"><td class="p-2 font-bold">{{ $ab['code'] }} - {{ $ab['name'] }}</td><td class="p-2">{{ $ab['mobile'] }}</td><td class="p-2">{{ $ab['last_sale_date'] }} ({{ $ab['absent_days'] ?? '-' }}d)</td><td class="p-2 text-right">Rs. {{ money($ab['due']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($activeTab === 'followups')
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-2">
                    <select wire:model="followupPartyId" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="">-- Customer --</option>@foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                    <input type="date" wire:model="followupPromisedDate" class="rounded-lg border-gray-300 dark:bg-gray-800">
                    <input type="text" wire:model="followupNote" placeholder="Note..." class="rounded-lg border-gray-300 dark:bg-gray-800">
                    <button type="button" wire:click="addFollowup" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">Add Follow-Up</button>
                </div>
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Party</th><th class="p-2">Promised Date</th><th class="p-2">Note</th><th class="p-2">Status</th></tr></thead>
                    <tbody>
                        @foreach($followups as $fu)
                            <tr class="border-t"><td class="p-2 font-bold">{{ $fu->party?->name }}</td><td class="p-2">{{ dmy($fu->promised_date) }}</td><td class="p-2">{{ $fu->note }}</td><td class="p-2">{{ $fu->status?->label() }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($activeTab === 'bad_debts')
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-2">
                    <select wire:model="bdPartyId" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="">-- Customer --</option>@foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                    <input type="number" step="0.01" wire:model="bdAmount" placeholder="Amount" class="rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                    <input type="text" wire:model="bdReason" placeholder="Reason..." class="rounded-lg border-gray-300 dark:bg-gray-800">
                    <button type="button" wire:click="requestWriteOff" class="px-4 py-2 rounded-lg bg-rose-600 text-white font-bold">Request Write-Off</button>
                </div>
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">No</th><th class="p-2">Party</th><th class="p-2 text-right">Amount</th><th class="p-2">Reason</th><th class="p-2">Status</th><th class="p-2"></th></tr></thead>
                    <tbody>
                        @foreach($writeOffs as $wo)
                            <tr class="border-t"><td class="p-2 font-bold">{{ $wo->write_off_no }}</td><td class="p-2">{{ $wo->party?->name }}</td><td class="p-2 text-right">Rs. {{ money($wo->amount) }}</td><td class="p-2">{{ $wo->reason }}</td><td class="p-2">{{ $wo->approval_status?->label() }}</td><td class="p-2 text-right">@if($wo->approval_status === \App\Enums\ApprovalStatus::PENDING)<button type="button" wire:click="approveWriteOff({{ $wo->id }})" class="text-emerald-600 font-bold underline">Approve</button>@endif</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Receipt No</th><th class="p-2">Date</th><th class="p-2">Party</th><th class="p-2">Mode</th><th class="p-2 text-right">Amount</th></tr></thead>
                    <tbody>
                        @foreach($dayReceipts as $rc)
                            <tr class="border-t"><td class="p-2 font-bold">{{ $rc->receipt_no }}</td><td class="p-2">{{ dmy($rc->date) }}</td><td class="p-2">{{ $rc->party?->name }}</td><td class="p-2">{{ $rc->mode?->label() }}</td><td class="p-2 text-right">Rs. {{ money($rc->amount) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</x-filament-panels::page>
