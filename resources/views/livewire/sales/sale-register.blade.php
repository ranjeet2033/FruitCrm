<div class="space-y-4 text-[15px]">
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
        <div>
            <h1 class="text-xl font-extrabold">{{ __('m06.sale_register') }}</h1>
            <div class="text-xs text-slate-500">Total: <strong>Rs. {{ money($dayTotal) }}</strong> • Paid: <strong>Rs. {{ money($dayPaid) }}</strong></div>
        </div>
        @can('create', \App\Models\Sale::class)
            <a href="{{ route('sales.pos') }}" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white font-extrabold hover:bg-emerald-700">+ {{ __('m06.quick_sale') }}</a>
        @endcan
    </div>

    <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-4 gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('m06.bill_no') }}..." class="rounded-xl border-slate-300 dark:bg-slate-800 py-2">
        <input type="date" wire:model.live="fromDate" class="rounded-xl border-slate-300 dark:bg-slate-800 py-2">
        <input type="date" wire:model.live="toDate" class="rounded-xl border-slate-300 dark:bg-slate-800 py-2">
        <select wire:model.live="status" class="rounded-xl border-slate-300 dark:bg-slate-800 py-2">
            <option value="">All Status</option>
            @foreach($statuses as $st)
                <option value="{{ $st->value }}">{{ $st->label() }}</option>
            @endforeach
        </select>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-slate-100 dark:bg-slate-800 text-left text-xs uppercase">
                    <th class="p-3">{{ __('m06.bill_no') }}</th>
                    <th class="p-3">{{ __('m06.date') }}</th>
                    <th class="p-3">{{ __('m06.customer') }}</th>
                    <th class="p-3">{{ __('m06.payment_mode') }}</th>
                    <th class="p-3 text-right">{{ __('m06.grand_total') }}</th>
                    <th class="p-3 text-right">{{ __('m06.paid_amount') }}</th>
                    <th class="p-3">{{ __('app.status') }}</th>
                    <th class="p-3 text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                @forelse($sales as $sale)
                    <tr>
                        <td class="p-3 font-extrabold text-emerald-700">{{ $sale->bill_no }}</td>
                        <td class="p-3">{{ dmy($sale->date) }}</td>
                        <td class="p-3">{{ $sale->customer?->localizedName() ?? $sale->walk_in_name ?? 'Walk-in' }}</td>
                        <td class="p-3">{{ $sale->payment_mode?->label() }}</td>
                        <td class="p-3 text-right font-extrabold">Rs. {{ money($sale->total) }}</td>
                        <td class="p-3 text-right">Rs. {{ money($sale->paid_amount) }}</td>
                        <td class="p-3">{{ $sale->status?->label() }}</td>
                        <td class="p-3 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('sales.print', ['sale' => $sale, 'format' => 'a5']) }}" target="_blank" class="font-semibold hover:underline">{{ __('m06.reprint_a5') }}</a>
                            <a href="{{ route('sales.print', ['sale' => $sale, 'format' => '80mm']) }}" target="_blank" class="font-semibold hover:underline">{{ __('m06.reprint_80mm') }}</a>
                            @if($sale->status !== \App\Enums\SaleStatus::CANCELLED)
                                @can('update', $sale)
                                    <a href="{{ route('sales.edit', $sale) }}" class="text-emerald-700 font-bold hover:underline">{{ __('app.edit') }}</a>
                                @endcan
                                @can('delete', $sale)
                                    <button type="button" wire:click="cancelBill({{ $sale->id }})" wire:confirm="Cancel bill {{ $sale->bill_no }}?" class="text-rose-600 font-bold hover:underline">{{ __('app.cancel') }}</button>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-6 text-center text-slate-500">{{ __('m06.no_sales_found') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $sales->links() }}</div>
</div>
