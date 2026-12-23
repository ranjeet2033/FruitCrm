<?php

namespace App\Livewire\Pages;

use App\Models\Account;
use App\Models\DayClose;
use App\Services\DayCloseService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class DayClosePage extends Component
{
    use WithPagination;

    protected string $view = 'livewire.pages.day-close';

    public string $closeDate = '';

    public ?int $cashAccountId = null;

    /**
     * @var array<string, int|string>
     */
    public array $counts = [];

    public string $notes = '';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('m12.day_close');
    }

    public function getTitle(): string
    {
        return __('m12.day_close');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('accounts.approve') || $user->can('period.lock'));
    }

    public function mount(): void
    {
        $this->closeDate = now()->format('Y-m-d');
        $this->cashAccountId = Account::query()->where('is_cash', true)->value('id');

        foreach (DayCloseService::standardDenominations() as $d) {
            $this->counts[(string) $d] = 0;
        }
    }

    public function getBookBalanceProperty(): string
    {
        if (! $this->cashAccountId) {
            return '0.00';
        }

        return app(DayCloseService::class)->getCashBookBalance($this->closeDate, $this->cashAccountId);
    }

    public function getPhysicalTotalProperty(): string
    {
        $total = '0.00';
        foreach ($this->counts as $denom => $qty) {
            $total = bcadd($total, bcmul((string) $denom, (string) max(0, (int) $qty), 2), 2);
        }

        return $total;
    }

    public function closeDay(DayCloseService $service): void
    {
        $this->validate([
            'closeDate' => ['required', 'date'],
            'cashAccountId' => ['required', 'integer', 'exists:accounts,id'],
        ]);

        try {
            $record = $service->closeDay($this->closeDate, $this->counts, $this->notes ?: null, $this->cashAccountId);
            $this->notes = '';
            $this->resetErrorBag('dayclose');
            $this->resetPage('closesPage');
            $this->dispatch('mandi-toast', type: 'success', message: __('m12.day_closed_success', ['date' => dmy($record->close_date)]));
        } catch (\Throwable $e) {
            $this->addError('dayclose', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        $cid = TenantContext::companyId();

        return view('livewire.pages.day-close', [
            'cashAccounts' => Account::query()->where('company_id', $cid)->where('is_cash', true)->where('is_active', true)->orderBy('name')->get(),
            'recentCloses' => DayClose::query()->where('company_id', $cid)->with('cashAccount')->orderByDesc('close_date')->orderByDesc('id')->paginate(10, ['*'], 'closesPage'),
        ]);
    }
}
