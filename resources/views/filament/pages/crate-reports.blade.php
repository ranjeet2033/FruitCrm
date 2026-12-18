<x-filament-panels::page>
    <div class="space-y-4 text-[15px]">
        <div class="flex flex-wrap gap-2">
            @foreach([
                'balances' => __('m10.tab_balances'),
                'ledger' => __('m10.tab_ledger'),
                'movement' => __('m10.tab_movement'),
                'lost' => __('m10.tab_lost'),
            ] as $tab => $label)
                <button type="button" wire:click="$set('activeTab', '{{ $tab }}')" class="px-3.5 py-2 rounded-xl font-bold text-sm {{ $activeTab === $tab ? 'bg-primary-600 text-white' : 'bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3 overflow-x-auto">
            @if($activeTab === 'balances')
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">{{ __('m10.party') }}</th><th class="p-2 text-right">Issued</th><th class="p-2 text-right">Received</th><th class="p-2 text-right">{{ __('m10.running_balance') }}</th><th class="p-2">{{ __('m10.age_days') }}</th><th class="p-2 text-right">{{ __('app.actions') }}</th></tr></thead>
                    <tbody>
                        @foreach($balances as $b)
                            <tr class="border-t">
                                <td class="p-2 font-bold">{{ $b['party_code'] }} - {{ $b['party_name'] }}</td>
                                <td class="p-2 text-right">{{ number_format((float)$b['issued'], 0) }}</td>
                                <td class="p-2 text-right">{{ number_format((float)$b['received'], 0) }}</td>
                                <td class="p-2 text-right font-extrabold">{{ number_format((float)$b['balance'], 0) }}</td>
                                <td class="p-2">{{ $b['age_days'] }} {{ __('m10.age_days') }}</td>
                                <td class="p-2 text-right space-x-2">
                                    <a href="{{ route('crates.statement.pdf', $b['party_id']) }}" target="_blank" class="text-primary-600 font-bold hover:underline">PDF</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($activeTab === 'ledger')
                <div class="flex flex-wrap gap-3 items-center">
                    <select wire:model.live="selectedPartyId" class="rounded-lg border-gray-300 dark:bg-gray-800">
                        <option value="">-- {{ __('m10.party') }} --</option>
                        @foreach($parties as $p)<option value="{{ $p->id }}">{{ $p->code }} - {{ $p->localizedName() }}</option>@endforeach
                    </select>
                    @if($selectedPartyId)
                        <a href="{{ route('crates.statement.pdf', $selectedPartyId) }}" target="_blank" class="px-3.5 py-2 rounded-lg bg-gray-800 text-white text-xs font-bold">{{ __('m10.download_pdf') }}</a>
                        @if($whatsappUrl)
                            <a href="{{ $whatsappUrl }}" target="_blank" class="px-3.5 py-2 rounded-lg bg-emerald-600 text-white text-xs font-bold">{{ __('m10.whatsapp_share') }}</a>
                        @endif
                    @endif
                </div>
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Date</th><th class="p-2">Type</th><th class="p-2">Crate</th><th class="p-2 text-right">Issued</th><th class="p-2 text-right">Received</th><th class="p-2 text-right">{{ __('m10.running_balance') }}</th></tr></thead>
                    <tbody>
                        @foreach($ledger as $row)
                            <tr class="border-t"><td class="p-2">{{ dmy($row['date']) }}</td><td class="p-2">{{ $row['type'] }}</td><td class="p-2">{{ $row['crate_type'] }}</td><td class="p-2 text-right">{{ number_format((float)$row['issued'], 0) }}</td><td class="p-2 text-right">{{ number_format((float)$row['received'], 0) }}</td><td class="p-2 text-right font-bold">{{ number_format((float)$row['balance'], 0) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($activeTab === 'movement')
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Date</th><th class="p-2">Party</th><th class="p-2">Crate</th><th class="p-2">Type</th><th class="p-2 text-right">In / Out</th></tr></thead>
                    <tbody>
                        @foreach($movement as $row)
                            <tr class="border-t"><td class="p-2">{{ dmy($row->date) }}</td><td class="p-2">{{ $row->party?->localizedName() ?? 'Own' }}</td><td class="p-2">{{ $row->crateType?->name }}</td><td class="p-2">{{ $row->transaction_type?->label() }}</td><td class="p-2 text-right">{{ number_format((float)$row->received, 0) }} / {{ number_format((float)$row->issued, 0) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Date</th><th class="p-2">Party</th><th class="p-2">Crate</th><th class="p-2 text-right">Qty</th><th class="p-2 text-right">Charge (Rs.)</th></tr></thead>
                    <tbody>
                        @foreach($lost as $row)
                            <tr class="border-t"><td class="p-2">{{ dmy($row->date) }}</td><td class="p-2">{{ $row->party?->localizedName() ?? 'Own' }}</td><td class="p-2">{{ $row->crateType?->name }}</td><td class="p-2 text-right">{{ number_format((float)max((float)$row->received, (float)$row->issued), 0) }}</td><td class="p-2 text-right">Rs. {{ money($row->charge_amount) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</x-filament-panels::page>
