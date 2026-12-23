<?php

namespace App\Livewire\Sales;

use App\Enums\ChargeAppliesTo;
use App\Enums\ChargeBasis;
use App\Enums\LotStatus;
use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Enums\SaleStatus;
use App\Exceptions\PeriodLockedException;
use App\Models\ChargeMaster;
use App\Models\CrateType;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Party;
use App\Models\Sale;
use App\Models\Salesman;
use App\Services\NumberSeriesService;
use App\Services\SaleService;
use App\Support\Setting;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class QuickSaleEntry extends Component
{
    use AuthorizesRequests;

    public ?int $saleId = null;

    public string $billNo = '';

    public string $date = '';

    public ?int $customerId = null;

    public string $customerSearch = '';

    public string $walkInName = '';

    public ?int $salesmanId = null;

    public ?int $brokerId = null;

    public string $paymentMode = 'credit';

    public string $paidAmount = '0.00';

    public string $cashAmount = '0.00';

    public string $upiAmount = '0.00';

    public string $upiRefNo = '';

    public string $discount = '0.00';

    public string $roundOff = '0.00';

    public string $remarks = '';

    public string $status = 'active';

    /** @var array<string, mixed>|null */
    public ?array $customerSnapshot = null;

    public ?string $creditWarning = null;

    public ?string $errorBanner = null;

    /** @var list<array<string, mixed>> */
    public array $lines = [];

    /** @var list<array{charge_id: int, name: string, basis: string, rate: string, amount: string}> */
    public array $charges = [];

    /** @var list<array{crate_type_id: ?int, qty: string}> */
    public array $crateIssues = [];

    // Auction Mode
    public bool $auctionMode = false;

    public ?int $auctionLotId = null;

    public ?int $auctionBidCustomerId = null;

    public string $auctionBidRate = '';

    /** @var list<array{customer_id: int, customer_name: string, rate: float}> */
    public array $auctionBids = [];

    public bool $showHeldModal = false;

    public function mount(?Sale $sale = null): void
    {
        if ($sale && $sale->exists) {
            $this->authorize('update', $sale);
            $this->loadSale($sale);
        } else {
            $this->authorize('create', Sale::class);
            $this->resetBill();
        }
    }

    public function resetBill(): void
    {
        $this->saleId = null;
        $this->billNo = app(NumberSeriesService::class)->previewNext('sale');
        $this->date = now()->toDateString();
        $this->customerId = null;
        $this->customerSearch = '';
        $this->walkInName = '';
        $this->salesmanId = null;
        $this->brokerId = null;
        $this->paymentMode = PaymentMode::CREDIT->value;
        $this->paidAmount = '0.00';
        $this->cashAmount = '0.00';
        $this->upiAmount = '0.00';
        $this->upiRefNo = '';
        $this->discount = '0.00';
        $this->roundOff = '0.00';
        $this->remarks = '';
        $this->status = SaleStatus::ACTIVE->value;
        $this->customerSnapshot = null;
        $this->creditWarning = null;
        $this->errorBanner = null;
        $this->lines = [$this->blankLine()];
        $this->crateIssues = [['crate_type_id' => null, 'qty' => '0']];
        $this->initDefaultCharges();
    }

    protected function initDefaultCharges(): void
    {
        $masters = ChargeMaster::query()
            ->where('is_active', true)
            ->whereIn('applies_to', [ChargeAppliesTo::CUSTOMER->value, ChargeAppliesTo::BOTH->value])
            ->where('default_on', true)
            ->orderBy('id')
            ->get();

        $this->charges = $masters->map(fn (ChargeMaster $cm): array => [
            'charge_id' => $cm->id,
            'name' => $cm->localizedName(),
            'basis' => $cm->basis->value,
            'rate' => (string) $cm->value,
            'amount' => '0.00',
        ])->values()->all();
    }

    protected function loadSale(Sale $sale): void
    {
        $sale->load(['lines', 'charges.charge', 'payments', 'crateIssues']);
        $this->saleId = $sale->id;
        $this->billNo = $sale->bill_no;
        $this->date = $sale->date?->toDateString() ?? now()->toDateString();
        $this->customerId = $sale->customer_id;
        $this->walkInName = (string) ($sale->walk_in_name ?? '');
        $this->salesmanId = $sale->salesman_id;
        $this->brokerId = $sale->broker_id;
        $this->paymentMode = $sale->payment_mode?->value ?? PaymentMode::CREDIT->value;
        $this->paidAmount = (string) $sale->paid_amount;
        $this->discount = (string) $sale->discount;
        $this->roundOff = (string) $sale->round_off;
        $this->remarks = (string) ($sale->remarks ?? '');
        $this->status = $sale->status?->value ?? SaleStatus::ACTIVE->value;

        if ($this->customerId) {
            $this->customerSnapshot = app(SaleService::class)->getCustomerSnapshot($this->customerId);
        }

        $this->lines = $sale->lines->map(fn ($l): array => [
            'item_id' => $l->item_id,
            'lot_id' => $l->lot_id,
            'supplier_id' => $l->supplier_id,
            'qty' => (string) $l->qty,
            'weight' => (string) $l->weight,
            'rate' => (string) $l->rate,
            'amount' => (string) $l->amount,
            'is_return' => (bool) $l->is_return,
            'suggested_rate' => null,
            'today_avg_rate' => null,
        ])->values()->all();

        if ($this->lines === []) {
            $this->lines = [$this->blankLine()];
        }

        $this->charges = $sale->charges->map(fn ($sc): array => [
            'charge_id' => $sc->charge_id,
            'name' => $sc->charge?->localizedName() ?? 'Charge',
            'basis' => $sc->charge?->basis->value ?? ChargeBasis::FIXED->value,
            'rate' => (string) ($sc->charge?->value ?? 0),
            'amount' => (string) $sc->amount,
        ])->values()->all();

        $this->crateIssues = $sale->crateIssues->map(fn ($ci): array => [
            'crate_type_id' => $ci->crate_type_id,
            'qty' => (string) $ci->qty,
        ])->values()->all();

        if ($this->crateIssues === []) {
            $this->crateIssues = [['crate_type_id' => null, 'qty' => '0']];
        }
    }

    protected function blankLine(): array
    {
        return [
            'item_id' => null,
            'lot_id' => null,
            'supplier_id' => null,
            'qty' => '0',
            'weight' => '0',
            'rate' => '0.00',
            'amount' => '0.00',
            'is_return' => false,
            'suggested_rate' => null,
            'today_avg_rate' => null,
        ];
    }

    public function updatedCustomerId($value): void
    {
        $this->creditWarning = null;
        if (! $value) {
            $this->customerSnapshot = null;
            return;
        }

        $customer = Party::query()->find((int) $value);
        if ($customer) {
            $this->salesmanId = $customer->default_salesman_id ?? $this->salesmanId;
            $this->customerSnapshot = app(SaleService::class)->getCustomerSnapshot($customer->id);
            $this->evaluateCreditWarning();
        }
    }

    public function selectCustomer(int $id): void
    {
        $this->customerId = $id;
        $this->customerSearch = '';
        $this->updatedCustomerId($id);
    }

    public function updatedLines($value, string $key): void
    {
        $parts = explode('.', $key);
        if (count($parts) !== 2) {
            return;
        }

        $idx = (int) $parts[0];
        $field = $parts[1];
        if (! isset($this->lines[$idx])) {
            return;
        }

        $saleService = app(SaleService::class);

        if ($field === 'item_id' && $value) {
            $item = Item::query()->find((int) $value);
            $lot = $saleService->oldestOpenLotForItem((int) $value);
            $this->lines[$idx]['lot_id'] = $lot?->id;
            $this->lines[$idx]['supplier_id'] = $lot?->supplier_id;

            $rates = $saleService->suggestRate((int) $value, $this->customerId);
            $this->lines[$idx]['suggested_rate'] = $rates['last_customer_rate'];
            $this->lines[$idx]['today_avg_rate'] = $rates['today_avg_rate'];
            if ($rates['last_customer_rate']) {
                $this->lines[$idx]['rate'] = $rates['last_customer_rate'];
            }

            $qty = (float) ($this->lines[$idx]['qty'] ?? 0);
            if ($qty > 0 && $item && (float) $item->default_pack_kg > 0) {
                $this->lines[$idx]['weight'] = number_format($qty * (float) $item->default_pack_kg, 3, '.', '');
            }
        }

        if ($field === 'lot_id' && $value) {
            $lot = Lot::query()->find((int) $value);
            if ($lot) {
                $this->lines[$idx]['supplier_id'] = $lot->supplier_id;
            }
        }

        if ($field === 'qty') {
            $item = Item::query()->find((int) ($this->lines[$idx]['item_id'] ?? 0));
            if ($item && (float) $item->default_pack_kg > 0) {
                $this->lines[$idx]['weight'] = number_format((float) $value * (float) $item->default_pack_kg, 3, '.', '');
            }
        }

        $this->recalculateLine($idx);
    }

    protected function recalculateLine(int $idx): void
    {
        $row = $this->lines[$idx];
        $qty = number_format((float) ($row['qty'] ?? 0), 3, '.', '');
        $wt = number_format((float) ($row['weight'] ?? 0), 3, '.', '');
        $rate = number_format((float) ($row['rate'] ?? 0), 2, '.', '');
        $basis = bccomp($wt, '0.000', 3) > 0 ? $wt : $qty;
        $this->lines[$idx]['amount'] = bcmul($basis, $rate, 2);

        $this->recalculateCharges();
        $this->evaluateCreditWarning();
    }

    public function recalculateCharges(): void
    {
        $totalQty = '0.000';
        $totalWeight = '0.000';
        $subTotal = '0.00';

        foreach ($this->lines as $line) {
            $sign = ! empty($line['is_return']) ? -1 : 1;
            $qty = number_format((float) ($line['qty'] ?? 0), 3, '.', '');
            $wt = number_format((float) ($line['weight'] ?? 0), 3, '.', '');
            $amt = number_format((float) ($line['amount'] ?? 0), 2, '.', '');
            if ($sign > 0) {
                $totalQty = bcadd($totalQty, $qty, 3);
                $totalWeight = bcadd($totalWeight, $wt, 3);
                $subTotal = bcadd($subTotal, $amt, 2);
            }
        }

        foreach ($this->charges as $i => $ch) {
            $rate = number_format((float) ($ch['rate'] ?? 0), 2, '.', '');
            $amt = match ($ch['basis']) {
                ChargeBasis::PER_CRATE->value => bcmul($totalQty, $rate, 2),
                ChargeBasis::PER_KG->value => bcmul($totalWeight, $rate, 2),
                ChargeBasis::PERCENT_OF_AMOUNT->value => bcmul($subTotal, bcdiv($rate, '100', 4), 2),
                default => $rate,
            };
            $this->charges[$i]['amount'] = $amt;
        }
    }

    protected function evaluateCreditWarning(): void
    {
        $this->creditWarning = null;
        if (! $this->customerSnapshot || (float) $this->customerSnapshot['credit_limit'] <= 0) {
            return;
        }

        $action = (string) Setting::get('sales.credit_limit_action', 'warn');
        $totals = $this->totals;
        $unpaid = bcsub($totals['total'], number_format((float) $this->paidAmount, 2, '.', ''), 2);
        $projected = bcadd($this->customerSnapshot['outstanding_signed'], $unpaid, 2);

        if (bccomp($projected, $this->customerSnapshot['credit_limit'], 2) > 0 && $action === 'warn') {
            $this->creditWarning = __('m06.credit_limit_warning', [
                'limit' => money($this->customerSnapshot['credit_limit']),
                'projected' => money($projected),
            ]);
        }
    }

    public function addRow(): void
    {
        $this->lines[] = $this->blankLine();
    }

    public function removeRow(int $idx): void
    {
        if (count($this->lines) <= 1) {
            $this->lines = [$this->blankLine()];
            return;
        }
        unset($this->lines[$idx]);
        $this->lines = array_values($this->lines);
        $this->recalculateCharges();
    }

    // Auction Mode
    public function addAuctionBid(): void
    {
        if (! $this->auctionBidCustomerId || ! is_numeric($this->auctionBidRate) || (float) $this->auctionBidRate <= 0) {
            return;
        }

        $customer = Party::query()->find($this->auctionBidCustomerId);
        if (! $customer) {
            return;
        }

        $this->auctionBids[] = [
            'customer_id' => $customer->id,
            'customer_name' => $customer->localizedName(),
            'rate' => (float) $this->auctionBidRate,
        ];
        usort($this->auctionBids, fn (array $a, array $b): int => $b['rate'] <=> $a['rate']);
        $this->auctionBidRate = '';
    }

    public function sellToHighestBidder(): void
    {
        if (! $this->auctionLotId || $this->auctionBids === []) {
            return;
        }

        $top = $this->auctionBids[0];
        $lot = Lot::query()->find($this->auctionLotId);
        if (! $lot) {
            return;
        }

        $this->selectCustomer($top['customer_id']);
        $newLine = [
            'item_id' => $lot->item_id,
            'lot_id' => $lot->id,
            'supplier_id' => $lot->supplier_id,
            'qty' => (string) $lot->balance_qty,
            'weight' => (string) $lot->balance_weight,
            'rate' => number_format($top['rate'], 2, '.', ''),
            'amount' => '0.00',
            'is_return' => false,
            'suggested_rate' => null,
            'today_avg_rate' => null,
        ];

        if (count($this->lines) === 1 && empty($this->lines[0]['item_id'])) {
            $this->lines[0] = $newLine;
        } else {
            $this->lines[] = $newLine;
        }
        $this->recalculateLine(count($this->lines) - 1);
        $this->auctionBids = [];
    }

    public function save(bool $hold = false, bool $printAfter = false): void
    {
        $this->errorBanner = null;

        try {
            $existing = $this->saleId ? Sale::query()->findOrFail($this->saleId) : null;
            if ($existing) {
                $this->authorize('update', $existing);
            } else {
                $this->authorize('create', Sale::class);
            }

            $payments = [];
            if ($this->paymentMode === PaymentMode::MIXED->value) {
                if ((float) $this->cashAmount > 0) {
                    $payments[] = ['mode' => 'cash', 'amount' => $this->cashAmount];
                }
                if ((float) $this->upiAmount > 0) {
                    $payments[] = ['mode' => 'upi', 'amount' => $this->upiAmount, 'ref_no' => $this->upiRefNo];
                }
            } elseif (in_array($this->paymentMode, [PaymentMode::CASH->value, PaymentMode::UPI->value], true)) {
                $amt = (float) $this->paidAmount > 0 ? $this->paidAmount : $this->totals['total'];
                $payments[] = ['mode' => $this->paymentMode, 'amount' => $amt, 'ref_no' => $this->upiRefNo];
            }

            $sale = app(SaleService::class)->saveSale(
                header: [
                    'date' => $this->date,
                    'customer_id' => $this->customerId,
                    'walk_in_name' => $this->walkInName,
                    'salesman_id' => $this->salesmanId,
                    'broker_id' => $this->brokerId,
                    'discount' => $this->discount,
                    'round_off' => $this->roundOff,
                    'payment_mode' => $this->paymentMode,
                    'paid_amount' => $this->paidAmount,
                    'is_auction' => $this->auctionMode,
                    'remarks' => $this->remarks,
                ],
                lines: $this->lines,
                charges: $this->charges,
                payments: $payments,
                crateIssues: $this->crateIssues,
                hold: $hold,
                existing: $existing
            );

            $msgKey = $hold ? 'm06.held_success' : 'm06.saved_success';
            $this->dispatch('mandi-toast', type: 'success', message: __($msgKey, ['no' => $sale->bill_no]));

            if ($printAfter && ! $hold) {
                $this->dispatch('open-print-bill', url: route('sales.print', ['sale' => $sale, 'format' => '80mm']));
            }

            $this->resetBill();
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            $this->errorBanner = $msg;
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->errorBanner = $e->getMessage();
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function openHeldModal(): void
    {
        $this->showHeldModal = true;
    }

    public function resumeHeldBill(int $saleId): void
    {
        $sale = Sale::query()->findOrFail($saleId);
        $this->authorize('update', $sale);
        $this->loadSale($sale);
        $this->showHeldModal = false;
    }

    #[Computed]
    public function totals(): array
    {
        $sub = '0.00';
        foreach ($this->lines as $l) {
            $amt = number_format((float) ($l['amount'] ?? 0), 2, '.', '');
            $sub = ! empty($l['is_return']) ? bcsub($sub, $amt, 2) : bcadd($sub, $amt, 2);
        }
        $extra = '0.00';
        foreach ($this->charges as $c) {
            $extra = bcadd($extra, number_format((float) ($c['amount'] ?? 0), 2, '.', ''), 2);
        }
        $disc = number_format((float) $this->discount, 2, '.', '');
        $round = number_format((float) $this->roundOff, 2, '.', '');
        $total = bcadd(bcsub(bcadd($sub, $extra, 2), $disc, 2), $round, 2);

        return [
            'sub_total' => $sub,
            'extra_charges' => $extra,
            'total' => $total,
        ];
    }

    #[Computed]
    public function filteredCustomers(): Collection
    {
        $q = Party::query()
            ->whereIn('type', [PartyType::CUSTOMER->value, PartyType::BOTH->value])
            ->where('is_active', true);

        if (trim($this->customerSearch) !== '') {
            $term = '%' . trim($this->customerSearch) . '%';
            $q->where(fn ($sub) => $sub->where('name', 'like', $term)->orWhere('code', 'like', $term)->orWhere('mobile', 'like', $term));
        }

        return $q->orderBy('name')->limit(20)->get();
    }

    #[Computed]
    public function items(): Collection
    {
        return Item::query()->where('is_active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function openLots(): Collection
    {
        return Lot::query()
            ->with(['item', 'supplier'])
            ->where('status', LotStatus::OPEN)
            ->where('balance_qty', '>', 0)
            ->orderBy('lot_date')
            ->orderBy('id')
            ->limit(100)
            ->get();
    }

    #[Computed]
    public function salesmen(): Collection
    {
        return Salesman::query()->where('is_active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function crateTypes(): Collection
    {
        return CrateType::query()->where('is_active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function heldBills(): Collection
    {
        return Sale::query()->with('customer')->where('status', SaleStatus::HELD)->orderByDesc('id')->limit(20)->get();
    }

    public function render()
    {
        return view('livewire.sales.quick-sale-entry', [
            'title' => $this->saleId ? __('m06.edit_sale') : __('m06.quick_sale'),
        ]);
    }
}
