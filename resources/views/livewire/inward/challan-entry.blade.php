<div
    x-data="{
        webserialEnabled: @js($webserialEnabled),
        serialConnected: false,
        serialStatus: '',
        async connectScale() {
            if (!this.webserialEnabled) {
                this.serialStatus = @js(__('m04.scale_disabled'));
                return;
            }
            if (!('serial' in navigator)) {
                this.serialStatus = 'WebSerial not supported in this browser';
                return;
            }
            try {
                const port = await navigator.serial.requestPort();
                await port.open({ baudRate: 9600 });
                this.serialConnected = true;
                this.serialStatus = 'Scale Connected';
                const decoder = new TextDecoderStream();
                port.readable.pipeTo(decoder.writable);
                const reader = decoder.readable.getReader();
                while (true) {
                    const { value, done } = await reader.read();
                    if (done) break;
                    const match = value && value.match(/([0-9]+(?:\.[0-9]+)?)/);
                    if (match) {
                        $wire.set('scaleWeight', match[1]);
                    }
                }
            } catch (err) {
                this.serialStatus = err?.message || 'Scale error';
            }
        },
        handleGridKeydown(e) {
            if (e.key !== 'Enter') return;
            const cells = Array.from(this.$el.querySelectorAll('.grid-cell:not([disabled])'));
            const idx = cells.indexOf(e.target);
            if (idx === -1) return;
            e.preventDefault();
            if (idx + 1 < cells.length) {
                cells[idx + 1].focus();
                if (typeof cells[idx + 1].select === 'function') cells[idx + 1].select();
            } else {
                $wire.addRow().then(() => {
                    this.$nextTick(() => {
                        const updated = Array.from(this.$el.querySelectorAll('.grid-cell:not([disabled])'));
                        const firstNew = updated[idx + 1];
                        if (firstNew) firstNew.focus();
                    });
                });
            }
        }
    }"
    @keydown.window.f2.prevent="$wire.save(true)"
    @keydown.window.f3.prevent="$wire.resetForm()"
    @keydown.window.f4.prevent="$wire.openVehicleModal()"
    @keydown.window.escape="$wire.set('showVehicleModal', false)"
    class="space-y-4 text-[15px]"
>
    {{-- Top Action Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-xl font-extrabold text-slate-900 dark:text-white">
                    {{ $challanId ? __('m04.edit_challan') : __('m04.challan_entry') }}
                </h1>
                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                    {{ $challanNo }}
                </span>
                <span class="px-2.5 py-1 rounded-lg text-xs font-bold uppercase {{ $status === 'confirmed' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ __('m04.challan_status_' . $status) }}
                </span>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                {{ __('m04.shortcuts_hint') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('inward.challans.index') }}"
                class="px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"
            >
                {{ __('m04.challan_register') }}
            </a>
            <button
                type="button"
                wire:click="resetForm"
                class="px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"
            >
                {{ __('m04.new_challan') }}
            </button>
            @if($challanId)
                <a
                    href="{{ route('inward.challans.print', ['challan' => $challanId, 'format' => 'a5']) }}"
                    target="_blank"
                    class="px-3.5 py-2.5 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-700"
                >
                    {{ __('m04.print_a5') }}
                </a>
                <a
                    href="{{ route('inward.challans.print', ['challan' => $challanId, 'format' => '80mm']) }}"
                    target="_blank"
                    class="px-3.5 py-2.5 rounded-xl bg-slate-700 text-white font-semibold hover:bg-slate-600"
                >
                    {{ __('m04.print_80mm') }}
                </a>
            @endif
            <button
                type="button"
                wire:click="save(false)"
                wire:loading.attr="disabled"
                class="px-4 py-2.5 rounded-xl bg-amber-500 text-white font-bold hover:bg-amber-600"
            >
                {{ __('m04.save_draft') }}
            </button>
            <button
                type="button"
                wire:click="save(true)"
                wire:loading.attr="disabled"
                class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white font-extrabold hover:bg-emerald-700 shadow-sm"
            >
                {{ __('m04.save_confirm') }}
            </button>
        </div>
    </div>

    @if($errorBanner)
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 font-semibold">
            {{ $errorBanner }}
        </div>
    @endif

    {{-- Header + Weighing Scale --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <div class="lg:col-span-9 bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">{{ __('m04.date') }}</label>
                    <input type="date" wire:model="date" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-[15px] py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">{{ __('m04.time') }}</label>
                    <input type="time" wire:model="time" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-[15px] py-2">
                </div>
                <div class="sm:col-span-2">
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300">{{ __('m04.vehicle') }}</label>
                        <button type="button" wire:click="openVehicleModal" class="text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:underline">
                            {{ __('m04.new_vehicle') }}
                        </button>
                    </div>
                    <select wire:model.live="vehicleId" autofocus class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-[15px] py-2">
                        <option value="">{{ __('m04.select_vehicle') }}</option>
                        @foreach($this->vehicles as $v)
                            <option value="{{ $v->id }}">{{ $v->number }} @if($v->driver_name) ({{ $v->driver_name }}) @endif</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">{{ __('m04.driver_name') }}</label>
                    <input type="text" wire:model="driverName" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-[15px] py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">{{ __('m04.driver_mobile') }}</label>
                    <input type="text" wire:model="driverMobile" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-[15px] py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">{{ __('m04.source_place') }}</label>
                    <input type="text" wire:model="sourcePlace" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-[15px] py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">{{ __('m04.transporter') }}</label>
                    <select wire:model="transporterId" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-[15px] py-2">
                        <option value="">{{ __('m04.select_transporter') }}</option>
                        @foreach($this->transporters as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">{{ __('m04.freight_amount') }}</label>
                    <input type="number" step="0.01" wire:model="freightAmount" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-[15px] py-2 text-right">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">{{ __('m04.freight_paid_by') }}</label>
                    <select wire:model="freightPaidBy" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-[15px] py-2">
                        @foreach(\App\Enums\FreightPaidBy::cases() as $fp)
                            <option value="{{ $fp->value }}">{{ $fp->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">{{ __('m04.freight_paid_cash') }}</label>
                    <input type="number" step="0.01" wire:model="freightPaidCash" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-[15px] py-2 text-right">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">{{ __('m04.remarks') }}</label>
                    <input type="text" wire:model="remarks" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-[15px] py-2">
                </div>
            </div>
        </div>

        {{-- Weighing Scale + Summary --}}
        <div class="lg:col-span-3 space-y-3">
            <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold uppercase text-slate-500">{{ __('m04.weighing_scale') }}</span>
                    <button
                        type="button"
                        @click="connectScale()"
                        class="text-xs font-bold px-2 py-1 rounded-lg {{ $webserialEnabled ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}"
                    >
                        {{ __('m04.connect_scale') }}
                    </button>
                </div>
                <div class="flex gap-2">
                    <input
                        type="number"
                        step="0.001"
                        wire:model="scaleWeight"
                        placeholder="0.000"
                        class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xl font-extrabold text-right text-emerald-700 py-2"
                    >
                    <button
                        type="button"
                        wire:click="applyScaleWeight"
                        class="px-3 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold shrink-0 hover:bg-emerald-700"
                    >
                        {{ __('m04.apply_scale_weight') }}
                    </button>
                </div>
                <div x-show="serialStatus" x-text="serialStatus" class="text-xs text-slate-500 mt-1"></div>
            </div>

            <div class="bg-emerald-900 text-white p-4 rounded-2xl shadow-sm space-y-1.5">
                <div class="flex justify-between text-sm">
                    <span class="text-emerald-200">{{ __('m04.total_crates') }}</span>
                    <span class="font-extrabold">{{ number_format((float) $this->summary['crates'], 3) }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-emerald-200">{{ __('m04.total_net_weight') }}</span>
                    <span class="font-extrabold">{{ weight($this->summary['net_weight']) }} kg</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-emerald-200">{{ __('m04.total_advance') }}</span>
                    <span class="font-extrabold">Rs. {{ money($this->summary['advance']) }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Excel-like Line Grid --}}
    <div
        @keydown="handleGridKeydown($event)"
        class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm"
    >
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-extrabold text-slate-800 dark:text-white">{{ __('m04.line_grid_title') }}</h2>
            <button
                type="button"
                wire:click="addRow"
                class="px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold text-sm hover:bg-emerald-100"
            >
                + {{ __('m04.add_row') }}
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm border-collapse min-w-[1150px]">
                <thead>
                    <tr class="bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs uppercase">
                        <th class="p-2 border border-slate-200 dark:border-slate-700 w-10">#</th>
                        <th class="p-2 border border-slate-200 dark:border-slate-700 min-w-[180px]">{{ __('m04.supplier') }}</th>
                        <th class="p-2 border border-slate-200 dark:border-slate-700 min-w-[160px]">{{ __('m04.item') }}</th>
                        <th class="p-2 border border-slate-200 dark:border-slate-700 w-24">{{ __('m04.grade') }}</th>
                        <th class="p-2 border border-slate-200 dark:border-slate-700 w-28">{{ __('m04.purchase_mode') }}</th>
                        <th class="p-2 border border-slate-200 dark:border-slate-700 w-24 text-right">{{ __('m04.qty_units') }}</th>
                        <th class="p-2 border border-slate-200 dark:border-slate-700 w-28 text-right">{{ __('m04.gross_weight') }}</th>
                        <th class="p-2 border border-slate-200 dark:border-slate-700 w-24 text-right">{{ __('m04.tare_weight') }}</th>
                        <th class="p-2 border border-slate-200 dark:border-slate-700 w-28 text-right">{{ __('m04.net_weight') }}</th>
                        <th class="p-2 border border-slate-200 dark:border-slate-700 w-24 text-right">{{ __('m04.rate') }}</th>
                        <th class="p-2 border border-slate-200 dark:border-slate-700 w-28 text-right">{{ __('m04.amount') }}</th>
                        <th class="p-2 border border-slate-200 dark:border-slate-700 w-24 text-right">{{ __('m04.advance_given') }}</th>
                        <th class="p-2 border border-slate-200 dark:border-slate-700 w-16"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lines as $index => $line)
                        @php
                            $selectedItem = $this->items->firstWhere('id', (int) ($line['item_id'] ?? 0));
                            $grades = $selectedItem?->grades ?? collect();
                        @endphp
                        <tr
                            wire:key="challan-line-{{ $index }}"
                            @focusin="$wire.set('focusedRowIndex', {{ $index }})"
                            class="hover:bg-emerald-50/40 dark:hover:bg-slate-800/40"
                        >
                            <td class="p-1.5 border border-slate-200 dark:border-slate-700 text-center font-bold text-slate-500">
                                {{ $index + 1 }}
                                @if(! empty($line['lot_no']))
                                    <div class="text-[10px] text-emerald-700 font-bold">{{ $line['lot_no'] }}</div>
                                @endif
                            </td>
                            <td class="p-1 border border-slate-200 dark:border-slate-700">
                                <select wire:model="lines.{{ $index }}.supplier_id" class="grid-cell w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm py-1.5">
                                    <option value="">-- {{ __('m04.supplier') }} --</option>
                                    @foreach($this->suppliers as $s)
                                        <option value="{{ $s->id }}">{{ $s->code }} - {{ $s->localizedName() }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="p-1 border border-slate-200 dark:border-slate-700">
                                <select wire:model.live="lines.{{ $index }}.item_id" class="grid-cell w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm py-1.5">
                                    <option value="">-- {{ __('m04.item') }} --</option>
                                    @foreach($this->items as $it)
                                        <option value="{{ $it->id }}">{{ $it->localizedName() }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="p-1 border border-slate-200 dark:border-slate-700">
                                <select wire:model="lines.{{ $index }}.grade_id" class="grid-cell w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm py-1.5">
                                    <option value="">--</option>
                                    @foreach($grades as $g)
                                        <option value="{{ $g->id }}">{{ $g->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="p-1 border border-slate-200 dark:border-slate-700">
                                <select wire:model="lines.{{ $index }}.purchase_mode" class="grid-cell w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm py-1.5">
                                    @foreach(\App\Enums\PurchaseMode::cases() as $pm)
                                        <option value="{{ $pm->value }}">{{ $pm->label() }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="p-1 border border-slate-200 dark:border-slate-700">
                                <input type="number" step="0.001" wire:model.live="lines.{{ $index }}.qty_units" class="grid-cell w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm py-1.5 text-right font-bold">
                            </td>
                            <td class="p-1 border border-slate-200 dark:border-slate-700">
                                <input type="number" step="0.001" wire:model.live="lines.{{ $index }}.gross_weight" class="grid-cell w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm py-1.5 text-right font-bold">
                            </td>
                            <td class="p-1 border border-slate-200 dark:border-slate-700">
                                <input type="number" step="0.001" wire:model.live="lines.{{ $index }}.tare_weight" class="grid-cell w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm py-1.5 text-right">
                            </td>
                            <td class="p-1.5 border border-slate-200 dark:border-slate-700 text-right font-extrabold text-emerald-700 dark:text-emerald-400 bg-emerald-50/50 dark:bg-emerald-950/20">
                                {{ weight($line['net_weight'] ?? 0) }}
                            </td>
                            <td class="p-1 border border-slate-200 dark:border-slate-700">
                                <input type="number" step="0.01" wire:model.live="lines.{{ $index }}.rate" class="grid-cell w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm py-1.5 text-right">
                            </td>
                            <td class="p-1.5 border border-slate-200 dark:border-slate-700 text-right font-bold">
                                {{ money($line['amount'] ?? 0) }}
                            </td>
                            <td class="p-1 border border-slate-200 dark:border-slate-700">
                                <input type="number" step="0.01" wire:model="lines.{{ $index }}.advance_given" class="grid-cell w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm py-1.5 text-right">
                            </td>
                            <td class="p-1 border border-slate-200 dark:border-slate-700 text-center">
                                <button type="button" wire:click="removeRow({{ $index }})" class="text-rose-600 hover:text-rose-800 font-bold text-xs px-2 py-1">
                                    ✕
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Bottom Panels: Crates Received + Photos --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-slate-800 dark:text-white">{{ __('m04.crates_received_title') }}</h3>
                <button type="button" wire:click="addCrateRow" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200">
                    + {{ __('m04.add_crate_row') }}
                </button>
            </div>
            <div class="space-y-2">
                @foreach($crateEntries as $cIndex => $entry)
                    <div wire:key="crate-entry-{{ $cIndex }}" class="grid grid-cols-12 gap-2 items-center">
                        <div class="col-span-5">
                            <select wire:model="crateEntries.{{ $cIndex }}.crate_type_id" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm py-1.5">
                                <option value="">{{ __('m04.crate_type') }}</option>
                                @foreach($this->crateTypes as $ct)
                                    <option value="{{ $ct->id }}">{{ $ct->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-4">
                            <select wire:model="crateEntries.{{ $cIndex }}.supplier_id" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm py-1.5">
                                <option value="">{{ __('m04.supplier') }}</option>
                                @foreach($this->suppliers as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-2">
                            <input type="number" step="1" wire:model="crateEntries.{{ $cIndex }}.qty_received" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm py-1.5 text-right">
                        </div>
                        <div class="col-span-1 text-center">
                            <button type="button" wire:click="removeCrateRow({{ $cIndex }})" class="text-rose-600 font-bold">✕</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <h3 class="font-bold text-slate-800 dark:text-white mb-3">{{ __('m04.photos_title') }}</h3>
            <label class="block border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-xl p-4 text-center cursor-pointer hover:border-emerald-500">
                <span class="text-sm font-semibold text-emerald-700 dark:text-emerald-400">{{ __('m04.upload_photos') }}</span>
                <input type="file" wire:model="newPhotos" multiple accept="image/*" capture="environment" class="hidden">
            </label>

            @if($existingPhotos !== [] || $newPhotos !== [])
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach($existingPhotos as $photo)
                        <div class="relative w-20 h-20 rounded-xl overflow-hidden border border-slate-200">
                            <img src="{{ asset('storage/' . $photo['file_path']) }}" alt="" class="w-full h-full object-cover">
                            <button type="button" wire:click="removeExistingPhoto({{ $photo['id'] }})" class="absolute top-0.5 right-0.5 bg-rose-600 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">✕</button>
                        </div>
                    @endforeach
                    @foreach($newPhotos as $np)
                        <div class="w-20 h-20 rounded-xl overflow-hidden border border-emerald-400">
                            <img src="{{ $np->temporaryUrl() }}" alt="" class="w-full h-full object-cover">
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Create New Vehicle On-the-Fly Modal (F4) --}}
    @if($showVehicleModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 max-w-md w-full p-5 space-y-4 shadow-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-extrabold">{{ __('m04.new_vehicle') }}</h3>
                    <button type="button" wire:click="$set('showVehicleModal', false)" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ __('m04.vehicle_no') }} *</label>
                        <input type="text" wire:model="newVehicleNumber" placeholder="MP09AB1234" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 uppercase">
                        @error('newVehicleNumber') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold mb-1">{{ __('m04.vehicle_type') }}</label>
                            <input type="text" wire:model="newVehicleType" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">{{ __('m04.freight_amount') }}</label>
                            <input type="number" step="0.01" wire:model="newVehicleFreight" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-right">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold mb-1">{{ __('m04.driver_name') }}</label>
                            <input type="text" wire:model="newVehicleDriver" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">{{ __('m04.driver_mobile') }}</label>
                            <input type="text" wire:model="newVehicleMobile" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800">
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showVehicleModal', false)" class="px-4 py-2 rounded-xl border border-slate-300 font-semibold">
                        {{ __('app.cancel') }}
                    </button>
                    <button type="button" wire:click="createVehicle" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700">
                        {{ __('app.save') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
