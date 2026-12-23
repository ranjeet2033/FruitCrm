<?php

namespace App\Livewire\Pos;

use App\Enums\PartyType;
use App\Enums\StoreType;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\LoyaltyAccount;
use App\Models\Party;
use App\Models\PosCounter;
use App\Models\PosShift;
use App\Models\RetailDailyRate;
use App\Models\RetailSale;
use App\Models\Store;
use App\Services\RetailPosService;
use App\Support\TenantContext;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class RetailPosPage extends Component
{
    public ?int $counterId = null;

    public ?int $shiftId = null;

    public string $openingCash = '0.00';

    public string $closingCashCounted = '0.00';

    public string $cashHandoverTo = '';

    public bool $showShiftModal = false;

    public ?array $shiftReport = null;

    public string $search = '';

    public ?int $selectedGroupId = null;

    public ?int $customerId = null;

    public string $walkInName = '';

    /** @var list<array{item_id: int, name: string, code: string, qty: string, weight: string, rate: string, discount_amount: string, gst_percent: string, amount: string}> */
    public array $cart = [];

    public string $billDiscount = '0.00';

    public string $cashPaid = '0.00';

    public string $upiPaid = '0.00';

    public string $cardPaid = '0.00';

    public string $creditAmount = '0.00';

    public string $loyaltyPointsToRedeem = '0.00';

    public bool $isReturn = false;

    public string $returnReason = '';

    public bool $isHomeDelivery = false;

    public string $deliveryAddress = '';

    public string $deliveryBoyName = '';

    public ?int $heldSaleId = null;

    public bool $showHeldModal = false;

    public ?int $lastSaleId = null;

    public string $printFormat = '80mm';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless(
            $user && (
                $user->hasAnyRole(['Super Admin', 'Owner'])
                || $user->can('retail_pos.view')
                || $user->can('sales.view')
                || $user->can('sales.manage')
            ),
            403
        );

        $cid = TenantContext::companyId();
        $counter = PosCounter::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->where('is_active', true)
            ->first();

        if (! $counter) {
            $shopStore = Store::withoutGlobalScope('company')
                ->where('company_id', $cid)
                ->where('type', StoreType::SHOP)
                ->first();

            if ($shopStore) {
                $counter = PosCounter::create([
                    'company_id' => $cid,
                    'branch_id' => TenantContext::branchId(),
                    'store_id' => $shopStore->id,
                    'name' => 'Counter 1',
                    'code' => 'C1',
                    'is_active' => true,
                ]);
            }
        }

        $this->counterId = $counter?->id;
        $this->syncOpenShift();
    }

    public function syncOpenShift(): void
    {
        if (! $this->counterId) {
            $this->shiftId = null;

            return;
        }

        $openShift = PosShift::withoutGlobalScope('company')
            ->where('counter_id', $this->counterId)
            ->where('status', 'open')
            ->first();

        $this->shiftId = $openShift?->id;
    }

    public function updatedCounterId(): void
    {
        $this->syncOpenShift();
    }

    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        abort_unless(
            $user && (
                $user->hasAnyRole(['Super Admin', 'Owner'])
                || $user->can('retail_pos.add')
                || $user->can('retail_pos.manage')
                || $user->can('sales.add')
                || $user->can('sales.manage')
            ),
            403
        );
    }

    public function openShift(): void
    {
        $this->authorizeWrite();

        if (! $this->counterId) {
            $this->addError('counterId', __('m15.counter'));

            return;
        }

        try {
            $shift = app(RetailPosService::class)->openShift(
                $this->counterId,
                (int) auth()->id(),
                $this->openingCash
            );
            $this->shiftId = $shift->id;
            $this->showShiftModal = false;
            $this->dispatch('mandi-toast', type: 'success', message: __('m15.shift_opened'));
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Validation error';
            $this->addError('shift', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('shift', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function loadShiftReport(): void
    {
        if (! $this->shiftId) {
            return;
        }

        $shift = PosShift::withoutGlobalScope('company')
            ->where('company_id', TenantContext::companyId())
            ->find($this->shiftId);
        if ($shift) {
            $this->shiftReport = app(RetailPosService::class)->getShiftReport($shift);
            $this->closingCashCounted = $this->shiftReport['expected_cash_in_drawer'];
            $this->showShiftModal = true;
        }
    }

    public function closeShift(): void
    {
        $this->authorizeWrite();

        if (! $this->shiftId) {
            return;
        }

        try {
            $shift = PosShift::withoutGlobalScope('company')
                ->where('company_id', TenantContext::companyId())
                ->findOrFail($this->shiftId);
            $closed = app(RetailPosService::class)->closeShift($shift, $this->closingCashCounted, $this->cashHandoverTo ?: null);
            $this->shiftReport = app(RetailPosService::class)->getShiftReport($closed);
            $this->shiftId = null;
            $this->dispatch('mandi-toast', type: 'success', message: __('m15.shift_closed'));
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Validation error';
            $this->addError('shift', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('shift', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    #[Computed]
    public function counters()
    {
        return PosCounter::withoutGlobalScope('company')
            ->where('company_id', TenantContext::companyId())
            ->where('is_active', true)
            ->get();
    }

    #[Computed]
    public function itemGroups()
    {
        return ItemGroup::withoutGlobalScope('company')
            ->where('company_id', TenantContext::companyId())
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function items()
    {
        $cid = TenantContext::companyId();
        $today = now()->toDateString();

        $rates = RetailDailyRate::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->whereDate('date', $today)
            ->where('is_active', true)
            ->get()
            ->keyBy('item_id');

        $query = Item::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->where('is_active', true)
            ->when($this->selectedGroupId, fn ($q) => $q->where('group_id', $this->selectedGroupId))
            ->when($this->search !== '', function ($q) {
                $s = '%' . $this->search . '%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $s)
                    ->orWhere('name_hindi', 'like', $s)
                    ->orWhere('code', 'like', $s));
            })
            ->orderBy('name')
            ->limit(48)
            ->get();

        return $query->map(function (Item $item) use ($rates) {
            $r = $rates->get($item->id);
            $item->today_rate = $r ? (string) ($r->rate_per_kg > 0 ? $r->rate_per_kg : $r->rate_per_unit) : '0.00';

            return $item;
        });
    }

    #[Computed]
    public function customers()
    {
        return Party::withoutGlobalScope('company')
            ->where('company_id', TenantContext::companyId())
            ->whereIn('type', [PartyType::CUSTOMER->value, PartyType::BOTH->value])
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(100)
            ->get();
    }

    #[Computed]
    public function customerLoyalty(): ?LoyaltyAccount
    {
        if (! $this->customerId) {
            return null;
        }

        return LoyaltyAccount::withoutGlobalScope('company')
            ->where('company_id', TenantContext::companyId())
            ->where('party_id', $this->customerId)
            ->first();
    }

    #[Computed]
    public function heldBills()
    {
        return RetailSale::withoutGlobalScope('company')
            ->where('company_id', TenantContext::companyId())
            ->where('status', 'held')
            ->with('customer')
            ->latest('id')
            ->limit(20)
            ->get();
    }

    public function addItem(int $itemId): void
    {
        $item = Item::withoutGlobalScope('company')
            ->where('company_id', TenantContext::companyId())
            ->find($itemId);
        if (! $item) {
            return;
        }

        $dailyRate = app(RetailPosService::class)->getTodayRate($itemId);
        $rate = $dailyRate
            ? (string) ($dailyRate->rate_per_kg > 0 ? $dailyRate->rate_per_kg : $dailyRate->rate_per_unit)
            : '0.00';

        foreach ($this->cart as $idx => $row) {
            if ($row['item_id'] === $itemId) {
                $this->cart[$idx]['qty'] = bcadd($row['qty'], '1.000', 3);
                $this->cart[$idx]['weight'] = bcadd($row['weight'], '1.000', 3);
                $this->recalculateCart();

                return;
            }
        }

        $this->cart[] = [
            'item_id' => $item->id,
            'name' => $item->name,
            'code' => (string) $item->code,
            'qty' => '1.000',
            'weight' => '1.000',
            'rate' => $rate,
            'discount_amount' => '0.00',
            'gst_percent' => number_format((float) $item->gst_percent, 2, '.', ''),
            'amount' => $rate,
        ];

        $this->recalculateCart();
    }

    public function scanBarcodeOrEnter(): void
    {
        if (trim($this->search) === '') {
            return;
        }

        $exact = Item::withoutGlobalScope('company')
            ->where('company_id', TenantContext::companyId())
            ->where('is_active', true)
            ->where('code', trim($this->search))
            ->first();

        if ($exact) {
            $this->addItem($exact->id);
            $this->search = '';
        }
    }

    public function removeLine(int $index): void
    {
        unset($this->cart[$index]);
        $this->cart = array_values($this->cart);
        $this->recalculateCart();
    }

    public function updatedCart(): void
    {
        $this->recalculateCart();
    }

    public function updatedBillDiscount(): void
    {
        $this->recalculateCart();
    }

    public function recalculateCart(): void
    {
        foreach ($this->cart as $idx => $row) {
            $qty = number_format((float) ($row['qty'] ?? 0), 3, '.', '');
            $weight = number_format((float) ($row['weight'] ?? 0), 3, '.', '');
            $rate = number_format((float) ($row['rate'] ?? 0), 2, '.', '');
            $disc = number_format((float) ($row['discount_amount'] ?? 0), 2, '.', '');
            $gstPct = number_format((float) ($row['gst_percent'] ?? 0), 2, '.', '');

            $basis = bccomp($weight, '0.000', 3) > 0 ? $weight : $qty;
            $gross = bcmul($basis, $rate, 2);
            $net = bcsub($gross, $disc, 2);
            if (bccomp($net, '0.00', 2) < 0) {
                $net = '0.00';
            }
            $gst = bccomp($gstPct, '0.00', 2) > 0
                ? bcdiv(bcmul($net, $gstPct, 4), '100', 2)
                : '0.00';

            $this->cart[$idx]['amount'] = bcadd($net, $gst, 2);
        }
    }

    #[Computed]
    public function totals(): array
    {
        $subTotal = '0.00';
        $itemDisc = '0.00';
        $gst = '0.00';

        foreach ($this->cart as $row) {
            $qty = number_format((float) ($row['qty'] ?? 0), 3, '.', '');
            $weight = number_format((float) ($row['weight'] ?? 0), 3, '.', '');
            $rate = number_format((float) ($row['rate'] ?? 0), 2, '.', '');
            $disc = number_format((float) ($row['discount_amount'] ?? 0), 2, '.', '');
            $gstPct = number_format((float) ($row['gst_percent'] ?? 0), 2, '.', '');

            $basis = bccomp($weight, '0.000', 3) > 0 ? $weight : $qty;
            $gross = bcmul($basis, $rate, 2);
            $net = bcsub($gross, $disc, 2);
            if (bccomp($net, '0.00', 2) < 0) {
                $net = '0.00';
            }
            $lineGst = bccomp($gstPct, '0.00', 2) > 0
                ? bcdiv(bcmul($net, $gstPct, 4), '100', 2)
                : '0.00';

            $subTotal = bcadd($subTotal, $gross, 2);
            $itemDisc = bcadd($itemDisc, $disc, 2);
            $gst = bcadd($gst, $lineGst, 2);
        }

        $billDisc = number_format((float) ($this->billDiscount ?: 0), 2, '.', '');
        $afterDisc = bcsub(bcsub($subTotal, $itemDisc, 2), $billDisc, 2);
        if (bccomp($afterDisc, '0.00', 2) < 0) {
            $afterDisc = '0.00';
        }
        $grandTotal = bcadd($afterDisc, $gst, 2);

        $tendered = bcadd(
            bcadd(
                number_format((float) ($this->cashPaid ?: 0), 2, '.', ''),
                number_format((float) ($this->upiPaid ?: 0), 2, '.', ''),
                2
            ),
            bcadd(
                number_format((float) ($this->cardPaid ?: 0), 2, '.', ''),
                number_format((float) ($this->creditAmount ?: 0), 2, '.', ''),
                2
            ),
            2
        );

        $change = bccomp($tendered, $grandTotal, 2) > 0 ? bcsub($tendered, $grandTotal, 2) : '0.00';

        return [
            'sub_total' => $subTotal,
            'item_discount' => $itemDisc,
            'bill_discount' => $billDisc,
            'gst' => $gst,
            'grand_total' => $grandTotal,
            'tendered' => $tendered,
            'change' => $change,
        ];
    }

    public function fillExactCash(): void
    {
        $this->cashPaid = $this->totals['grand_total'];
        $this->upiPaid = '0.00';
        $this->cardPaid = '0.00';
        $this->creditAmount = '0.00';
    }

    public function checkout(string $status = 'active'): void
    {
        $this->authorizeWrite();

        $counter = $this->counterId
            ? PosCounter::withoutGlobalScope('company')->where('company_id', TenantContext::companyId())->find($this->counterId)
            : null;

        try {
            $sale = app(RetailPosService::class)->recordSale([
                'date' => now()->toDateString(),
                'shift_id' => $this->shiftId,
                'counter_id' => $this->counterId,
                'store_id' => $counter?->store_id,
                'customer_id' => $this->customerId,
                'walk_in_name' => $this->walkInName ?: null,
                'bill_discount' => $this->billDiscount ?: 0,
                'cash_paid' => $this->cashPaid ?: 0,
                'upi_paid' => $this->upiPaid ?: 0,
                'card_paid' => $this->cardPaid ?: 0,
                'credit_amount' => $this->creditAmount ?: 0,
                'loyalty_points_redeemed' => $this->loyaltyPointsToRedeem ?: 0,
                'status' => $status,
                'is_return' => $this->isReturn,
                'return_reason' => $this->returnReason ?: null,
                'is_home_delivery' => $this->isHomeDelivery,
                'delivery_address' => $this->deliveryAddress ?: null,
                'delivery_boy_name' => $this->deliveryBoyName ?: null,
            ], $this->cart, $this->heldSaleId);

            $this->lastSaleId = $sale->id;
            $this->newBill();

            if ($status === 'held') {
                $this->dispatch('mandi-toast', type: 'info', message: __('m15.bill_held', ['bill_no' => $sale->bill_no]));
            } else {
                $this->dispatch('mandi-toast', type: 'success', message: __('m15.sale_saved', ['bill_no' => $sale->bill_no]));
                $this->dispatch('pos-print-receipt', url: route('pos.receipt', ['sale' => $sale->id, 'format' => $this->printFormat]));
            }
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Validation error';
            $this->addError('checkout', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('checkout', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function openHeldModal(): void
    {
        $this->showHeldModal = true;
    }

    public function recallHeld(int $saleId): void
    {
        $sale = RetailSale::withoutGlobalScope('company')
            ->where('company_id', TenantContext::companyId())
            ->with('lines.item')
            ->find($saleId);
        if (! $sale || $sale->status !== 'held') {
            return;
        }

        $this->heldSaleId = $sale->id;
        $this->customerId = $sale->customer_id;
        $this->walkInName = (string) ($sale->walk_in_name ?? '');
        $this->billDiscount = (string) $sale->bill_discount;
        $this->isHomeDelivery = (bool) $sale->is_home_delivery;
        $this->deliveryAddress = (string) ($sale->delivery_address ?? '');
        $this->deliveryBoyName = (string) ($sale->delivery_boy_name ?? '');

        $this->cart = $sale->lines->map(fn ($line) => [
            'item_id' => $line->item_id,
            'name' => $line->item?->name ?? '',
            'code' => (string) ($line->item?->code ?? ''),
            'qty' => (string) $line->qty,
            'weight' => (string) $line->weight,
            'rate' => (string) $line->rate,
            'discount_amount' => (string) $line->discount_amount,
            'gst_percent' => number_format((float) ($line->item?->gst_percent ?? 0), 2, '.', ''),
            'amount' => (string) $line->amount,
        ])->toArray();

        $this->showHeldModal = false;
        $this->recalculateCart();
        $this->dispatch('mandi-toast', type: 'info', message: __('m15.bill_recalled', ['bill_no' => $sale->bill_no]));
    }

    public function newBill(): void
    {
        $this->cart = [];
        $this->customerId = null;
        $this->walkInName = '';
        $this->billDiscount = '0.00';
        $this->cashPaid = '0.00';
        $this->upiPaid = '0.00';
        $this->cardPaid = '0.00';
        $this->creditAmount = '0.00';
        $this->loyaltyPointsToRedeem = '0.00';
        $this->isReturn = false;
        $this->returnReason = '';
        $this->isHomeDelivery = false;
        $this->deliveryAddress = '';
        $this->deliveryBoyName = '';
        $this->heldSaleId = null;
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.pos.retail-pos-page');
    }
}
