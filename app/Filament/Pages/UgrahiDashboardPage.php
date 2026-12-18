<?php

namespace App\Filament\Pages;

use App\Enums\FollowupStatus;
use App\Enums\PartyType;
use App\Models\Area;
use App\Models\BadDebtWriteOff;
use App\Models\Followup;
use App\Models\Party;
use App\Models\Receipt;
use App\Services\CollectionService;
use App\Support\TenantContext;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Gate;

class UgrahiDashboardPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 14;

    protected string $view = 'filament.pages.ugrahi-dashboard';

    public string $activeTab = 'register';

    public int $cycleDays = 7;

    public string $fromDate = '';

    public string $toDate = '';

    public ?int $areaId = null;

    public int $absentDays = 7;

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

    public static function canAccess(): bool
    {
        return auth()->user()?->can('receipts.view')
            || auth()->user()?->can('collection.view')
            || auth()->user()?->can('collection.manage')
            ?? false;
    }

    public function mount(): void
    {
        $this->fromDate = now()->subDays(7)->toDateString();
        $this->toDate = now()->toDateString();
        $this->followupPromisedDate = now()->addDays(2)->toDateString();
    }

    public function addFollowup(): void
    {
        if (! $this->followupPartyId || trim($this->followupNote) === '') {
            return;
        }
        Followup::query()->create([
            'company_id' => TenantContext::companyId(),
            'branch_id' => TenantContext::branchId(),
            'party_id' => $this->followupPartyId,
            'date' => now()->toDateString(),
            'note' => $this->followupNote,
            'promised_date' => $this->followupPromisedDate ?: null,
            'promised_amount' => $this->followupPromisedAmount,
            'status' => FollowupStatus::PENDING,
            'user_id' => auth()->id(),
        ]);
        $this->followupNote = '';
        Notification::make()->title('Follow-up saved.')->success()->send();
    }

    public function requestWriteOff(): void
    {
        if (! $this->bdPartyId || (float) $this->bdAmount <= 0 || trim($this->bdReason) === '') {
            return;
        }
        app(CollectionService::class)->requestBadDebtWriteOff($this->bdPartyId, $this->bdAmount, $this->bdReason);
        $this->bdAmount = '0.00';
        $this->bdReason = '';
        Notification::make()->title('Bad debt write-off requested.')->success()->send();
    }

    public function approveWriteOff(int $id): void
    {
        $wo = BadDebtWriteOff::query()->findOrFail($id);
        Gate::authorize('approve', $wo);
        app(CollectionService::class)->approveBadDebtWriteOff($wo);
        Notification::make()->title('Bad debt write-off approved & posted.')->success()->send();
    }

    protected function getViewData(): array
    {
        $svc = app(CollectionService::class);

        return [
            'areas' => Area::query()->orderBy('name')->get(),
            'customers' => Party::query()->whereIn('type', [PartyType::CUSTOMER->value, PartyType::BOTH->value])->orderBy('name')->get(),
            'register' => $this->activeTab === 'register' ? $svc->ugrahiRegister($this->cycleDays, $this->fromDate, $this->toDate, $this->areaId) : collect(),
            'ageing' => $this->activeTab === 'ageing' ? $svc->overdueAgeing() : [],
            'absent' => $this->activeTab === 'ageing' ? $svc->absentCustomers($this->absentDays) : collect(),
            'followups' => $this->activeTab === 'followups' ? Followup::query()->with('party')->orderBy('promised_date')->limit(50)->get() : collect(),
            'writeOffs' => $this->activeTab === 'bad_debts' ? BadDebtWriteOff::query()->with('party')->orderByDesc('id')->get() : collect(),
            'dayReceipts' => $this->activeTab === 'reports' ? Receipt::query()->with(['party', 'collector'])->whereDate('date', '>=', $this->fromDate)->whereDate('date', '<=', $this->toDate)->orderByDesc('date')->get() : collect(),
        ];
    }
}
