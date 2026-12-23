<?php

namespace App\Livewire\Inward;

use App\Enums\ChallanStatus;
use App\Enums\FreightPaidBy;
use App\Enums\PartyType;
use App\Enums\PurchaseMode;
use App\Exceptions\PeriodLockedException;
use App\Models\Challan;
use App\Models\ChallanPhoto;
use App\Models\CrateType;
use App\Models\Item;
use App\Models\Party;
use App\Models\Store;
use App\Models\Transporter;
use App\Models\Vehicle;
use App\Services\ChallanService;
use App\Support\NumberSeries;
use App\Support\TenantContext;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class ChallanEntry extends Component
{
    use AuthorizesRequests, WithFileUploads;

    public ?int $challanId = null;

    public string $challanNo = '';

    public string $date = '';

    public string $time = '';

    public ?int $vehicleId = null;

    public string $driverName = '';

    public string $driverMobile = '';

    public string $sourcePlace = '';

    public ?int $transporterId = null;

    public string $freightAmount = '0.00';

    public string $freightPaidBy = 'to_pay';

    public string $freightPaidCash = '0.00';

    public string $remarks = '';

    public string $status = 'draft';

    public string $scaleWeight = '';

    public int $focusedRowIndex = 0;

    /** @var list<array<string, mixed>> */
    public array $lines = [];

    /** @var list<array<string, mixed>> */
    public array $crateEntries = [];

    /** @var list<\Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $newPhotos = [];

    /** @var list<array{id: int, file_path: string, caption: ?string}> */
    public array $existingPhotos = [];

    // Inline Vehicle Modal
    public bool $showVehicleModal = false;

    public string $newVehicleNumber = '';

    public string $newVehicleType = 'Pickup';

    public string $newVehicleDriver = '';

    public string $newVehicleMobile = '';

    public ?int $newVehicleTransporterId = null;

    public string $newVehicleFreight = '0.00';

    public ?string $errorBanner = null;

    public function mount(?Challan $challan = null): void
    {
        if ($challan && $challan->exists) {
            $this->authorize('update', $challan);
            $this->loadChallan($challan);
        } else {
            $this->authorize('create', Challan::class);
            $this->resetForm();
        }
    }

    public function resetForm(): void
    {
        $this->challanId = null;
        $this->challanNo = app(\App\Services\NumberSeriesService::class)->previewNext('challan');
        $this->date = now()->toDateString();
        $this->time = now()->format('H:i');
        $this->vehicleId = null;
        $this->driverName = '';
        $this->driverMobile = '';
        $this->sourcePlace = '';
        $this->transporterId = null;
        $this->freightAmount = '0.00';
        $this->freightPaidBy = FreightPaidBy::TO_PAY->value;
        $this->freightPaidCash = '0.00';
        $this->remarks = '';
        $this->status = ChallanStatus::DRAFT->value;
        $this->scaleWeight = '';
        $this->errorBanner = null;
        $this->newPhotos = [];
        $this->existingPhotos = [];

        $this->lines = [$this->blankLine()];
        $this->crateEntries = [$this->blankCrateEntry()];
    }

    protected function loadChallan(Challan $challan): void
    {
        $challan->load([
            'lines.lot',
            'crateEntries',
            'photos',
        ]);

        $this->challanId = $challan->id;
        $this->challanNo = $challan->challan_no;
        $this->date = $challan->date?->toDateString() ?? now()->toDateString();
        $this->time = $challan->time ? substr((string) $challan->time, 0, 5) : now()->format('H:i');
        $this->vehicleId = $challan->vehicle_id;
        $this->driverName = (string) ($challan->driver_name ?? '');
        $this->driverMobile = (string) ($challan->driver_mobile ?? '');
        $this->sourcePlace = (string) ($challan->source_place ?? '');
        $this->transporterId = $challan->transporter_id;
        $this->freightAmount = number_format((float) $challan->freight_amount, 2, '.', '');
        $this->freightPaidBy = $challan->freight_paid_by?->value ?? FreightPaidBy::TO_PAY->value;
        $this->freightPaidCash = number_format((float) $challan->freight_paid_cash, 2, '.', '');
        $this->remarks = (string) ($challan->remarks ?? '');
        $this->status = $challan->status?->value ?? ChallanStatus::DRAFT->value;

        $this->lines = $challan->lines->map(fn ($line): array => [
            'supplier_id' => $line->supplier_id,
            'item_id' => $line->item_id,
            'grade_id' => $line->grade_id,
            'packing_id' => $line->packing_id,
            'store_id' => $line->store_id,
            'purchase_mode' => $line->purchase_mode?->value ?? PurchaseMode::COMMISSION->value,
            'qty_units' => (string) $line->qty_units,
            'gross_weight' => (string) $line->gross_weight,
            'tare_per_unit' => (string) $line->tare_per_unit,
            'tare_weight' => (string) $line->tare_weight,
            'tare_manual' => true,
            'net_weight' => (string) $line->net_weight,
            'rate' => (string) $line->rate,
            'amount' => (string) $line->amount,
            'advance_given' => (string) $line->advance_given,
            'remarks' => (string) ($line->remarks ?? ''),
            'lot_no' => $line->lot?->lot_no,
        ])->values()->all();

        if ($this->lines === []) {
            $this->lines = [$this->blankLine()];
        }

        $this->crateEntries = $challan->crateEntries->map(fn ($entry): array => [
            'crate_type_id' => $entry->crate_type_id,
            'supplier_id' => $entry->supplier_id,
            'qty_received' => (string) $entry->qty_received,
            'remarks' => (string) ($entry->remarks ?? ''),
        ])->values()->all();

        if ($this->crateEntries === []) {
            $this->crateEntries = [$this->blankCrateEntry()];
        }

        $this->existingPhotos = $challan->photos->map(fn (ChallanPhoto $photo): array => [
            'id' => $photo->id,
            'file_path' => $photo->file_path,
            'caption' => $photo->caption,
        ])->values()->all();

        $blockers = app(ChallanService::class)->getBlockingSalesInfo($challan);
        $this->errorBanner = $blockers !== []
            ? __('m04.cannot_modify_sold_challan', ['details' => implode('; ', $blockers)])
            : null;
    }

    protected function blankLine(): array
    {
        return [
            'supplier_id' => null,
            'item_id' => null,
            'grade_id' => null,
            'packing_id' => null,
            'store_id' => $this->defaultStoreId(),
            'purchase_mode' => PurchaseMode::COMMISSION->value,
            'qty_units' => '0',
            'gross_weight' => '0',
            'tare_per_unit' => '0.000',
            'tare_weight' => '0.000',
            'tare_manual' => false,
            'net_weight' => '0.000',
            'rate' => '0.00',
            'amount' => '0.00',
            'advance_given' => '0.00',
            'remarks' => '',
            'lot_no' => null,
        ];
    }

    protected function blankCrateEntry(): array
    {
        return [
            'crate_type_id' => null,
            'supplier_id' => null,
            'qty_received' => '0',
            'remarks' => '',
        ];
    }

    protected function defaultStoreId(): ?int
    {
        return Store::query()->where('is_active', true)->orderBy('id')->value('id');
    }

    public function updatedVehicleId($value): void
    {
        if (! $value) {
            return;
        }

        $vehicle = Vehicle::query()->find((int) $value);
        if (! $vehicle) {
            return;
        }

        if ($this->driverName === '' && $vehicle->driver_name) {
            $this->driverName = $vehicle->driver_name;
        }
        if ($this->driverMobile === '' && $vehicle->driver_mobile) {
            $this->driverMobile = $vehicle->driver_mobile;
        }
        if (! $this->transporterId && $vehicle->transporter_id) {
            $this->transporterId = $vehicle->transporter_id;
        }
        if ((float) $this->freightAmount === 0.0 && (float) $vehicle->default_freight > 0) {
            $this->freightAmount = number_format((float) $vehicle->default_freight, 2, '.', '');
        }
    }

    public function updatedLines($value, string $key): void
    {
        $parts = explode('.', $key);
        if (count($parts) !== 2) {
            return;
        }

        $index = (int) $parts[0];
        $field = $parts[1];

        if (! isset($this->lines[$index])) {
            return;
        }

        if ($field === 'item_id') {
            $item = Item::with(['grades', 'packings'])->find((int) $value);
            $this->lines[$index]['grade_id'] = $item?->grades->first()?->id;
            $firstPacking = $item?->packings->first();
            $this->lines[$index]['packing_id'] = $firstPacking?->id;
            $this->lines[$index]['tare_per_unit'] = number_format(
                (float) ($firstPacking?->tare_kg ?? $item?->default_tare_kg ?? 0),
                3,
                '.',
                ''
            );
            $this->lines[$index]['tare_manual'] = false;
        }

        if ($field === 'packing_id') {
            $item = Item::with('packings')->find((int) ($this->lines[$index]['item_id'] ?? 0));
            $packing = $item?->packings->firstWhere('id', (int) $value);
            if ($packing) {
                $this->lines[$index]['tare_per_unit'] = number_format((float) $packing->tare_kg, 3, '.', '');
                $this->lines[$index]['tare_manual'] = false;
            }
        }

        if ($field === 'tare_weight') {
            $this->lines[$index]['tare_manual'] = true;
        }

        $this->recalculateRow($index);
    }

    public function recalculateRow(int $index): void
    {
        if (! isset($this->lines[$index])) {
            return;
        }

        $row = $this->lines[$index];
        $manualTare = ! empty($row['tare_manual']) ? ($row['tare_weight'] ?? 0) : null;

        $calc = app(ChallanService::class)->calculateLineWeights(
            $row['qty_units'] ?? 0,
            $row['gross_weight'] ?? 0,
            $row['tare_per_unit'] ?? 0,
            $manualTare,
            $row['rate'] ?? 0
        );

        $this->lines[$index]['tare_weight'] = $calc['tare_weight'];
        $this->lines[$index]['net_weight'] = $calc['net_weight'];
        $this->lines[$index]['amount'] = $calc['amount'];
    }

    public function addRow(): void
    {
        $lastSupplier = collect($this->lines)->last()['supplier_id'] ?? null;
        $newRow = $this->blankLine();
        $newRow['supplier_id'] = $lastSupplier;
        $this->lines[] = $newRow;
        $this->focusedRowIndex = count($this->lines) - 1;
    }

    public function removeRow(int $index): void
    {
        if (count($this->lines) <= 1) {
            $this->lines = [$this->blankLine()];
            return;
        }

        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    public function addCrateRow(): void
    {
        $this->crateEntries[] = $this->blankCrateEntry();
    }

    public function removeCrateRow(int $index): void
    {
        if (count($this->crateEntries) <= 1) {
            $this->crateEntries = [$this->blankCrateEntry()];
            return;
        }

        unset($this->crateEntries[$index]);
        $this->crateEntries = array_values($this->crateEntries);
    }

    public function applyScaleWeight(): void
    {
        $wt = trim($this->scaleWeight);
        if (! is_numeric($wt) || ! isset($this->lines[$this->focusedRowIndex])) {
            return;
        }

        $this->lines[$this->focusedRowIndex]['gross_weight'] = number_format((float) $wt, 3, '.', '');
        $this->recalculateRow($this->focusedRowIndex);
    }

    public function removeExistingPhoto(int $photoId): void
    {
        $photo = ChallanPhoto::query()->find($photoId);
        if ($photo) {
            if (Storage::disk('public')->exists($photo->file_path)) {
                Storage::disk('public')->delete($photo->file_path);
            }
            $photo->delete();
        }

        $this->existingPhotos = array_values(array_filter(
            $this->existingPhotos,
            fn (array $p): bool => (int) $p['id'] !== $photoId
        ));
    }

    public function openVehicleModal(): void
    {
        $this->newVehicleNumber = '';
        $this->newVehicleType = 'Pickup';
        $this->newVehicleDriver = '';
        $this->newVehicleMobile = '';
        $this->newVehicleTransporterId = $this->transporterId;
        $this->newVehicleFreight = '0.00';
        $this->showVehicleModal = true;
    }

    public function createVehicle(): void
    {
        $this->authorize('create', Challan::class);

        $validated = $this->validate([
            'newVehicleNumber' => ['required', 'string', 'max:40'],
            'newVehicleType' => ['nullable', 'string', 'max:40'],
            'newVehicleDriver' => ['nullable', 'string', 'max:120'],
            'newVehicleMobile' => ['nullable', 'string', 'regex:/^[0-9+\-\s]{7,20}$/'],
            'newVehicleTransporterId' => ['nullable', 'integer'],
            'newVehicleFreight' => ['nullable', 'numeric', 'min:0'],
        ]);

        $vehicle = Vehicle::query()->create([
            'company_id' => TenantContext::companyId(),
            'branch_id' => TenantContext::branchId(),
            'number' => strtoupper(trim($validated['newVehicleNumber'])),
            'type' => $validated['newVehicleType'] ?: 'Pickup',
            'driver_name' => $validated['newVehicleDriver'] ?: null,
            'driver_mobile' => $validated['newVehicleMobile'] ?: null,
            'transporter_id' => $validated['newVehicleTransporterId'] ?: null,
            'default_freight' => $validated['newVehicleFreight'] ?: 0,
            'is_active' => true,
        ]);

        $this->vehicleId = $vehicle->id;
        $this->updatedVehicleId($vehicle->id);
        $this->showVehicleModal = false;

        $this->dispatch('mandi-toast', type: 'success', message: __('m04.vehicle_created', ['no' => $vehicle->number]));
    }

    public function save(bool $confirm = true): void
    {
        $this->errorBanner = null;

        try {
            $existing = $this->challanId ? Challan::query()->findOrFail($this->challanId) : null;
            if ($existing) {
                $this->authorize('update', $existing);
            } else {
                $this->authorize('create', Challan::class);
            }

            if ($this->newPhotos !== []) {
                $this->validate([
                    'newPhotos.*' => ['image', 'max:5120'],
                ]);
            }

            $storedPhotos = [];
            $companyId = TenantContext::companyId();
            foreach ($this->newPhotos as $uploaded) {
                $path = $uploaded->store("challan-photos/{$companyId}", 'public');
                if ($path) {
                    $storedPhotos[] = [
                        'file_path' => $path,
                        'caption' => $uploaded->getClientOriginalName(),
                    ];
                }
            }

            $challan = app(ChallanService::class)->saveChallan(
                header: [
                    'date' => $this->date,
                    'time' => $this->time,
                    'vehicle_id' => $this->vehicleId,
                    'driver_name' => $this->driverName,
                    'driver_mobile' => $this->driverMobile,
                    'source_place' => $this->sourcePlace,
                    'transporter_id' => $this->transporterId,
                    'freight_amount' => $this->freightAmount,
                    'freight_paid_by' => $this->freightPaidBy,
                    'freight_paid_cash' => $this->freightPaidCash,
                    'remarks' => $this->remarks,
                ],
                lines: $this->lines,
                crateEntries: $this->crateEntries,
                photos: $storedPhotos,
                confirm: $confirm,
                existing: $existing
            );

            $this->loadChallan($challan);

            $msgKey = $confirm ? 'm04.saved_success' : 'm04.draft_saved_success';
            $this->dispatch('mandi-toast', type: 'success', message: __($msgKey, ['no' => $challan->challan_no]));
        } catch (ValidationException|PeriodLockedException $e) {
            $message = $e instanceof ValidationException
                ? collect($e->errors())->flatten()->implode(' ')
                : $e->getMessage();
            $this->errorBanner = $message;
            $this->dispatch('mandi-toast', type: 'error', message: $message);
        } catch (\Throwable $e) {
            $this->errorBanner = $e->getMessage();
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    #[Computed]
    public function vehicles(): Collection
    {
        return Vehicle::query()->where('is_active', true)->orderBy('number')->get();
    }

    #[Computed]
    public function transporters(): Collection
    {
        return Transporter::query()->where('is_active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function suppliers(): Collection
    {
        return Party::query()
            ->whereIn('type', [PartyType::SUPPLIER->value, PartyType::BOTH->value])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function items(): Collection
    {
        return Item::query()
            ->with(['grades', 'packings'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function stores(): Collection
    {
        return Store::query()->where('is_active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function crateTypes(): Collection
    {
        return CrateType::query()->where('is_active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function summary(): array
    {
        $crates = '0.000';
        $net = '0.000';
        $advance = '0.00';

        foreach ($this->lines as $line) {
            $crates = bcadd($crates, number_format((float) ($line['qty_units'] ?? 0), 3, '.', ''), 3);
            $net = bcadd($net, number_format((float) ($line['net_weight'] ?? 0), 3, '.', ''), 3);
            $advance = bcadd($advance, number_format((float) ($line['advance_given'] ?? 0), 2, '.', ''), 2);
        }

        return [
            'crates' => $crates,
            'net_weight' => $net,
            'advance' => $advance,
        ];
    }

    public function render()
    {
        return view('livewire.inward.challan-entry', [
            'title' => $this->challanId ? __('m04.edit_challan') : __('m04.challan_entry'),
            'webserialEnabled' => (bool) config('mandi.webserial_enabled', false),
        ]);
    }
}
