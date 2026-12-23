<?php

declare(strict_types=1);

namespace App\Livewire\Masters;

use App\Models\Transporter;
use App\Models\Vehicle;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class VehiclesPage extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $number = '';

    public string $type = 'Truck';

    public string $driver_name = '';

    public string $driver_mobile = '';

    public string $owner = '';

    public ?int $transporter_id = null;

    public string $default_freight = '0';

    public bool $is_active = true;

    public bool $showQuickTransporter = false;

    public string $newTransporterName = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('masters.view') || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
        $this->dispatch('scroll-to-vehicle-form');
    }

    public function openEdit(int $id): void
    {
        $v = Vehicle::query()->findOrFail($id);
        $this->editingId = $v->id;
        $this->number = (string) $v->number;
        $this->type = (string) ($v->type ?? 'Truck');
        $this->driver_name = (string) ($v->driver_name ?? '');
        $this->driver_mobile = (string) ($v->driver_mobile ?? '');
        $this->owner = (string) ($v->owner ?? '');
        $this->transporter_id = $v->transporter_id;
        $this->default_freight = (string) ($v->default_freight ?? 0);
        $this->is_active = (bool) $v->is_active;
        $this->showQuickTransporter = false;
        $this->showForm = true;
        $this->dispatch('scroll-to-vehicle-form');
    }

    public function createQuickTransporter(): void
    {
        abort_unless(auth()->user()?->can('masters.manage') || auth()->user()?->can('masters.create') || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);

        $data = $this->validate([
            'newTransporterName' => ['required', 'string', 'max:120'],
        ]);

        $t = Transporter::query()->create([
            'name' => trim($data['newTransporterName']),
            'is_active' => true,
        ]);

        $this->transporter_id = $t->id;
        $this->newTransporterName = '';
        $this->showQuickTransporter = false;
        $this->dispatch('mandi-toast', type: 'success', message: "Transporter '{$t->name}' added.");
    }

    public function save(): void
    {
        $perm = $this->editingId ? 'masters.update' : 'masters.create';
        abort_unless(auth()->user()?->can('masters.manage') || auth()->user()?->can($perm) || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);

        $this->number = strtoupper(trim($this->number));
        $this->driver_name = trim($this->driver_name);
        $this->driver_mobile = trim($this->driver_mobile);
        $this->owner = trim($this->owner);

        $companyId = TenantContext::companyId();
        $uniqueNumber = Rule::unique('vehicles', 'number')
            ->where(fn ($q) => $companyId ? $q->where('company_id', $companyId) : $q);
        if ($this->editingId) {
            $uniqueNumber->ignore($this->editingId);
        }

        $data = $this->validate([
            'number' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9\-\s]{4,20}$/', $uniqueNumber],
            'type' => ['required', 'string', 'max:40'],
            'driver_name' => ['nullable', 'string', 'max:120'],
            'driver_mobile' => ['nullable', 'regex:/^[0-9+\-\s().]{10,20}$/'],
            'owner' => ['nullable', 'string', 'max:120'],
            'transporter_id' => ['nullable', 'integer', 'exists:transporters,id'],
            'default_freight' => ['required', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ], [
            'number.regex' => 'Enter a valid vehicle number (e.g. MP09AB1234).',
            'number.unique' => 'This vehicle number already exists.',
            'driver_mobile.regex' => 'Enter a valid 10 to 15 digit driver mobile number.',
        ]);

        $data['driver_name'] = $data['driver_name'] ?: null;
        $data['driver_mobile'] = $data['driver_mobile'] ?: null;
        $data['owner'] = $data['owner'] ?: null;
        $data['transporter_id'] = $data['transporter_id'] ?: null;

        if ($this->editingId) {
            Vehicle::query()->findOrFail($this->editingId)->update($data);
            $msg = 'Vehicle updated.';
        } else {
            Vehicle::query()->create($data);
            $msg = 'Vehicle added.';
        }

        $this->resetForm();
        $this->showForm = false;
        $this->dispatch('mandi-toast', type: 'success', message: $msg);
    }

    public function toggleActive(int $id): void
    {
        abort_unless(auth()->user()?->can('masters.manage') || auth()->user()?->can('masters.update') || auth()->user()?->hasAnyRole(['Owner', 'Super Admin']), 403);

        $v = Vehicle::query()->findOrFail($id);
        $v->update(['is_active' => ! (bool) $v->is_active]);
        $this->dispatch('mandi-toast', type: 'success', message: 'Status updated.');
    }

    protected function resetForm(): void
    {
        $this->reset(['editingId', 'number', 'driver_name', 'driver_mobile', 'owner', 'transporter_id', 'showQuickTransporter', 'newTransporterName']);
        $this->type = 'Truck';
        $this->default_freight = '0';
        $this->is_active = true;
    }

    public function render(): View
    {
        $query = Vehicle::query()->with('transporter');
        if ($this->search !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(fn ($q) => $q->where('number', 'like', $term)
                ->orWhere('driver_name', 'like', $term)
                ->orWhere('driver_mobile', 'like', $term));
        }

        return view('livewire.masters.vehicles-page', [
            'vehicles' => $query->latest('id')->paginate(15),
            'transporters' => Transporter::query()->orderBy('name')->get(),
        ]);
    }
}
