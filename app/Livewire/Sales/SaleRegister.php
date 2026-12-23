<?php

namespace App\Livewire\Sales;

use App\Enums\PaymentMode;
use App\Enums\SaleStatus;
use App\Exceptions\PeriodLockedException;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.app')]
class SaleRegister extends Component
{
    use AuthorizesRequests, WithPagination;

    public string $search = '';

    public string $fromDate = '';

    public string $toDate = '';

    public string $status = '';

    public string $paymentMode = '';

    public ?string $errorBanner = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Sale::class);
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function updated($prop): void
    {
        if (in_array($prop, ['search', 'fromDate', 'toDate', 'status', 'paymentMode'], true)) {
            $this->resetPage();
        }
    }

    public function setDatePreset(string $preset): void
    {
        if ($preset === 'today') {
            $this->fromDate = now()->toDateString();
            $this->toDate = now()->toDateString();
        } elseif ($preset === 'month') {
            $this->fromDate = now()->startOfMonth()->toDateString();
            $this->toDate = now()->toDateString();
        } else {
            $this->fromDate = '';
            $this->toDate = '';
        }
        $this->resetPage();
    }

    public function cancelBill(int $saleId, string $reason = 'Cancelled by operator'): void
    {
        $this->errorBanner = null;

        try {
            $sale = Sale::query()->findOrFail($saleId);
            $this->authorize('delete', $sale);
            app(SaleService::class)->cancelSale($sale, $reason);
            $this->dispatch('mandi-toast', type: 'success', message: __('m06.cancelled_success', ['no' => $sale->bill_no]));
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            $this->errorBanner = $msg;
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->errorBanner = $e->getMessage();
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function exportCsv(): StreamedResponse
    {
        $this->authorize('viewAny', Sale::class);
        $rows = $this->filteredQuery()->with(['customer', 'salesman'])->orderByDesc('date')->orderByDesc('id')->get();

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Bill No', 'Date', 'Customer', 'Salesman', 'Payment Mode', 'Total (Rs.)', 'Paid (Rs.)', 'Balance (Rs.)', 'Status']);

            foreach ($rows as $row) {
                $bal = max(0, (float) $row->total - (float) $row->paid_amount);
                fputcsv($handle, [
                    $row->bill_no,
                    dmy($row->date),
                    $row->customer?->localizedName() ?? $row->walk_in_name ?? 'Walk-in',
                    $row->salesman?->name ?? '-',
                    $row->payment_mode?->label() ?? (string) $row->payment_mode,
                    number_format((float) $row->total, 2, '.', ''),
                    number_format((float) $row->paid_amount, 2, '.', ''),
                    number_format($bal, 2, '.', ''),
                    $row->status?->label() ?? (string) $row->status,
                ]);
            }

            fclose($handle);
        }, 'sale-register-' . now()->format('Ymd-His') . '.csv');
    }

    protected function filteredQuery()
    {
        return Sale::query()
            ->when($this->search !== '', function ($q): void {
                $term = '%' . trim($this->search) . '%';
                $q->where(fn ($sub) => $sub->where('bill_no', 'like', $term)
                    ->orWhere('walk_in_name', 'like', $term)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)->orWhere('mobile', 'like', $term)->orWhere('code', 'like', $term)));
            })
            ->when($this->fromDate !== '', fn ($q) => $q->whereDate('date', '>=', $this->fromDate))
            ->when($this->toDate !== '', fn ($q) => $q->whereDate('date', '<=', $this->toDate))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->paymentMode !== '', fn ($q) => $q->where('payment_mode', $this->paymentMode));
    }

    public function render()
    {
        $query = $this->filteredQuery()->with(['customer', 'salesman']);

        $dayTotal = (float) (clone $query)->where('status', SaleStatus::ACTIVE)->sum('total');
        $dayPaid = (float) (clone $query)->where('status', SaleStatus::ACTIVE)->sum('paid_amount');

        return view('livewire.sales.sale-register', [
            'title' => __('m06.sale_register'),
            'sales' => $query->orderByDesc('date')->orderByDesc('id')->paginate(25),
            'dayTotal' => $dayTotal,
            'dayPaid' => $dayPaid,
            'dayBalance' => max(0, $dayTotal - $dayPaid),
            'statuses' => SaleStatus::cases(),
            'paymentModes' => PaymentMode::cases(),
        ]);
    }
}
