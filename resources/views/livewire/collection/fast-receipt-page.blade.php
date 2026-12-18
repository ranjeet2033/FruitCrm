<div
    x-data="{
        init() {
            window.addEventListener('open-print-receipt', (e) => {
                if (e.detail?.url) window.open(e.detail.url, '_blank');
            });
        }
    }"
    @keydown.window.f2.prevent="$wire.save(true)"
    class="space-y-4 text-[15px]"
>
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
        <h1 class="text-xl font-extrabold">{{ __('m11.fast_receipt') }}</h1>
        <div class="flex gap-2">
            <a href="{{ route('collection.agent') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 font-semibold text-sm">{{ __('m11.agent_view') }}</a>
            <a href="/admin/ugrahi-dashboard-page" class="px-3.5 py-2 rounded-xl border border-slate-300 font-semibold text-sm">{{ __('m11.ugrahi_dashboard') }}</a>
            <button type="button" wire:click="save(false)" class="px-4 py-2 rounded-xl bg-slate-800 text-white font-bold text-sm">{{ __('app.save') }}</button>
            <button type="button" wire:click="save(true)" class="px-5 py-2 rounded-xl bg-emerald-600 text-white font-extrabold text-sm">Save & Print (F2)</button>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <div><label class="block text-xs font-bold mb-1">Date</label><input type="date" wire:model="date" class="w-full rounded-xl border-slate-300 dark:bg-slate-800"></div>
        <div class="lg:col-span-2">
            <label class="block text-xs font-bold mb-1">{{ __('m06.customer') }}</label>
            <div class="flex gap-2">
                <input type="text" wire:model.live.debounce.200ms="partySearch" placeholder="Search..." class="w-1/2 rounded-xl border-slate-300 dark:bg-slate-800 text-sm">
                <select wire:model.live="partyId" autofocus class="w-1/2 rounded-xl border-slate-300 dark:bg-slate-800 font-bold text-sm">
                    <option value="">-- Select --</option>
                    @foreach($this->customers as $c)<option value="{{ $c->id }}">{{ $c->code }} - {{ $c->localizedName() }}</option>@endforeach
                </select>
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold mb-1">Mode</label>
            <select wire:model="mode" class="w-full rounded-xl border-slate-300 dark:bg-slate-800">@foreach($modes as $m)<option value="{{ $m->value }}">{{ $m->label() }}</option>@endforeach</select>
        </div>
        <div><label class="block text-xs font-bold mb-1">Amount (Rs.)</label><input type="number" step="0.01" wire:model.live.debounce.200ms="amount" class="w-full rounded-xl border-slate-300 dark:bg-slate-800 text-right font-extrabold text-lg"></div>
    </div>

    @if(! empty($allocations))
        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
            <h3 class="font-bold mb-2">Bill-Wise Allocation (Oldest First)</h3>
            <table class="w-full text-sm">
                <thead><tr class="bg-slate-100 dark:bg-slate-800 text-left text-xs uppercase"><th class="p-2">Bill No</th><th class="p-2">Date</th><th class="p-2 text-right">Pending</th><th class="p-2 text-right">Allocated (Rs.)</th></tr></thead>
                <tbody>
                    @foreach($allocations as $i => $al)
                        <tr class="border-t">
                            <td class="p-2 font-bold">{{ $al['bill_no'] }}</td>
                            <td class="p-2">{{ $al['bill_date'] }}</td>
                            <td class="p-2 text-right">Rs. {{ money($al['pending']) }}</td>
                            <td class="p-2 text-right"><input type="number" step="0.01" wire:model="allocations.{{ $i }}.allocated" class="w-32 rounded-lg border-slate-300 dark:bg-slate-800 text-right font-bold"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
