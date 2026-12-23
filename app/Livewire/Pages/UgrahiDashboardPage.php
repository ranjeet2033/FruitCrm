<?php

namespace App\Livewire\Pages;

use App\Enums\FollowupStatus;
use App\Enums\PartyType;
use App\Models\Area;
use App\Models\BadDebtWriteOff;
use App\Models\Followup;
use App\Models\Party;
use App\Models\Receipt;
use App\Services\CollectionService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class UgrahiDashboardPage extends Component
{
    use WithPagination;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected string $view = 'livewire.pages.ugrahi-dashboard';

    public string $activeTab = 'register';

    public int $cycleDays = 7;

    public string $fromDate = '';

    public string $toDate = '';

    public ?int $areaId = null;

    public string $registerSearch = '';

    public int $absentDays = 7;

    public string $reportSearch = '';

    // Follow-up form
    public ?int $followupPartyId = null;

    public string $followupNote = '';

    public string $followupPromisedDate = '';

    public string $followupPromisedAmount = '0.00';

    // Bad Debt Write-Off
    public ?int $bdPartyId = null;

    public string $bdAmount = '0.00';

    public string $bdReason = '';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.trading');
    }

    public static function getNavigationLabel(): string
    {
        return __('m11.ugrahi_dashboard');
    }

    public function getTitle(): string
    {
        return __('m11.ugrahi_dashboard');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && (
            $user->hasAnyRole(['Super Admin', 'Owner'])
            || $user->can('receipts.view')
            || $user->can('collection.view')
            || $user->can('collection.manage')
        );
    }

    public function mount(): void
    {
        $this->fromDate = now()->subDays(7)->toDateString();
        $this->toDate = now()->toDateString();
        $this->followupPromisedDate = now()->addDays(2)->toDateString();
    }

    public function updatedReportSearch(): void
    {
        $this->resetPage('reportsPage');
    }

    public function updatedFromDate(): void
    {
        $this->resetPage('reportsPage');
    }

    public function updatedToDate(): void
    {
        $this->resetPage('reportsPage');
    }

    public function addFollowup(): void
    {
        Gate::authorize('create', Receipt::class);

        $this->validate([
            'followupPartyId' => ['required', 'integer', 'exists:parties,id'],
            'followupNote' => ['required', 'string', 'max:500'],
            'followupPromisedDate' => ['nullable', 'date'],
            'followupPromisedAmount' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            Followup::query()->create([
                'company_id' => TenantContext::companyId(),
                'branch_id' => TenantContext::branchId(),
                'party_id' => $this->followupPartyId,
                'date' => now()->toDateString(),
                'note' => $this->followupNote,
                'promised_date' => $this->followupPromisedDate ?: null,
                'promised_amount' => $this->followupPromisedAmount ?: '0.00',
                'status' => FollowupStatus::PENDING,
                'user_id' => auth()->id(),
            ]);
            $this->followupNote = '';
            $this->followupPromisedAmount = '0.00';
            $this->resetErrorBag('followup');
            $this->dispatch('mandi-toast', type: 'success', message: 'Follow-up saved.');
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('followup', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('followup', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function markFollowupStatus(int $id, string $status): void
    {
        Gate::authorize('create', Receipt::class);

        try {
            $fu = Followup::query()->findOrFail($id);
            $fu->update(['status' => FollowupStatus::from($status)]);
            $this->dispatch('mandi-toast', type: 'success', message: 'Follow-up status updated.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function requestWriteOff(): void
    {
        Gate::authorize('create', Receipt::class);

        $this->validate([
            'bdPartyId' => ['required', 'integer', 'exists:parties,id'],
            'bdAmount' => ['required', 'numeric', 'min:0.01'],
            'bdReason' => ['required', 'string', 'max:500'],
        ]);

        try {
            app(CollectionService::class)->requestBadDebtWriteOff($this->bdPartyId, $this->bdAmount, $this->bdReason);
            $this->bdAmount = '0.00';
            $this->bdReason = '';
            $this->resetErrorBag('bad_debt');
            $this->dispatch('mandi-toast', type: 'success', message: 'Bad debt write-off requested.');
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('bad_debt', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('bad_debt', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function approveWriteOff(int $id): void
    {
        try {
            $wo = BadDebtWriteOff::query()->findOrFail($id);
            Gate::authorize('approve', $wo);
            app(CollectionService::class)->approveBadDebtWriteOff($wo);
            $this->dispatch('mandi-toast', type: 'success', message: 'Bad debt write-off approved & posted.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    protected function getViewData(): array
    {
        $svc = app(CollectionService::class);
        $cid = TenantContext::companyId();

        $register = collect();
        if ($this->activeTab === 'register') {
            $register = $svc->ugrahiRegister($this->cycleDays, $this->fromDate, $this->toDate, $this->areaId);
            $needle = mb_strtolower(trim($this->registerSearch));
            if ($needle !== '') {
                $register = $register->filter(fn (array $r) => str_contains(mb_strtolower((string) ($r['name'] ?? '')), $needle)
                    || str_contains(mb_strtolower((string) ($r['code'] ?? '')), $needle)
                    || str_contains(mb_strtolower((string) ($r['area'] ?? '')), $needle))->values();
            }
        }

        $dayReceipts = Receipt::query()
            ->where('company_id', $cid)
            ->with(['party', 'collector'])
            ->whereDate('date', '>=', $this->fromDate)
            ->whereDate('date', '<=', $this->toDate)
            ->when(trim($this->reportSearch) !== '', function ($q): void {
                $s = '%' . trim($this->reportSearch) . '%';
                $q->where(fn ($sub) => $sub->where('receipt_no', 'like', $s)
                    ->orWhereHas('party', fn ($pq) => $pq->where('name', 'like', $s)->orWhere('code', 'like', $s)));
            })
            ->orderByDesc('date')
            ->orderByDesc('id');

        $reportTotal = $this->activeTab === 'reports' ? (string) (clone $dayReceipts)->sum('amount') : '0.00';

        return [
            'areas' => Area::query()->where('company_id', $cid)->orderBy('name')->get(),
            'customers' => Party::query()->where('company_id', $cid)->whereIn('type', [PartyType::CUSTOMER->value, PartyType::BOTH->value])->orderBy('name')->get(),
            'register' => $register,
            'ageing' => $this->activeTab === 'ageing' ? $svc->overdueAgeing() : [],
            'absent' => $this->activeTab === 'ageing' ? $svc->absentCustomers($this->absentDays) : collect(),
            'followups' => $this->activeTab === 'followups' ? Followup::query()->where('company_id', $cid)->with('party')->orderBy('promised_date')->limit(50)->get() : collect(),
            'writeOffs' => $this->activeTab === 'bad_debts' ? BadDebtWriteOff::query()->where('company_id', $cid)->with('party')->orderByDesc('id')->get() : collect(),
            'dayReceipts' => $this->activeTab === 'reports' ? $dayReceipts->paginate(20, ['*'], 'reportsPage') : collect(),
            'reportTotal' => $reportTotal,
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.ugrahi-dashboard', $this->getViewData());
    }
}
