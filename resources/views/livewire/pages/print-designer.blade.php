<div class="space-y-6">
    {{-- Page Header --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('m09_m25.print_designer') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Configure thermal/A4/A5 bill formats and cheque alignment coordinates</p>
        </div>
        <a href="{{ route('settings.centre') }}"
           class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-sm font-semibold transition">
            &larr; Settings Centre
        </a>
    </div>

    {{-- Silent Print Note --}}
    <div class="p-4 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 text-blue-900 dark:text-blue-200 text-xs font-semibold">
        {{ __('m09_m25.silent_print_note') }}
    </div>

    {{-- Error Banner --}}
    @if ($errors->any())
        <div class="bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 rounded-xl p-4 text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Print Format Designer --}}
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ __('m09_m25.print_designer') }}</h2>
                @if ($selectedFormatId)
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                        Active Preset
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Document Type</label>
                    <select wire:model.live="docType" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                        @foreach($docTypes as $dt)
                            <option value="{{ $dt->value }}">{{ $dt->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Preset</label>
                    <div class="flex flex-wrap gap-1.5 pt-1">
                        @forelse($presets as $pr)
                            <button type="button" wire:click="loadFormat({{ $pr->id }})"
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $selectedFormatId === $pr->id ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700' }}">
                                {{ $pr->preset_name }}
                            </button>
                        @empty
                            <span class="text-xs text-slate-500 dark:text-slate-400">No preset yet — Save will create a default.</span>
                        @endforelse
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Paper Size</label>
                    <select wire:model="paperSize" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                        @foreach($paperSizes as $ps)
                            <option value="{{ $ps->value }}">{{ $ps->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Language</label>
                    <select wire:model="language" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                        <option value="bilingual">Bilingual (HI + EN)</option>
                        <option value="en">English</option>
                        <option value="hi">Hindi</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Font Size (px)</label>
                    <input type="number" min="8" max="36" wire:model="fontSize" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Copies</label>
                    <input type="number" min="1" max="10" wire:model="copiesCount" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Logo Position</label>
                    <select wire:model="logoPosition" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                        <option value="left">Left</option>
                        <option value="center">Center</option>
                        <option value="right">Right</option>
                        <option value="none">Hidden</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap gap-5 text-xs font-semibold text-slate-700 dark:text-slate-200 pt-1">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="showDuplicateWatermark" class="rounded border-slate-300 text-emerald-600 h-4 w-4" /> Duplicate Watermark
                </label>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="showUpiQr" class="rounded border-slate-300 text-emerald-600 h-4 w-4" /> UPI QR
                </label>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="showBillQr" class="rounded border-slate-300 text-emerald-600 h-4 w-4" /> Bill QR
                </label>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Header Text</label>
                <input type="text" wire:model="headerText" placeholder="Optional custom bill header..." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Footer Text</label>
                <input type="text" wire:model="footerText" placeholder="Thank you / Subject to Mandi Jurisdiction..." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
            </div>

            <div class="flex justify-end pt-2">
                <button type="button" wire:click="saveFormat" wire:loading.attr="disabled"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-sm font-bold shadow-sm transition">
                    {{ __('app.save') }}
                </button>
            </div>
        </div>

        {{-- Cheque Alignment Calibration --}}
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ __('m09_m25.cheque_calibration') }}</h2>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Cheque Bank Layout</label>
                <select wire:model.live="chequeLayoutId" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                    <option value="">-- Select Cheque Layout --</option>
                    @foreach($chequeLayouts as $cl)
                        <option value="{{ $cl->id }}">{{ $cl->bank_name ?? ('Layout #' . $cl->id) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Date X (mm)</label>
                    <input type="number" step="0.5" wire:model="dateX" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Date Y (mm)</label>
                    <input type="number" step="0.5" wire:model="dateY" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Payee X (mm)</label>
                    <input type="number" step="0.5" wire:model="payeeX" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Payee Y (mm)</label>
                    <input type="number" step="0.5" wire:model="payeeY" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Words X (mm)</label>
                    <input type="number" step="0.5" wire:model="wordsX" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Words Y (mm)</label>
                    <input type="number" step="0.5" wire:model="wordsY" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Amount X (mm)</label>
                    <input type="number" step="0.5" wire:model="amountX" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Amount Y (mm)</label>
                    <input type="number" step="0.5" wire:model="amountY" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm" />
                </div>
            </div>

            <div class="flex flex-wrap justify-between items-center gap-3 pt-2">
                @if($chequeLayoutId)
                    <a href="{{ route('billing.cheque', $chequeLayoutId) }}" target="_blank"
                       class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white text-xs font-bold transition">
                        Test Print Cheque
                    </a>
                @else
                    <span class="text-xs text-slate-500 dark:text-slate-400">No cheque layout available for this company.</span>
                @endif
                <button type="button" wire:click="saveChequeLayout" wire:loading.attr="disabled"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-sm font-bold shadow-sm transition">
                    {{ __('app.save') }}
                </button>
            </div>
        </div>
    </div>
</div>
