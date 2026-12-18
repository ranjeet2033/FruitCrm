<x-filament-panels::page>
    <div class="space-y-4 text-[15px]">
        @if($dueReminders->isNotEmpty())
            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900">
                <div class="font-bold">Due Recurring Expenses ({{ $dueReminders->count() }})</div>
                <div class="text-xs mt-1 space-y-1">
                    @foreach($dueReminders as $rem)
                        <div class="flex justify-between items-center">
                            <span>{{ $rem->title }} (Due: {{ dmy($rem->next_due_date) }}) — Rs. {{ money($rem->amount) }}</span>
                            <button type="button" wire:click="payRecurring({{ $rem->id }})" class="px-2.5 py-1 rounded bg-amber-600 text-white font-bold">Pay Now</button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="flex flex-wrap gap-2">
            @foreach(['entry' => 'Expenses', 'recurring' => 'Recurring', 'reports' => 'Reports'] as $tab => $label)
                <button type="button" wire:click="$set('activeTab', '{{ $tab }}')" class="px-4 py-2 rounded-xl font-bold text-sm {{ $activeTab === $tab ? 'bg-primary-600 text-white' : 'bg-white dark:bg-gray-900 border' }}">{{ $label }}</button>
            @endforeach
        </div>

        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-4 overflow-x-auto">
            @if($activeTab === 'entry')
                <div class="grid grid-cols-1 sm:grid-cols-6 gap-2">
                    <input type="date" wire:model="date" class="rounded-lg border-gray-300 dark:bg-gray-800">
                    <select wire:model="expenseHeadId" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="">-- Head --</option>@foreach($heads as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach</select>
                    <select wire:model="paymentMode" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="cash">Cash</option><option value="bank">Bank</option><option value="upi">UPI</option><option value="petty_cash">Petty Cash</option></select>
                    <select wire:model="vehicleId" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="">-- Vehicle (Opt) --</option>@foreach($vehicles as $v)<option value="{{ $v->id }}">{{ $v->number }}</option>@endforeach</select>
                    <input type="number" step="0.01" wire:model="amount" placeholder="Amount" class="rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                    <button type="button" wire:click="saveExpense" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">Save</button>
                </div>
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">No</th><th class="p-2">Date</th><th class="p-2">Head</th><th class="p-2 text-right">Amount</th><th class="p-2">Status</th><th class="p-2"></th></tr></thead>
                    <tbody>
                        @foreach($expenses as $ex)
                            <tr class="border-t"><td class="p-2 font-bold">{{ $ex->expense_no }}</td><td class="p-2">{{ dmy($ex->date) }}</td><td class="p-2">{{ $ex->expenseHead?->name }}</td><td class="p-2 text-right">Rs. {{ money($ex->amount) }}</td><td class="p-2">{{ $ex->approval_status?->label() }}</td><td class="p-2 text-right">@if($ex->approval_status === $pendingStatus)<button type="button" wire:click="approve({{ $ex->id }})" class="text-emerald-600 font-bold underline">Approve</button>@endif</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($activeTab === 'recurring')
                <div class="grid grid-cols-1 sm:grid-cols-5 gap-2">
                    <input type="text" wire:model="recTitle" placeholder="Title (e.g. Shop Rent)" class="rounded-lg border-gray-300 dark:bg-gray-800">
                    <select wire:model="recHeadId" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="">-- Head --</option>@foreach($heads as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach</select>
                    <input type="number" step="0.01" wire:model="recAmount" placeholder="Amount" class="rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                    <input type="date" wire:model="recNextDueDate" class="rounded-lg border-gray-300 dark:bg-gray-800">
                    <button type="button" wire:click="saveRecurring" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">Add Recurring</button>
                </div>
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Title</th><th class="p-2">Head</th><th class="p-2 text-right">Amount</th><th class="p-2">Next Due</th></tr></thead>
                    <tbody>@foreach($recurrings as $rc)<tr class="border-t"><td class="p-2 font-bold">{{ $rc->title }}</td><td class="p-2">{{ $rc->expenseHead?->name }}</td><td class="p-2 text-right">Rs. {{ money($rc->amount) }}</td><td class="p-2">{{ dmy($rc->next_due_date) }}</td></tr>@endforeach</tbody>
                </table>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <h4 class="font-bold mb-2">Expense by Head</h4>
                        <table class="w-full text-sm"><tbody>@foreach($byHead as $bh)<tr class="border-t"><td class="p-2">{{ $bh->head_name }}</td><td class="p-2 text-right font-bold">Rs. {{ money($bh->total_amount) }}</td></tr>@endforeach</tbody></table>
                    </div>
                    <div>
                        <h4 class="font-bold mb-2">Vehicle-Wise Expense</h4>
                        <table class="w-full text-sm"><tbody>@foreach($byVehicle as $bv)<tr class="border-t"><td class="p-2">{{ $bv->vehicle_no }}</td><td class="p-2 text-right font-bold">Rs. {{ money($bv->total_amount) }}</td></tr>@endforeach</tbody></table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
