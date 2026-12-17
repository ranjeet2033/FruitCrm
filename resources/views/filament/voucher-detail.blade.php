<div class="space-y-4 text-sm">
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
        <div><strong>{{ __('m12.voucher_no') }}:</strong> {{ $voucher->voucher_no }}</div>
        <div><strong>{{ __('m12.date') }}:</strong> {{ dmy($voucher->date) }}</div>
        <div><strong>{{ __('m03.type') }}:</strong> {{ $voucher->type?->label() }}</div>
        <div><strong>{{ __('m02.status') }}:</strong> {{ $voucher->status?->label() }}</div>
    </div>

    @if($voucher->narration)
        <div class="text-gray-700 dark:text-gray-300"><strong>{{ __('m12.narration') }}:</strong> {{ $voucher->narration }}</div>
    @endif

    <table class="w-full text-left border">
        <thead class="bg-gray-50 dark:bg-gray-800">
            <tr>
                <th class="px-3 py-2">{{ __('m12.account') }}</th>
                <th class="px-3 py-2">{{ __('m12.party_bill') }}</th>
                <th class="px-3 py-2 text-right">{{ __('m12.debit') }}</th>
                <th class="px-3 py-2 text-right">{{ __('m12.credit') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @foreach($voucher->lines as $line)
                <tr>
                    <td class="px-3 py-2 font-semibold">{{ $line->account?->name }}</td>
                    <td class="px-3 py-2 text-xs text-gray-500">
                        {{ $line->party?->name ?? '-' }}
                        @if($line->bill_no) ({{ $line->bill_no }}) @endif
                    </td>
                    <td class="px-3 py-2 text-right tabular-nums">{{ (float)$line->debit > 0 ? money($line->debit) : '-' }}</td>
                    <td class="px-3 py-2 text-right tabular-nums">{{ (float)$line->credit > 0 ? money($line->credit) : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
