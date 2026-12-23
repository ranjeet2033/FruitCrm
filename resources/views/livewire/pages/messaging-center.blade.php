<div class="space-y-5">
    <div class="flex flex-wrap gap-2 mb-4">
        @foreach (['bulk' => __('m23.bulk_send'), 'templates' => __('m23.templates'), 'logs' => __('m23.delivery_log'), 'optouts' => __('m23.optouts')] as $key => $label)
            <button type="button" wire:click="$set('activeTab', '{{ $key }}')"
                class="px-4 py-2 rounded-lg text-sm font-semibold {{ $activeTab === $key ? 'bg-primary-600 text-white' : 'bg-white border text-gray-700' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($activeTab === 'bulk')
        <div class="bg-white p-4 rounded-xl border space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <select wire:model.live="channel" class="rounded-lg border-gray-300 text-sm">
                    <option value="whatsapp">WhatsApp</option>
                    <option value="sms">SMS</option>
                    <option value="email">Email</option>
                </select>
                <select wire:model.live="areaId" class="rounded-lg border-gray-300 text-sm">
                    <option value="">{{ __('m23.select_area') }}</option>
                    @foreach ($areas as $a) <option value="{{ $a->id }}">{{ $a->name }}</option> @endforeach
                </select>
                <select wire:model.live="selectedTemplateId" class="rounded-lg border-gray-300 text-sm">
                    <option value="">Custom Body</option>
                    @foreach ($templates as $t) <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->language }})</option> @endforeach
                </select>
                <select wire:model.live="testPartyId" class="rounded-lg border-gray-300 text-sm">
                    <option value="">Test Party</option>
                    @foreach ($parties as $p) <option value="{{ $p->id }}">{{ $p->name }}</option> @endforeach
                </select>
            </div>
            <textarea wire:model.live="messageBody" rows="3" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
            <div class="p-3 rounded-lg bg-gray-50 border text-sm">
                <div class="text-xs font-bold text-gray-500 mb-1">{{ __('m23.preview') }}</div>
                <div>{{ $preview }}</div>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="sendBulk" class="px-4 py-2 rounded-lg bg-primary-600 text-white text-sm font-bold">{{ __('m23.send_bulk') }}</button>
                <button type="button" wire:click="sendTest" class="px-4 py-2 rounded-lg bg-slate-700 text-white text-sm font-bold">{{ __('m23.send_test') }}</button>
                <a href="{{ $waMeUrl }}" target="_blank" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-bold">{{ __('m23.share_wame') }}</a>
            </div>
        </div>
    @elseif ($activeTab === 'templates')
        <div class="bg-white p-4 rounded-xl border space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-2">
                <input type="text" wire:model="tplName" placeholder="Name" class="rounded-lg border-gray-300 text-sm" />
                <input type="text" wire:model="tplCode" placeholder="Code (e.g. due_reminder)" class="rounded-lg border-gray-300 text-sm" />
                <select wire:model="tplLang" class="rounded-lg border-gray-300 text-sm"><option value="hi">Hindi</option><option value="en">English</option></select>
                <button type="button" wire:click="saveTemplate" class="px-3 py-2 rounded-lg bg-primary-600 text-white text-sm font-bold">Save Template</button>
            </div>
            <textarea wire:model="tplBody" rows="2" placeholder="नमस्ते {party_name}, आपका बकाया Rs {amount} है।" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
            <div class="overflow-x-auto">
<table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="p-2 text-left">Name</th><th class="p-2 text-left">Code</th><th class="p-2 text-left">Lang</th><th class="p-2 text-left">Body</th></tr></thead>
                <tbody class="divide-y">
                    @foreach ($templates as $t)
                        <tr><td class="p-2">{{ $t->name }}</td><td class="p-2">{{ $t->code }}</td><td class="p-2">{{ $t->language }}</td><td class="p-2">{{ $t->body }}</td></tr>
                    @endforeach
                </tbody>
            </table>
</div>
        </div>
    @elseif ($activeTab === 'logs')
        <div class="bg-white p-4 rounded-xl border space-y-3">
            <select wire:model.live="logStatusFilter" class="rounded-lg border-gray-300 text-sm">
                <option value="">All Statuses</option>
                <option value="queued">Queued</option>
                <option value="sent">Sent</option>
                <option value="failed">Failed</option>
            </select>
            <div class="overflow-x-auto">
<table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="p-2 text-left">Party</th><th class="p-2 text-left">Channel</th><th class="p-2 text-left">Recipient</th><th class="p-2 text-left">Status</th><th class="p-2 text-right">Action</th></tr></thead>
                <tbody class="divide-y">
                    @foreach ($logs as $l)
                        <tr>
                            <td class="p-2">{{ $l->party?->name ?? '-' }}</td>
                            <td class="p-2">{{ $l->channel }}</td>
                            <td class="p-2">{{ $l->recipient }}</td>
                            <td class="p-2 font-bold">{{ $l->status }}</td>
                            <td class="p-2 text-right">
                                @if ($l->status === 'failed')
                                    <button type="button" wire:click="resendFailed({{ $l->id }})" class="px-2 py-1 rounded bg-amber-100 text-xs font-bold">{{ __('m23.resend_failed') }}</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
</div>
        </div>
    @else
        <div class="bg-white p-4 rounded-xl border space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-2">
                <select wire:model="optoutPartyId" class="rounded-lg border-gray-300 text-sm"><option value="">Party</option>@foreach ($parties as $p) <option value="{{ $p->id }}">{{ $p->name }}</option> @endforeach</select>
                <select wire:model="optoutChannel" class="rounded-lg border-gray-300 text-sm"><option value="all">All</option><option value="whatsapp">WhatsApp</option><option value="sms">SMS</option></select>
                <input type="text" wire:model="optoutReason" placeholder="Reason" class="rounded-lg border-gray-300 text-sm" />
                <button type="button" wire:click="addOptout" class="px-3 py-2 rounded-lg bg-rose-600 text-white text-sm font-bold">{{ __('m23.add_optout') }}</button>
            </div>
            <div class="overflow-x-auto">
<table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="p-2 text-left">Party</th><th class="p-2 text-left">Channel</th><th class="p-2 text-left">Reason</th></tr></thead>
                <tbody class="divide-y">
                    @foreach ($optouts as $o)
                        <tr><td class="p-2">{{ $o->party?->name }}</td><td class="p-2">{{ $o->channel }}</td><td class="p-2">{{ $o->reason }}</td></tr>
                    @endforeach
                </tbody>
            </table>
</div>
        </div>
    @endif
</div>
