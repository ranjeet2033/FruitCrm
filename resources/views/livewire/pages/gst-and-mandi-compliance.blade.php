<div class="space-y-5 text-[15px]">
    {{-- Page Header --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-5 py-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-slate-100">{{ __('m19_m20.title') }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">GSTR-1 / GSTR-3B, CA Pack, Tally XML, E-Invoice/E-Way, TDS/TCS, Mandi Fee & Licences</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <input type="date" wire:model.live="fromDate" class="text-sm" />
            <input type="date" wire:model.live="toDate" class="text-sm" />
        </div>
    </div>

    {{-- Expiring Licences Reminder --}}
    @if($expiringLicences->isNotEmpty())
        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-900/20 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200 text-sm">
            <div class="font-extrabold">Expiring Licences ({{ $expiringLicences->count() }})</div>
            <div class="text-xs mt-1 space-y-0.5">
                @foreach($expiringLicences as $exp)
                    <div>{{ strtoupper(str_replace('_', ' ', $exp->licence_type)) }} — <strong>{{ $exp->licence_no }}</strong> (Expires: {{ dmy($exp->expiry_date) }})</div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Tabs --}}
    <div class="flex flex-wrap items-center gap-2">
        @foreach ([
            'gst' => __('m19_m20.gst_registers'),
            'einvoice' => __('m19_m20.einvoice_eway'),
            'tds' => __('m19_m20.tds_tcs'),
            'mandi' => __('m19_m20.mandi_fee_enam'),
            'licences' => __('m19_m20.licences'),
        ] as $key => $label)
            <button type="button" wire:click="$set('activeTab', '{{ $key }}')"
                class="px-4 py-2.5 rounded-xl text-sm font-bold transition cursor-pointer {{ $activeTab === $key ? 'bg-slate-900 dark:bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-emerald-500' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($activeTab === 'gst')
        <div class="space-y-4">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('tax.export.gstr1', ['from' => $fromDate, 'to' => $toDate]) }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition">⬇ {{ __('m19_m20.download_gstr1_json') }}</a>
                <a href="{{ route('tax.export.gstr3b', ['from' => $fromDate, 'to' => $toDate]) }}" class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-xs transition">⬇ {{ __('m19_m20.download_gstr3b_json') }}</a>
                <a href="{{ route('tax.export.ca-pack', ['from' => $fromDate, 'to' => $toDate]) }}" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-xs transition">⬇ {{ __('m19_m20.download_ca_pack') }}</a>
                <a href="{{ route('tax.export.tally-xml', ['from' => $fromDate, 'to' => $toDate]) }}" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold shadow-xs transition">⬇ {{ __('m19_m20.download_tally_xml') }}</a>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs">
                    <div class="text-xs font-bold uppercase text-slate-500">Outward Taxable</div>
                    <div class="text-lg font-extrabold tabular-nums mt-1">Rs {{ money($gstr3b['outward_taxable']) }}</div>
                </div>
                <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs">
                    <div class="text-xs font-bold uppercase text-slate-500">Output GST (CGST+SGST+IGST)</div>
                    <div class="text-lg font-extrabold tabular-nums mt-1">Rs {{ money($gstr3b['outward_total_gst']) }}</div>
                </div>
                <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs">
                    <div class="text-xs font-bold uppercase text-slate-500">Input Tax Credit (ITC)</div>
                    <div class="text-lg font-extrabold tabular-nums mt-1">Rs {{ money($gstr3b['itc_available']) }}</div>
                </div>
                <div class="bg-emerald-900 text-white p-4 rounded-2xl shadow-xs">
                    <div class="text-xs font-bold uppercase text-emerald-200">Net GST Payable</div>
                    <div class="text-lg font-extrabold tabular-nums mt-1">Rs {{ money($gstr3b['net_tax_payable']) }}</div>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
                <h3 class="font-extrabold text-slate-900 dark:text-slate-100">HSN Summary</h3>
                <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                            <tr><th class="p-3 text-left">HSN</th><th class="p-3 text-right">Qty</th><th class="p-3 text-right">Taxable</th><th class="p-3 text-right">CGST</th><th class="p-3 text-right">SGST</th><th class="p-3 text-right">IGST</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($gstr1['hsn'] as $h)
                                <tr><td class="p-3 font-mono text-xs font-bold">{{ $h['hsn_code'] }}</td><td class="p-3 text-right tabular-nums">{{ $h['qty'] }}</td><td class="p-3 text-right tabular-nums">{{ money($h['taxable_value']) }}</td><td class="p-3 text-right tabular-nums">{{ money($h['cgst']) }}</td><td class="p-3 text-right tabular-nums">{{ money($h['sgst']) }}</td><td class="p-3 text-right tabular-nums">{{ money($h['igst']) }}</td></tr>
                            @empty
                                <tr><td colspan="6" class="p-6 text-center text-slate-400">No HSN data in selected date range</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @elseif ($activeTab === 'einvoice')
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            @if (! ($liveGspConfigured ?? false))
                <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200 text-sm">
                    <div class="font-extrabold">Live GSP Integration: Configuration Required (Sandbox Mode)</div>
                    <div class="text-xs mt-1">No live NIC/IRP GSP client or credentials are configured. Identifiers prefixed with <code>SANDBOX-</code> are synthetic test values and are not valid for government portal filing.</div>
                </div>
            @endif
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                        <tr><th class="p-3 text-left">Type</th><th class="p-3 text-left">Doc No</th><th class="p-3 text-left">Status</th><th class="p-3 text-left">IRN / EWB</th><th class="p-3 text-right">Action</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($gspLogs as $log)
                            @php
                                $ident = $log->irn ?? $log->eway_bill_no;
                                $isSandbox = $log->provider === 'sandbox' || ($ident && str_starts_with((string) $ident, 'SANDBOX-'));
                            @endphp
                            <tr>
                                <td class="p-3 font-bold">{{ strtoupper($log->doc_type) }}</td>
                                <td class="p-3 font-mono text-xs">{{ $log->doc_no }}</td>
                                <td class="p-3">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $log->status === 'failed' ? 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' }}">{{ $log->status }}</span>
                                    @if ($isSandbox)
                                        <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 dark:bg-amber-900/40 dark:text-amber-200">SANDBOX</span>
                                    @endif
                                </td>
                                <td class="p-3 text-xs font-mono">{{ $ident ?? $log->error_message }}</td>
                                <td class="p-3 text-right">
                                    @if ($log->status === 'failed')
                                        <button type="button" wire:click="retryLog({{ $log->id }})" class="px-2.5 py-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 text-xs font-bold cursor-pointer">{{ __('m19_m20.retry') }}</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-6 text-center text-slate-400">No e-invoice / e-way logs yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($activeTab === 'tds')
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            @error('tds')
                <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
            @enderror

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div><label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Section *</label><input type="text" wire:model="tdsCode" placeholder="e.g. 194C" class="w-full text-sm" /></div>
                <div><label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Description *</label><input type="text" wire:model="tdsName" placeholder="Description" class="w-full text-sm" /></div>
                <div><label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Rate %</label><input type="number" min="0" step="0.01" wire:model="tdsRate" class="w-full text-right tabular-nums text-sm" /></div>
                <div><label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Threshold</label><input type="number" min="0" step="0.01" wire:model="tdsThreshold" class="w-full text-right tabular-nums text-sm" /></div>
                <button type="button" wire:click="saveTdsSection" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-sm font-bold transition cursor-pointer disabled:opacity-60">Add TDS Section</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end pt-3 border-t border-slate-100 dark:border-slate-800">
                <div><label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">TDS Section *</label><select wire:model="tdsSectionId" class="w-full text-sm"><option value="">-- Section --</option>@foreach ($tdsSections as $sec) <option value="{{ $sec->id }}">{{ $sec->code }} ({{ $sec->rate_percent }}%)</option> @endforeach</select></div>
                <div><label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Party *</label><select wire:model="tdsPartyId" class="w-full text-sm"><option value="">-- Party --</option>@foreach ($parties as $p) <option value="{{ $p->id }}">{{ $p->display_name }}</option> @endforeach</select></div>
                <div><label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Gross Amount *</label><input type="number" min="0.01" step="0.01" wire:model="tdsGrossAmount" class="w-full text-right tabular-nums text-sm" /></div>
                <button type="button" wire:click="saveTdsDeduction" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition cursor-pointer disabled:opacity-60">Deduct TDS</button>
            </div>

            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                        <tr><th class="p-3 text-left">Date</th><th class="p-3 text-left">Party</th><th class="p-3 text-left">Section</th><th class="p-3 text-right">Gross</th><th class="p-3 text-right">TDS</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($tdsDeductions as $d)
                            <tr><td class="p-3">{{ dmy($d->date) }}</td><td class="p-3 font-semibold">{{ $d->party?->display_name }}</td><td class="p-3">{{ $d->section?->code }}</td><td class="p-3 text-right tabular-nums">{{ money($d->gross_amount) }}</td><td class="p-3 text-right tabular-nums font-bold">{{ money($d->tds_amount) }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="p-6 text-center text-slate-400">No TDS deductions recorded</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($activeTab === 'mandi')
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="font-extrabold text-slate-900 dark:text-slate-100">{{ $mandiReturn['template'] }} ({{ $mandiReturn['state'] }}) — Total Fee: <span class="text-emerald-700 dark:text-emerald-400">Rs {{ money($mandiReturn['total_fee']) }}</span></div>
                    <div class="text-xs text-slate-500 dark:text-slate-400">e-NAM Integration: CSV Export Ready (Direct e-NAM Portal API Sync: Configuration Required)</div>
                </div>
                <a href="{{ route('tax.export.enam-csv', ['from' => $fromDate, 'to' => $toDate]) }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">⬇ {{ __('m19_m20.download_enam_csv') }}</a>
            </div>
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                        <tr>@foreach ($mandiReturn['columns'] as $col) <th class="p-3 text-left">{{ $col }}</th> @endforeach</tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($mandiReturn['rows'] as $row)
                            <tr>@foreach ($row as $val) <td class="p-3">{{ $val }}</td> @endforeach</tr>
                        @empty
                            <tr><td colspan="{{ count($mandiReturn['columns']) }}" class="p-6 text-center text-slate-400">No mandi return records</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            @error('licence')
                <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-200 text-sm font-semibold">{{ $message }}</div>
            @enderror
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Type</label>
                    <select wire:model="licenceType" class="w-full text-sm">
                        <option value="mandi_licence">Mandi Licence</option>
                        <option value="gst_registration">GST Registration</option>
                        <option value="fssai">FSSAI</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div><label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Licence No *</label><input type="text" wire:model="licenceNo" placeholder="Licence No" class="w-full text-sm" /></div>
                <div><label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Expiry Date</label><input type="date" wire:model="licenceExpiry" class="w-full text-sm" /></div>
                <div><label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Reminder (Days)</label><input type="number" min="0" wire:model="licenceReminderDays" class="w-full text-sm text-right tabular-nums" /></div>
                <button type="button" wire:click="saveLicence" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition cursor-pointer disabled:opacity-60">Save Licence</button>
            </div>
            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-xs uppercase text-slate-500">
                        <tr><th class="p-3 text-left">Type</th><th class="p-3 text-left">No</th><th class="p-3 text-left">Expiry</th><th class="p-3 text-right">Reminder</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($licences as $lic)
                            <tr>
                                <td class="p-3 font-semibold uppercase text-xs">{{ str_replace('_', ' ', $lic->licence_type) }}</td>
                                <td class="p-3 font-mono text-xs font-bold">{{ $lic->licence_no }}</td>
                                <td class="p-3">{{ dmy($lic->expiry_date) }}</td>
                                <td class="p-3 text-right tabular-nums">{{ $lic->reminder_days }}d</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-6 text-center text-slate-400">No licences added yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
