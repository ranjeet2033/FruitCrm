<?php

namespace App\Filament\Pages;

use App\Enums\PartyType;
use App\Enums\PattiBasis;
use App\Enums\PattiStatus;
use App\Enums\PaymentMode;
use App\Exceptions\PeriodLockedException;
use App\Models\Challan;
use App\Models\Lot;
use App\Models\Party;
use App\Models\Patti;
use App\Services\PattiService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PattiManagerPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 11;

    protected string $view = 'filament.pages.patti-manager';

    public ?int $supplierId = null;

    public string $basis = 'lot';

    public ?int $lotId = null;

    public ?int $challanId = null;

    public string $fromDate = '';

    public string $toDate = '';

    public string $pattiDate = '';

    public string $advanceAdjusted = '0.00';

    public string $otherDeductions = '0.00';

    public ?int $payPattiId = null;

    public string $payDate = '';

    public string $payMode = 'cash';

    public string $payAmount = '0.00';

    public string $payRef = '';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.trading');
    }

    public static function getNavigationLabel(): string
    {
        return __('m07_m08.patti_manager');
    }

    public function getTitle(): string
    {
        return __('m07_m08.patti_manager');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('pattis.view')
            || auth()->user()?->can('patti.view')
            || auth()->user()?->can('patti.manage')
            ?? false;
    }

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
        $this->pattiDate = now()->toDateString();
        $this->payDate = now()->toDateString();
    }

    public function generateDraft(): void
    {
        try {
            $patti = app(PattiService::class)->generateDraft([
                'supplier_id' => $this->supplierId,
                'basis' => $this->basis,
                'lot_ids' => $this->lotId ? [$this->lotId] : null,
                'challan_id' => $this->challanId,
                'from_date' => $this->fromDate,
                'to_date' => $this->toDate,
                'patti_date' => $this->pattiDate,
                'advance_adjusted' => $this->advanceAdjusted,
                'other_deductions' => $this->otherDeductions,
            ]);
            Notification::make()->title("Draft Patti {$patti->patti_no} generated.")->success()->send();
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            Notification::make()->title($msg)->danger()->send();
        }
    }

    public function approve(int $pattiId): void
    {
        $patti = Patti::query()->findOrFail($pattiId);
        Gate::authorize('approve', $patti);
        app(PattiService::class)->approve($patti);
        Notification::make()->title("Patti {$patti->patti_no} approved.")->success()->send();
    }

    public function finalise(int $pattiId): void
    {
        try {
            $patti = Patti::query()->findOrFail($pattiId);
            Gate::authorize('approve', $patti);
            app(PattiService::class)->finalise($patti);
            Notification::make()->title("Patti {$patti->patti_no} finalised and posted.")->success()->send();
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            Notification::make()->title($msg)->danger()->send();
        }
    }

    public function revise(int $pattiId): void
    {
        $patti = Patti::query()->findOrFail($pattiId);
        Gate::authorize('update', $patti);
        $new = app(PattiService::class)->revise($patti);
        Notification::make()->title("Created {$new->patti_no} v{$new->version}.")->success()->send();
    }

    public function openPay(int $pattiId): void
    {
        $patti = Patti::query()->findOrFail($pattiId);
        $this->payPattiId = $patti->id;
        $this->payAmount = bcsub((string) $patti->net_payable, (string) $patti->paid_amount, 2);
        $this->payDate = now()->toDateString();
    }

    public function submitPay(): void
    {
        if (! $this->payPattiId) {
            return;
        }
        try {
            $patti = Patti::query()->findOrFail($this->payPattiId);
            app(PattiService::class)->recordPayment($patti, [
                'date' => $this->payDate,
                'mode' => $this->payMode,
                'amount' => $this->payAmount,
                'ref_no' => $this->payRef,
            ]);
            $this->payPattiId = null;
            Notification::make()->title('Payment recorded.')->success()->send();
        } catch (ValidationException|PeriodLockedException $e) {
            $msg = $e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage();
            Notification::make()->title($msg)->danger()->send();
        }
    }

    protected function getViewData(): array
    {
        return [
            'suppliers' => Party::query()->whereIn('type', [PartyType::SUPPLIER->value, PartyType::BOTH->value])->orderBy('name')->get(),
            'lots' => Lot::query()->with(['item', 'supplier'])->orderByDesc('id')->limit(100)->get(),
            'challans' => Challan::query()->with('vehicle')->orderByDesc('id')->limit(50)->get(),
            'pattis' => Patti::query()->with(['supplier', 'charges', 'payments'])->orderByDesc('id')->limit(50)->get(),
            'bases' => PattiBasis::cases(),
            'paymentModes' => PaymentMode::cases(),
            'isOwner' => auth()->user()?->hasRole('Owner') ?? false,
        ];
    }
}
