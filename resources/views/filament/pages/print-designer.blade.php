<x-filament-panels::page>
    <div class="space-y-6 text-[15px]">
        <div class="p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-xs font-semibold">
            {{ __('m09_m25.silent_print_note') }}
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            {{-- Print Format Designer --}}
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
                <h3 class="font-bold">{{ __('m09_m25.print_designer') }}</h3>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Document Type</label>
                        <select wire:model.live="docType" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                            @foreach($docTypes as $dt)<option value="{{ $dt->value }}">{{ $dt->label() }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Preset</label>
                        <div class="flex flex-wrap gap-1">
                            @foreach($presets as $pr)
                                <button type="button" wire:click="loadFormat({{ $pr->id }})" class="px-2.5 py-1 rounded text-xs font-bold {{ $selectedFormatId === $pr->id ? 'bg-primary-600 text-white' : 'bg-gray-100 dark:bg-gray-800' }}">{{ $pr->preset_name }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Paper Size</label>
                        <select wire:model="paperSize" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                            @foreach($paperSizes as $ps)<option value="{{ $ps->value }}">{{ $ps->label() }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Language</label>
                        <select wire:model="language" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                            <option value="bilingual">Bilingual (HI + EN)</option>
                            <option value="en">English</option>
                            <option value="hi">Hindi</option>
                        </select>
                    </div>
                    <div><label class="block text-xs font-bold mb-1">Font Size (px)</label><input type="number" wire:model="fontSize" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                    <div><label class="block text-xs font-bold mb-1">Copies</label><input type="number" wire:model="copiesCount" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                </div>
                <div class="flex gap-4 text-xs">
                    <label class="flex items-center gap-1"><input type="checkbox" wire:model="showDuplicateWatermark"> Duplicate Watermark</label>
                    <label class="flex items-center gap-1"><input type="checkbox" wire:model="showUpiQr"> UPI QR</label>
                    <label class="flex items-center gap-1"><input type="checkbox" wire:model="showBillQr"> Bill QR</label>
                </div>
                <div><label class="block text-xs font-bold mb-1">Footer Text</label><input type="text" wire:model="footerText" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                <div class="flex justify-end"><button type="button" wire:click="saveFormat" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">{{ __('app.save') }}</button></div>
            </div>

            {{-- Cheque Alignment Calibration --}}
            <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-3">
                <h3 class="font-bold">{{ __('m09_m25.cheque_calibration') }}</h3>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                    <div><label class="block font-bold">Date X (mm)</label><input type="number" step="0.5" wire:model="dateX" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                    <div><label class="block font-bold">Date Y (mm)</label><input type="number" step="0.5" wire:model="dateY" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                    <div><label class="block font-bold">Payee X (mm)</label><input type="number" step="0.5" wire:model="payeeX" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                    <div><label class="block font-bold">Payee Y (mm)</label><input type="number" step="0.5" wire:model="payeeY" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                    <div><label class="block font-bold">Words X (mm)</label><input type="number" step="0.5" wire:model="wordsX" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                    <div><label class="block font-bold">Words Y (mm)</label><input type="number" step="0.5" wire:model="wordsY" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                    <div><label class="block font-bold">Amount X (mm)</label><input type="number" step="0.5" wire:model="amountX" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                    <div><label class="block font-bold">Amount Y (mm)</label><input type="number" step="0.5" wire:model="amountY" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></div>
                </div>
                <div class="flex justify-between items-center pt-2">
                    @if($chequeLayoutId)
                        <a href="{{ route('billing.cheque', $chequeLayoutId) }}" target="_blank" class="px-4 py-2 rounded-lg bg-gray-800 text-white text-xs font-bold">Test Print Cheque</a>
                    @endif
                    <button type="button" wire:click="saveChequeLayout" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">{{ __('app.save') }}</button>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
