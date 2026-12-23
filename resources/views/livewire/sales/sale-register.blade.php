<div class="space-y-4 text-[15px]">
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white">{{ __('m06.sale_register') }}</h1>
            <div class="mt-1 flex flex-wrap items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                <span>Total: <strong class="text-slate-900 dark:text-white tabular-nums">Rs. {{ money($dayTotal) }}</strong></span>
                <span>• Paid: <strong class="text-emerald-700 dark:text-emerald-400 tabular-nums">Rs. {{ money($dayPaid) }}</strong></span>
                <span>• Balance: <strong class="text-amber-700 dark:text-amber-400 tabular-nums">Rs. {{ money($dayBalance) }}</strong></span>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 no-print">
            <button type="button" wire:click="exportCsv" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 font-semibold text-sm hover:bg-slate-50 dark:hover:bg-slate-800">
                Export CSV
            </button>
            <x-mandi.print-button />
            @can('create', \App\Models\Sale::class)
                <a href="{{ route('sales.pos') }}" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-extrabold hover:bg-emerald-700 shadow-xs">+ {{ __('m06.quick_sale') }}</a>
            @endcan
        </div>
    </div>

    @if($errorBanner)
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 font-semibold">
            {{ $errorBanner }}
        </div>
    @endif

    <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-3 no-print">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Bill no, customer, mobile..." class="lg:col-span-2 rounded-xl border-slate-300 dark:bg-slate-800 text-sm">
            <input type="date" wire:model.live="fromDate" class="rounded-xl border-slate-300 dark:bg-slate-800 text-sm">
            <input type="date" wire:model.live="toDate" class="rounded-xl border-slate-300 dark:bg-slate-800 text-sm">
            <select wire:model.live="paymentMode" class="rounded-xl border-slate-300 dark:bg-slate-800 text-sm">
                <option value="">All Modes</option>
                @foreach($paymentModes as $pm)
                    <option value="{{ $pm->value }}">{{ $pm->label() }}</option>
                @endforeach
            </select>
            <select wire:model.live="status" class="rounded-xl border-slate-300 dark:bg-slate-800 text-sm">
                <option value="">All Status</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="text-slate-400 font-bold uppercase">Quick Filter:</span>
            <button type="button" wire:click="setDatePreset('today')" class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 font-semibold hover:bg-slate-100 dark:hover:bg-slate-800">Today</button>
            <button type="button" wire:click="setDatePreset('month')" class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 font-semibold hover:bg-slate-100 dark:hover:bg-slate-800">This Month</button>
            <button type="button" wire:click="setDatePreset('all')" class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 font-semibold hover:bg-slate-100 dark:hover:bg-slate-800">All Dates</button>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
        <table class="w-full text-sm">
            <thead>
                <tr>
                    <th class="text-left">{{ __('m06.bill_no') }}</th>
                    <th class="text-left">{{ __('m06.date') }}</th>
                    <th class="text-left">{{ __('m06.customer') }}</th>
                    <th class="text-left">{{ __('m06.payment_mode') }}</th>
                    <th class="text-right">{{ __('m06.grand_total') }}</th>
                    <th class="text-right">{{ __('m06.paid_amount') }}</th>
                    <th class="text-right">Balance</th>
                    <th class="text-left">{{ __('app.status') }}</th>
                    <th class="text-right no-print">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sales as $sale)
                    @php
                        $bal = max(0, (float) $sale->total - (float) $sale->paid_amount);
                        $statusBadge = match ($sale->status) {
                            \App\Enums\SaleStatus::CANCELLED => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300',
                            \App\Enums\SaleStatus::HELD => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300',
                            default => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300',
                        };
                    @endphp
                    <tr>
                        <td class="whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-mono text-xs font-bold border border-emerald-200 dark:border-emerald-800">
                                {{ $sale->bill_no }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap tabular-nums">{{ dmy($sale->date) }}</td>
                        <td class="font-semibold">{{ $sale->customer?->localizedName() ?? $sale->walk_in_name ?? 'Walk-in' }}</td>
                        <td class="text-xs uppercase font-semibold text-slate-600 dark:text-slate-300">{{ $sale->payment_mode?->label() }}</td>
                        <td class="text-right font-extrabold tabular-nums whitespace-nowrap">Rs. {{ money($sale->total) }}</td>
                        <td class="text-right tabular-nums whitespace-nowrap">Rs. {{ money($sale->paid_amount) }}</td>
                        <td class="text-right font-bold tabular-nums whitespace-nowrap {{ $bal > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-400' }}">Rs. {{ money($bal) }}</td>
                        <td class="whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $statusBadge }}">
                                {{ $sale->status?->label() }}
                            </span>
                        </td>
                        <td class="text-right space-x-1 whitespace-nowrap no-print">
                            <a href="{{ route('sales.print', ['sale' => $sale, 'format' => 'a5']) }}" target="_blank" title="{{ __('m06.reprint_a5') }}" class="inline-flex items-center gap-1 px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                A5
                            </a>
                            <a href="{{ route('sales.print', ['sale' => $sale, 'format' => '80mm']) }}" target="_blank" title="{{ __('m06.reprint_80mm') }}" class="inline-flex items-center px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50">
                                80mm
                            </a>
                            @if($sale->status !== \App\Enums\SaleStatus::CANCELLED)
                                @can('update', $sale)
                                    <a href="{{ route('sales.edit', $sale) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:border-emerald-500">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        {{ __('app.edit') }}
                                    </a>
                                @endcan
                                @can('delete', $sale)
                                    <button type="button" wire:click="cancelBill({{ $sale->id }})" wire:confirm="Cancel bill {{ $sale->bill_no }}?" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-bold">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        {{ __('app.cancel') }}
                                    </button>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="p-6 text-center text-slate-500">{{ __('m06.no_sales_found') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>

    <div>{{ $sales->links() }}</div>
</div>
