<div class="space-y-4 max-w-xl mx-auto text-[15px]">
    <div class="bg-emerald-900 text-white p-4 rounded-2xl flex justify-between items-center">
        <div>
            <h1 class="text-lg font-extrabold">{{ __('m11.agent_view') }}</h1>
            <p class="text-xs text-emerald-200">{{ $customers->count() }} assigned parties</p>
        </div>
        @if($lastVoucherId)
            <a href="{{ route('billing.voucher', ['voucher' => $lastVoucherId, 'format' => '80mm']) }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-white text-emerald-900 font-bold text-xs">Print Last Receipt</a>
        @endif
    </div>

    <div class="space-y-2">
        @forelse($customers as $c)
            <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 flex justify-between items-center">
                <div>
                    <div class="font-extrabold">{{ $c->code }} - {{ $c->localizedName() }}</div>
                    <div class="text-xs text-slate-500">{{ $c->area?->name }} • {{ $c->mobile }}</div>
                </div>
                <button type="button" wire:click="openCollect({{ $c->id }})" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold text-sm">Collect</button>
            </div>
        @empty
            <div class="p-6 text-center text-slate-500 bg-white dark:bg-slate-900 rounded-2xl">No areas assigned to you.</div>
        @endforelse
    </div>

    @if($collectPartyId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-sm w-full p-5 space-y-3">
                <h3 class="font-extrabold">Collect Payment</h3>
                <select wire:model="collectMode" class="w-full rounded-xl border-slate-300 dark:bg-slate-800">
                    @foreach($modes as $m)<option value="{{ $m->value }}">{{ $m->label() }}</option>@endforeach
                </select>
                <input type="number" step="0.01" wire:model="collectAmount" placeholder="Amount Rs." class="w-full rounded-xl border-slate-300 dark:bg-slate-800 text-right font-bold text-lg">
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('collectPartyId', null)" class="px-4 py-2 rounded-xl border">Cancel</button>
                    <button type="button" wire:click="submitCollect" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold">Save</button>
                </div>
            </div>
        </div>
    @endif
</div>
