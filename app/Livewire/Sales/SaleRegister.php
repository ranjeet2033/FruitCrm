<?php

namespace App\Livewire\Sales;

use App\Enums\SaleStatus;
use App\Exceptions\PeriodLockedException;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class SaleRegister extends Component
{
    use AuthorizesRequests, WithPagination;

    public string $search = '';

    public string $fromDate = '';

    public string $toDate = '';

    public string $status = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Sale::class);
        $this->fromDate = now()->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function updated($prop): void
    {
        if (in_array($prop, ['search', 'fromDate', 'toDate', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function cancelBill(int $saleId, string $reason = 'Cancelled by operator'): void
    {
        try {
            $sale = Sale::query()->findOrFail($saleId);
            $this->authorize('delete', $sale);
            app(SaleService::class)->cancelSale($sale, $reason);
            $this->dispatch('mandi-toast', type: 'success', message: __('m06.cancelled_success', ['no' => $sale->bill_no]));
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function render()
    {
        $query = Sale::query()
            ->with(['customer', 'salesman'])
            ->when($this->search !== '', function ($q): void {
                $term = '%' . trim($this->search) . '%';
                $q->where(fn ($sub) => $sub->where('bill_no', 'like', $term)
                    ->orWhere('walk_in_name', 'like', $term)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)->orWhere('mobile', 'like', $term)->orWhere('code', 'like', $term)));
            })
            ->when($this->fromDate !== '', fn ($q) => $q->whereDate('date', '>=', $this->fromDate))
            ->when($this->toDate !== '', fn ($q) => $q->whereDate('date', '<=', $this->toDate))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status));

        $dayTotal = (clone $query)->where('status', SaleStatus::ACTIVE)->sum('total');
        $dayPaid = (clone $query)->where('status', SaleStatus::ACTIVE)->sum('paid_amount');

        return view('livewire.sales.sale-register', [
            'title' => __('m06.sale_register'),
            'sales' => $query->orderByDesc('date')->orderByDesc('id')->paginate(25),
            'dayTotal' => $dayTotal,
            'dayPaid' => $dayPaid,
            'statuses' => SaleStatus::cases(),
        ]);
    }
}
