<div class="space-y-5">
    <div class="flex flex-wrap items-center gap-2 mb-4">
        @foreach ([
            'gst' => __('m19_m20.gst_registers'),
            'einvoice' => __('m19_m20.einvoice_eway'),
            'tds' => __('m19_m20.tds_tcs'),
            'mandi' => __('m19_m20.mandi_fee_enam'),
            'licences' => __('m19_m20.licences'),
        ] as $key => $label)
            <button type="button" wire:click="$set('activeTab', '{{ $key }}')"
                class="px-4 py-2 rounded-lg text-sm font-semibold {{ $activeTab === $key ? 'bg-primary-600 text-white' : 'bg-white border text-gray-700' }}">
                {{ $label }}
            </button>
        @endforeach

        <div class="ml-auto flex items-center gap-2">
            <input type="date" wire:model.live="fromDate" class="rounded-lg border-gray-300 text-sm" />
            <input type="date" wire:model.live="toDate" class="rounded-lg border-gray-300 text-sm" />
        </div>
    </div>

    @if ($activeTab === 'gst')
        <div class="space-y-4">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('tax.export.gstr1', ['from' => $fromDate, 'to' => $toDate]) }}" class="px-3 py-2 rounded-lg bg-emerald-600 text-white text-sm font-bold">{{ __('m19_m20.download_gstr1_json') }}</a>
                <a href="{{ route('tax.export.gstr3b', ['from' => $fromDate, 'to' => $toDate]) }}" class="px-3 py-2 rounded-lg bg-emerald-700 text-white text-sm font-bold">{{ __('m19_m20.download_gstr3b_json') }}</a>
                <a href="{{ route('tax.export.ca-pack', ['from' => $fromDate, 'to' => $toDate]) }}" class="px-3 py-2 rounded-lg bg-primary-600 text-white text-sm font-bold">{{ __('m19_m20.download_ca_pack') }}</a>
                <a href="{{ route('tax.export.tally-xml', ['from' => $fromDate, 'to' => $toDate]) }}" class="px-3 py-2 rounded-lg bg-slate-800 text-white text-sm font-bold">{{ __('m19_m20.download_tally_xml') }}</a>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 bg-white p-4 rounded-xl border text-sm">
                <div><div class="text-gray-500">Outward Taxable</div><div class="text-lg font-bold">Rs {{ money($gstr3b['outward_taxable']) }}</div></div>
                <div><div class="text-gray-500">Output GST (CGST+SGST+IGST)</div><div class="text-lg font-bold">Rs {{ money($gstr3b['outward_total_gst']) }}</div></div>
                <div><div class="text-gray-500">Input Tax Credit (ITC)</div><div class="text-lg font-bold">Rs {{ money($gstr3b['itc_available']) }}</div></div>
                <div><div class="text-gray-500">Net GST Payable</div><div class="text-lg font-bold text-primary-700">Rs {{ money($gstr3b['net_tax_payable']) }}</div></div>
            </div>

            <div class="bg-white p-4 rounded-xl border">
                <h3 class="font-bold mb-2">HSN Summary</h3>
                <div class="overflow-x-auto">
<table class="w-full text-sm">
                    <thead class="bg-gray-50"><tr><th class="p-2 text-left">HSN</th><th class="p-2 text-right">Qty</th><th class="p-2 text-right">Taxable</th><th class="p-2 text-right">CGST</th><th class="p-2 text-right">SGST</th><th class="p-2 text-right">IGST</th></tr></thead>
                    <tbody class="divide-y">
                        @foreach ($gstr1['hsn'] as $h)
                            <tr><td class="p-2">{{ $h['hsn_code'] }}</td><td class="p-2 text-right">{{ $h['qty'] }}</td><td class="p-2 text-right">{{ money($h['taxable_value']) }}</td><td class="p-2 text-right">{{ money($h['cgst']) }}</td><td class="p-2 text-right">{{ money($h['sgst']) }}</td><td class="p-2 text-right">{{ money($h['igst']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
</div>
            </div>
        </div>
    @elseif ($activeTab === 'einvoice')
        <div class="bg-white p-4 rounded-xl border">
            <div class="overflow-x-auto">
<table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="p-2 text-left">Type</th><th class="p-2 text-left">Doc No</th><th class="p-2 text-left">Status</th><th class="p-2 text-left">IRN / EWB</th><th class="p-2 text-right">Action</th></tr></thead>
                <tbody class="divide-y">
                    @foreach ($gspLogs as $log)
                        <tr>
                            <td class="p-2">{{ strtoupper($log->doc_type) }}</td>
                            <td class="p-2">{{ $log->doc_no }}</td>
                            <td class="p-2 font-bold">{{ $log->status }}</td>
                            <td class="p-2 text-xs font-mono">{{ $log->irn ?? $log->eway_bill_no ?? $log->error_message }}</td>
                            <td class="p-2 text-right">
                                @if ($log->status === 'failed')
                                    <button type="button" wire:click="retryLog({{ $log->id }})" class="px-2 py-1 rounded bg-amber-100 text-xs font-bold">{{ __('m19_m20.retry') }}</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
</div>
        </div>
    @elseif ($activeTab === 'tds')
        <div class="bg-white p-4 rounded-xl border space-y-4">
            <div class="grid grid-cols-2 md:grid-cols-5 gap-2 items-end">
                <input type="text" wire:model="tdsCode" placeholder="Section (e.g. 194C)" class="rounded-lg border-gray-300 text-sm" />
                <input type="text" wire:model="tdsName" placeholder="Description" class="rounded-lg border-gray-300 text-sm" />
                <input type="number" step="0.01" wire:model="tdsRate" placeholder="Rate %" class="rounded-lg border-gray-300 text-sm" />
                <input type="number" step="0.01" wire:model="tdsThreshold" placeholder="Threshold" class="rounded-lg border-gray-300 text-sm" />
                <button type="button" wire:click="saveTdsSection" class="px-3 py-2 rounded-lg bg-primary-600 text-white text-sm font-bold">Add TDS Section</button>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-2 items-end">
                <select wire:model="tdsSectionId" class="rounded-lg border-gray-300 text-sm"><option value="">Section</option>@foreach ($tdsSections as $sec) <option value="{{ $sec->id }}">{{ $sec->code }} ({{ $sec->rate_percent }}%)</option> @endforeach</select>
                <select wire:model="tdsPartyId" class="rounded-lg border-gray-300 text-sm"><option value="">Party</option>@foreach ($parties as $p) <option value="{{ $p->id }}">{{ $p->display_name }}</option> @endforeach</select>
                <input type="number" step="0.01" wire:model="tdsGrossAmount" placeholder="Gross Amount" class="rounded-lg border-gray-300 text-sm" />
                <button type="button" wire:click="saveTdsDeduction" class="px-3 py-2 rounded-lg bg-emerald-600 text-white text-sm font-bold">Deduct TDS</button>
            </div>
            <div class="overflow-x-auto">
<table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="p-2 text-left">Date</th><th class="p-2 text-left">Party</th><th class="p-2 text-left">Section</th><th class="p-2 text-right">Gross</th><th class="p-2 text-right">TDS</th></tr></thead>
                <tbody class="divide-y">
                    @foreach ($tdsDeductions as $d)
                        <tr><td class="p-2">{{ dmy($d->date) }}</td><td class="p-2">{{ $d->party?->display_name }}</td><td class="p-2">{{ $d->section?->code }}</td><td class="p-2 text-right">{{ money($d->gross_amount) }}</td><td class="p-2 text-right">{{ money($d->tds_amount) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
</div>
        </div>
    @elseif ($activeTab === 'mandi')
        <div class="bg-white p-4 rounded-xl border space-y-3">
            <div class="flex items-center justify-between">
                <div class="font-bold">{{ $mandiReturn['template'] }} ({{ $mandiReturn['state'] }}) — Total Fee: Rs {{ money($mandiReturn['total_fee']) }}</div>
                <a href="{{ route('tax.export.enam-csv', ['from' => $fromDate, 'to' => $toDate]) }}" class="px-3 py-2 rounded-lg bg-emerald-600 text-white text-sm font-bold">{{ __('m19_m20.download_enam_csv') }}</a>
            </div>
            <div class="overflow-x-auto">
<table class="w-full text-sm">
                <thead class="bg-gray-50"><tr>@foreach ($mandiReturn['columns'] as $col) <th class="p-2 text-left">{{ $col }}</th> @endforeach</tr></thead>
                <tbody class="divide-y">
                    @foreach ($mandiReturn['rows'] as $row)
                        <tr>@foreach ($row as $val) <td class="p-2">{{ $val }}</td> @endforeach</tr>
                    @endforeach
                </tbody>
            </table>
</div>
        </div>
    @else
        <div class="bg-white p-4 rounded-xl border space-y-4">
            <div class="grid grid-cols-2 md:grid-cols-5 gap-2 items-end">
                <select wire:model="licenceType" class="rounded-lg border-gray-300 text-sm">
                    <option value="mandi_licence">Mandi Licence</option>
                    <option value="gst_registration">GST Registration</option>
                    <option value="fssai">FSSAI</option>
                    <option value="other">Other</option>
                </select>
                <input type="text" wire:model="licenceNo" placeholder="Licence No" class="rounded-lg border-gray-300 text-sm" />
                <input type="date" wire:model="licenceExpiry" class="rounded-lg border-gray-300 text-sm" />
                <input type="number" wire:model="licenceReminderDays" class="rounded-lg border-gray-300 text-sm" />
                <button type="button" wire:click="saveLicence" class="px-3 py-2 rounded-lg bg-primary-600 text-white text-sm font-bold">Save Licence</button>
            </div>
            <div class="overflow-x-auto">
<table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="p-2 text-left">Type</th><th class="p-2 text-left">No</th><th class="p-2 text-left">Expiry</th></tr></thead>
                <tbody class="divide-y">
                    @foreach ($licences as $lic)
                        <tr><td class="p-2">{{ $lic->licence_type }}</td><td class="p-2">{{ $lic->licence_no }}</td><td class="p-2">{{ dmy($lic->expiry_date) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
</div>
        </div>
    @endif
</div>
