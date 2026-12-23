<?php

namespace App\Livewire\Inward;

use App\Enums\ChallanStatus;
use App\Enums\PartyType;
use App\Exceptions\PeriodLockedException;
use App\Models\Challan;
use App\Models\Party;
use App\Models\Vehicle;
use App\Services\ChallanService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.app')]
class ChallanRegister extends Component
{
    use AuthorizesRequests, WithPagination;

    public string $search = '';

    public string $fromDate = '';

    public string $toDate = '';

    public ?int $vehicleId = null;

    public ?int $supplierId = null;

    public string $status = '';

    public ?string $errorBanner = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Challan::class);
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'fromDate', 'toDate', 'vehicleId', 'supplierId', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function cancelChallan(int $challanId): void
    {
        $this->errorBanner = null;

        try {
            $challan = Challan::query()->findOrFail($challanId);
            $this->authorize('delete', $challan);
            $no = $challan->challan_no;

            app(ChallanService::class)->cancelChallan($challan);
            $this->dispatch('mandi-toast', type: 'success', message: __('m04.cancelled_success', ['no' => $no]));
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

    public function deleteChallan(int $challanId): void
    {
        $this->errorBanner = null;

        try {
            $challan = Challan::query()->findOrFail($challanId);
            $this->authorize('delete', $challan);
            $no = $challan->challan_no;

            app(ChallanService::class)->deleteChallan($challan);
            $this->dispatch('mandi-toast', type: 'success', message: __('m04.deleted_success', ['no' => $no]));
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

    public function exportCsv(): StreamedResponse
    {
        $this->authorize('viewAny', Challan::class);
        $rows = $this->filteredQuery()->with(['vehicle', 'lines.supplier'])->get();

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Challan No',
                'Date',
                'Vehicle',
                'Driver',
                'Source',
                'Suppliers',
                'Total Crates',
                'Total Net Weight (kg)',
                'Freight (Rs.)',
                'Status',
            ]);

            foreach ($rows as $row) {
                $suppliers = $row->lines
                    ->map(fn ($l) => $l->supplier?->name)
                    ->filter()
                    ->unique()
                    ->implode(', ');

                fputcsv($handle, [
                    $row->challan_no,
                    dmy($row->date),
                    $row->vehicle?->number ?? '-',
                    $row->driver_name ?? '-',
                    $row->source_place ?? '-',
                    $suppliers,
                    $row->total_crates,
                    $row->total_net_weight,
                    $row->freight_amount,
                    $row->status?->value,
                ]);
            }

            fclose($handle);
        }, 'challan-register-' . now()->format('Ymd-His') . '.csv');
    }

    protected function filteredQuery()
    {
        return Challan::query()
            ->when($this->search !== '', function ($q): void {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('challan_no', 'like', $term)
                        ->orWhere('driver_name', 'like', $term)
                        ->orWhere('source_place', 'like', $term);
                });
            })
            ->when($this->fromDate !== '', fn ($q) => $q->whereDate('date', '>=', $this->fromDate))
            ->when($this->toDate !== '', fn ($q) => $q->whereDate('date', '<=', $this->toDate))
            ->when($this->vehicleId, fn ($q) => $q->where('vehicle_id', $this->vehicleId))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->supplierId, function ($q): void {
                $q->whereHas('lines', fn ($l) => $l->where('supplier_id', $this->supplierId));
            })
            ->orderByDesc('date')
            ->orderByDesc('id');
    }

    #[Computed]
    public function vehicles(): Collection
    {
        return Vehicle::query()->orderBy('number')->get();
    }

    #[Computed]
    public function suppliers(): Collection
    {
        return Party::query()
            ->whereIn('type', [PartyType::SUPPLIER->value, PartyType::BOTH->value])
            ->orderBy('name')
            ->get();
    }

    public function render()
    {
        $challans = $this->filteredQuery()
            ->with(['vehicle', 'lines.supplier', 'lines.item', 'lots'])
            ->paginate(20);

        return view('livewire.inward.challan-register', [
            'title' => __('m04.challan_register'),
            'challans' => $challans,
            'statuses' => ChallanStatus::cases(),
        ]);
    }
}
