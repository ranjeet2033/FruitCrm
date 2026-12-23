<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m23.title') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">WhatsApp, SMS & Email Bulk Reminders, Bilingual Templates, Delivery Logs & Opt-outs</p>
        </div>
        <span class="px-3 py-1.5 rounded-full text-xs font-extrabold {{ ($liveProviderConfigured ?? false) ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-amber-50 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200' }}">
            Driver: {{ strtoupper($messagingDriver ?? 'log') }} {{ ($liveProviderConfigured ?? false) ? '(Live Configured)' : '(Sandbox / Configuration Required)' }}
        </span>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2">
        @foreach (['bulk' => __('m23.bulk_send'), 'templates' => __('m23.templates'), 'logs' => __('m23.delivery_log'), 'optouts' => __('m23.optouts')] as $key => $label)
            <button type="button" wire:click="$set('activeTab', '{{ $key }}')"
                class="px-4 py-2.5 rounded-xl text-sm font-bold transition cursor-pointer {{ $activeTab === $key ? 'bg-slate-900 dark:bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-emerald-500' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($activeTab === 'bulk')
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            @error('bulk')
                <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
            @enderror

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Channel</label>
                    <select wire:model.live="channel" class="w-full text-sm">
                        <option value="whatsapp">WhatsApp</option>
                        <option value="sms">SMS</option>
                        <option value="email">Email</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Area Filter</label>
                    <select wire:model.live="areaId" class="w-full text-sm">
                        <option value="">{{ __('m23.select_area') }}</option>
                        @foreach ($areas as $a) <option value="{{ $a->id }}">{{ $a->name }}</option> @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Template</label>
                    <select wire:model.live="selectedTemplateId" class="w-full text-sm">
                        <option value="">Custom Body</option>
                        @foreach ($templates as $t) <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->language }})</option> @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Test Party</label>
                    <select wire:model.live="testPartyId" class="w-full text-sm">
                        <option value="">-- Test Party --</option>
                        @foreach ($parties as $p) <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->code }})</option> @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Message Body (Variables: {party_name}, {amount}, {bill_no})</label>
                <textarea wire:model.live="messageBody" rows="3" class="w-full text-sm"></textarea>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-sm">
                <div class="text-xs font-bold uppercase text-slate-500 mb-1">{{ __('m23.preview') }}</div>
                <div class="text-slate-900 dark:text-slate-100">{{ $preview }}</div>
            </div>

            <div class="flex flex-wrap gap-2 pt-1">
                <button type="button" wire:click="sendBulk" wire:confirm="Queue bulk message to all matching active parties?" wire:loading.attr="disabled" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs transition cursor-pointer disabled:opacity-60">{{ __('m23.send_bulk') }}</button>
                <button type="button" wire:click="sendTest" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-sm font-bold transition cursor-pointer disabled:opacity-60">{{ __('m23.send_test') }}</button>
                <a href="{{ $waMeUrl }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-bold transition">💬 {{ __('m23.share_wame') }}</a>
            </div>
        </div>
    @elseif ($activeTab === 'templates')
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            @error('template')
                <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
            @enderror

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <div><label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Name *</label><input type="text" wire:model="tplName" placeholder="Name" class="w-full text-sm" /></div>
                <div><label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Code *</label><input type="text" wire:model="tplCode" placeholder="Code (e.g. due_reminder)" class="w-full text-sm" /></div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Language</label>
                    <select wire:model="tplLang" class="w-full text-sm"><option value="hi">Hindi</option><option value="en">English</option></select>
                </div>
                <button type="button" wire:click="saveTemplate" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition cursor-pointer disabled:opacity-60">Save Template</button>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Template Body *</label>
                <textarea wire:model="tplBody" rows="2" placeholder="नमस्ते {party_name}, आपका बकाया Rs {amount} है।" class="w-full text-sm"></textarea>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                        <tr><th class="p-3 text-left">Name</th><th class="p-3 text-left">Code</th><th class="p-3 text-left">Lang</th><th class="p-3 text-left">Body</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($templates as $t)
                            <tr><td class="p-3 font-semibold">{{ $t->name }}</td><td class="p-3 font-mono text-xs">{{ $t->code }}</td><td class="p-3 uppercase text-xs font-bold">{{ $t->language }}</td><td class="p-3">{{ $t->body }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="p-6 text-center text-slate-400">No message templates saved yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($activeTab === 'logs')
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <div class="flex flex-wrap gap-2 items-center">
                <input type="search" wire:model.live.debounce.200ms="logSearch" placeholder="Search party or recipient..." class="w-60 text-sm" />
                <select wire:model.live="logStatusFilter" class="text-sm">
                    <option value="">All Statuses</option>
                    <option value="queued">Queued</option>
                    <option value="sent">Sent</option>
                    <option value="failed">Failed</option>
                </select>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                        <tr><th class="p-3 text-left">Party</th><th class="p-3 text-left">Channel</th><th class="p-3 text-left">Recipient</th><th class="p-3 text-left">Status</th><th class="p-3 text-right">Action</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($logs as $l)
                            <tr>
                                <td class="p-3 font-semibold">{{ $l->party?->name ?? '-' }}</td>
                                <td class="p-3 uppercase text-xs font-bold">{{ $l->channel }}</td>
                                <td class="p-3 font-mono text-xs">{{ $l->recipient }}</td>
                                <td class="p-3">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $l->status === 'failed' ? 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' }}">{{ $l->status }}</span>
                                </td>
                                <td class="p-3 text-right">
                                    @if ($l->status === 'failed')
                                        <button type="button" wire:click="resendFailed({{ $l->id }})" class="px-2.5 py-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 text-xs font-bold cursor-pointer">{{ __('m23.resend_failed') }}</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-6 text-center text-slate-400">No message logs found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $logs->links() }}</div>
        </div>
    @else
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Party *</label>
                    <select wire:model="optoutPartyId" class="w-full text-sm"><option value="">-- Party --</option>@foreach ($parties as $p) <option value="{{ $p->id }}">{{ $p->name }}</option> @endforeach</select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Channel</label>
                    <select wire:model="optoutChannel" class="w-full text-sm"><option value="all">All</option><option value="whatsapp">WhatsApp</option><option value="sms">SMS</option></select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Reason</label>
                    <input type="text" wire:model="optoutReason" placeholder="Reason" class="w-full text-sm" />
                </div>
                <button type="button" wire:click="addOptout" class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold transition cursor-pointer">{{ __('m23.add_optout') }}</button>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                        <tr><th class="p-3 text-left">Party</th><th class="p-3 text-left">Channel</th><th class="p-3 text-left">Reason</th><th class="p-3 text-right">Action</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($optouts as $o)
                            <tr>
                                <td class="p-3 font-semibold">{{ $o->party?->name }}</td>
                                <td class="p-3 uppercase text-xs font-bold">{{ $o->channel }}</td>
                                <td class="p-3 text-slate-600 dark:text-slate-300">{{ $o->reason }}</td>
                                <td class="p-3 text-right">
                                    <button type="button" wire:click="removeOptout({{ $o->id }})" wire:confirm="Remove opt-out for {{ $o->party?->name }}?" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-xs font-bold cursor-pointer">Remove</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-6 text-center text-slate-400">No opted-out parties</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
