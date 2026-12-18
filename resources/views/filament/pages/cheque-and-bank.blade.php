<x-filament-panels::page>
    <div class="space-y-4 text-[15px]">
        <div class="flex flex-wrap gap-2">
            @foreach([
                'cheques' => __('m13_m14.tab_cheques'),
                'brs' => __('m13_m14.tab_brs'),
            ] as $tab => $label)
                <button type="button" wire:click="$set('activeTab', '{{ $tab }}')" class="px-4 py-2 rounded-xl font-bold text-sm {{ $activeTab === $tab ? 'bg-primary-600 text-white' : 'bg-white dark:bg-gray-900 border' }}">{{ $label }}</button>
            @endforeach
        </div>

        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-4 overflow-x-auto">
            @if($activeTab === 'cheques')
                <div class="grid grid-cols-1 sm:grid-cols-6 gap-2">
                    <select wire:model="direction" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="received">Received</option><option value="issued">Issued</option></select>
                    <select wire:model="partyId" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="">-- Party --</option>@foreach($parties as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                    <input type="text" wire:model="chequeNo" placeholder="Cheque No" class="rounded-lg border-gray-300 dark:bg-gray-800">
                    <input type="date" wire:model="chequeDate" class="rounded-lg border-gray-300 dark:bg-gray-800">
                    <input type="number" step="0.01" wire:model="amount" placeholder="Amount" class="rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                    <button type="button" wire:click="addCheque" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">Add Cheque</button>
                </div>
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">No</th><th class="p-2">Date</th><th class="p-2">Party</th><th class="p-2 text-right">Amount</th><th class="p-2">Status</th><th class="p-2"></th></tr></thead>
                    <tbody>
                        @foreach($cheques as $ch)
                            <tr class="border-t">
                                <td class="p-2 font-bold">{{ $ch->cheque_no }}</td>
                                <td class="p-2">{{ dmy($ch->cheque_date) }}</td>
                                <td class="p-2">{{ $ch->party?->name ?? '-' }}</td>
                                <td class="p-2 text-right">Rs. {{ money($ch->amount) }}</td>
                                <td class="p-2">{{ $ch->status?->label() }}</td>
                                <td class="p-2 text-right space-x-2 text-xs">
                                    @if(in_array($ch->status?->value, ['received', 'deposited'], true))
                                        <button type="button" wire:click="clearCheque({{ $ch->id }})" class="text-emerald-600 font-bold underline">Clear</button>
                                        <button type="button" wire:click="bounceCheque({{ $ch->id }})" class="text-rose-600 font-bold underline">Bounce</button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="space-y-3">
                    <div class="flex gap-3 items-center">
                        <select wire:model.live="bankId" class="rounded-lg border-gray-300 dark:bg-gray-800">@foreach($banks as $b)<option value="{{ $b->id }}">{{ $b->name }} ({{ $b->account_no }})</option>@endforeach</select>
                        @if($brs)
                            <span class="text-xs font-bold">Statement Net: Rs. {{ money($brs['statement_total']) }} | Reconciled: {{ $brs['reconciled_count'] }} | Unreconciled: {{ $brs['unreconciled_count'] }} (Rs. {{ money($brs['unreconciled_total']) }})</span>
                        @endif
                    </div>
                    <textarea wire:model="bankCsv" rows="3" placeholder="date,description,ref_no,debit,credit" class="w-full rounded-lg border-gray-300 dark:bg-gray-800 text-xs font-mono"></textarea>
                    <button type="button" wire:click="importCsv" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold text-sm">Import Bank CSV</button>
                    @if($brs)
                        <table class="w-full text-sm">
                            <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Date</th><th class="p-2">Desc</th><th class="p-2 text-right">Debit</th><th class="p-2 text-right">Credit</th><th class="p-2">Status</th><th class="p-2"></th></tr></thead>
                            <tbody>
                                @foreach($brs['lines'] as $ln)
                                    <tr class="border-t">
                                        <td class="p-2">{{ dmy($ln->statement_date) }}</td>
                                        <td class="p-2">{{ $ln->description }}</td>
                                        <td class="p-2 text-right">{{ money($ln->debit) }}</td>
                                        <td class="p-2 text-right">{{ money($ln->credit) }}</td>
                                        <td class="p-2">{{ $ln->is_reconciled ? 'Reconciled' : 'Unreconciled' }}</td>
                                        <td class="p-2 text-right">@if(! $ln->is_reconciled)<button type="button" wire:click="reconcile({{ $ln->id }})" class="text-primary-600 font-bold text-xs underline">Reconcile</button>@endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
