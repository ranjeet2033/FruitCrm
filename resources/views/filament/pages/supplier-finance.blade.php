<x-filament-panels::page>
    <div class="space-y-4 text-[15px]">
        <div class="flex flex-wrap gap-2">
            @foreach([
                'payments' => __('m13_m14.tab_payments'),
                'advances' => __('m13_m14.tab_advances'),
                'loans' => __('m13_m14.tab_loans'),
            ] as $tab => $label)
                <button type="button" wire:click="$set('activeTab', '{{ $tab }}')" class="px-4 py-2 rounded-xl font-bold text-sm {{ $activeTab === $tab ? 'bg-primary-600 text-white' : 'bg-white dark:bg-gray-900 border' }}">{{ $label }}</button>
            @endforeach
        </div>

        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-4 overflow-x-auto">
            @if($activeTab === 'payments')
                <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                    <select wire:model="supplierId" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="">-- Supplier --</option>@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
                    <select wire:model="payMode" class="rounded-lg border-gray-300 dark:bg-gray-800">@foreach($paymentModes as $pm)<option value="{{ $pm->value }}">{{ $pm->label() }}</option>@endforeach</select>
                    <input type="number" step="0.01" wire:model="payAmount" placeholder="Amount" class="rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                    <input type="text" wire:model="payRef" placeholder="Ref / UTR" class="rounded-lg border-gray-300 dark:bg-gray-800">
                    <div class="flex gap-2">
                        <button type="button" wire:click="payBulk" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">Pay</button>
                        <button type="button" wire:click="downloadNeft" class="px-3 py-2 rounded-lg bg-gray-800 text-white text-xs font-bold">NEFT CSV</button>
                    </div>
                </div>
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Patti</th><th class="p-2">Supplier</th><th class="p-2 text-right">Net Payable</th><th class="p-2 text-right">Paid</th></tr></thead>
                    <tbody>@foreach($unpaidPattis as $p)<tr class="border-t"><td class="p-2 font-bold">{{ $p->patti_no }}</td><td class="p-2">{{ $p->supplier?->name }}</td><td class="p-2 text-right">Rs. {{ money($p->net_payable) }}</td><td class="p-2 text-right">Rs. {{ money($p->paid_amount) }}</td></tr>@endforeach</tbody>
                </table>
            @elseif($activeTab === 'advances')
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <select wire:model="supplierId" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="">-- Supplier --</option>@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
                    <input type="number" step="0.01" wire:model="advAmount" placeholder="Amount" class="rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                    <input type="text" wire:model="advRemarks" placeholder="Remarks" class="rounded-lg border-gray-300 dark:bg-gray-800">
                    <button type="button" wire:click="giveAdvance" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">Give Advance</button>
                </div>
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">No</th><th class="p-2">Date</th><th class="p-2">Supplier</th><th class="p-2 text-right">Amount</th><th class="p-2 text-right">Adjusted</th></tr></thead>
                    <tbody>@foreach($advances as $a)<tr class="border-t"><td class="p-2 font-bold">{{ $a->advance_no }}</td><td class="p-2">{{ dmy($a->date) }}</td><td class="p-2">{{ $a->supplier?->name }}</td><td class="p-2 text-right">Rs. {{ money($a->amount) }}</td><td class="p-2 text-right">Rs. {{ money($a->adjusted_amount) }}</td></tr>@endforeach</tbody>
                </table>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <select wire:model="supplierId" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="">-- Supplier --</option>@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
                    <input type="number" step="0.01" wire:model="loanPrincipal" placeholder="Principal" class="rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                    <input type="number" step="0.01" wire:model="loanRate" placeholder="Rate %" class="rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                    <button type="button" wire:click="createLoan" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">Create Loan</button>
                </div>
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Loan No</th><th class="p-2">Supplier</th><th class="p-2 text-right">Principal</th><th class="p-2 text-right">Rate %</th><th class="p-2">Status</th></tr></thead>
                    <tbody>@foreach($loans as $l)<tr class="border-t"><td class="p-2 font-bold">{{ $l->loan_no }}</td><td class="p-2">{{ $l->supplier?->name }}</td><td class="p-2 text-right">Rs. {{ money($l->principal_amount) }}</td><td class="p-2 text-right">{{ $l->interest_rate_percent }}%</td><td class="p-2">{{ $l->status->value }}</td></tr>@endforeach</tbody>
                </table>
            @endif
        </div>
    </div>
</x-filament-panels::page>
