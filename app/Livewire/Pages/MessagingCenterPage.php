<?php

namespace App\Livewire\Pages;

use App\Models\Area;
use App\Models\MessageLog;
use App\Models\MessageOptout;
use App\Models\MessageTemplate;
use App\Models\Party;
use App\Services\MessagingService;
use App\Support\TenantContext;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class MessagingCenterPage extends Component
{
    use WithPagination;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected string $view = 'livewire.pages.messaging-center';

    public string $activeTab = 'bulk';

    public string $channel = 'whatsapp';

    public ?int $areaId = null;

    public ?int $selectedTemplateId = null;

    public string $messageBody = 'Namaste {party_name}, reminder for your pending balance Rs {amount}.';

    public ?int $testPartyId = null;

    // Template create
    public string $tplName = '';

    public string $tplCode = '';

    public string $tplLang = 'hi';

    public string $tplBody = '';

    // Log filter
    public string $logStatusFilter = '';

    public string $logSearch = '';

    // Optout
    public ?int $optoutPartyId = null;

    public string $optoutChannel = 'all';

    public string $optoutReason = '';

    public static function getNavigationLabel(): string
    {
        return __('m23.title');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('messaging.view'));
    }

    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && (
                $user->hasAnyRole(['Super Admin', 'Owner'])
                || $user->can('messaging.create')
                || $user->can('messaging.edit')
                || $user->can('messaging.manage')
            ),
            403
        );
    }

    public function getTitle(): string
    {
        return __('m23.title');
    }

    public function updatedSelectedTemplateId(): void
    {
        if ($this->selectedTemplateId) {
            $tpl = MessageTemplate::withoutGlobalScope('company')
                ->where('company_id', TenantContext::companyId())
                ->find($this->selectedTemplateId);
            if ($tpl) {
                $this->messageBody = $tpl->body;
                $this->channel = $tpl->channel;
            }
        }
    }

    public function updatedLogStatusFilter(): void
    {
        $this->resetPage('logsPage');
    }

    public function updatedLogSearch(): void
    {
        $this->resetPage('logsPage');
    }

    public function sendBulk(MessagingService $service): void
    {
        $this->authorizeWrite();

        $this->validate([
            'channel' => ['required', 'in:whatsapp,sms,email'],
            'messageBody' => ['required', 'string', 'min:2'],
        ]);

        try {
            $cid = TenantContext::companyId();
            $parties = Party::withoutGlobalScope('company')
                ->where('company_id', $cid)
                ->where('is_active', true)
                ->when($this->areaId, fn ($q) => $q->where('area_id', $this->areaId))
                ->get();

            $tpl = $this->selectedTemplateId
                ? MessageTemplate::withoutGlobalScope('company')->where('company_id', $cid)->find($this->selectedTemplateId)
                : null;
            $res = $service->sendBulk($parties, $this->channel, $this->messageBody, $tpl);

            $this->resetErrorBag('bulk');
            $this->dispatch('mandi-toast', type: 'success', message: __('m23.queued_summary', ['queued' => $res['queued'], 'skipped' => $res['skipped_optout']]));
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('bulk', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('bulk', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function sendTest(MessagingService $service): void
    {
        $this->authorizeWrite();

        if (! $this->testPartyId) {
            $this->dispatch('mandi-toast', type: 'error', message: 'Please select a Test Party first.');

            return;
        }

        $this->validate([
            'messageBody' => ['required', 'string', 'min:2'],
        ]);

        try {
            $party = Party::withoutGlobalScope('company')
                ->where('company_id', TenantContext::companyId())
                ->findOrFail($this->testPartyId);
            $service->sendToParty($party, $this->channel, $this->messageBody);
            $this->dispatch('mandi-toast', type: 'success', message: 'Test message queued');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function saveTemplate(): void
    {
        $this->authorizeWrite();

        $this->validate([
            'tplName' => ['required', 'string', 'max:100'],
            'tplCode' => ['required', 'string', 'max:60'],
            'tplLang' => ['required', 'in:hi,en'],
            'tplBody' => ['required', 'string', 'min:2'],
        ]);

        try {
            MessageTemplate::create([
                'company_id' => TenantContext::companyId(),
                'branch_id' => TenantContext::branchId(),
                'name' => trim($this->tplName),
                'code' => strtolower(trim($this->tplCode)),
                'channel' => $this->channel,
                'language' => $this->tplLang,
                'body' => $this->tplBody,
                'is_active' => true,
            ]);

            $this->tplName = '';
            $this->tplCode = '';
            $this->tplBody = '';
            $this->resetErrorBag('template');
            $this->dispatch('mandi-toast', type: 'success', message: __('m23.template_saved'));
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->implode(' ');
            $this->addError('template', $msg);
            $this->dispatch('mandi-toast', type: 'error', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('template', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function resendFailed(int $logId, MessagingService $service): void
    {
        $this->authorizeWrite();

        try {
            $res = $service->resendFailed($logId, TenantContext::companyId());
            if (! $res) {
                $this->dispatch('mandi-toast', type: 'error', message: 'Message log not found.');

                return;
            }
            $this->dispatch('mandi-toast', type: 'success', message: __('m23.resent_ok'));
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function addOptout(): void
    {
        $this->authorizeWrite();

        if (! $this->optoutPartyId) {
            $this->dispatch('mandi-toast', type: 'error', message: 'Please select a party to opt-out.');

            return;
        }

        try {
            $cid = TenantContext::companyId();
            $party = Party::withoutGlobalScope('company')->where('company_id', $cid)->findOrFail($this->optoutPartyId);

            MessageOptout::withoutGlobalScope('company')->firstOrCreate(
                ['company_id' => $cid, 'party_id' => $party->id, 'channel' => $this->optoutChannel],
                ['reason' => $this->optoutReason ?: 'Requested by party']
            );
            $this->optoutReason = '';
            $this->dispatch('mandi-toast', type: 'success', message: __('m23.optout_saved'));
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function removeOptout(int $id): void
    {
        $this->authorizeWrite();

        try {
            MessageOptout::withoutGlobalScope('company')->where('company_id', TenantContext::companyId())->findOrFail($id)->delete();
            $this->dispatch('mandi-toast', type: 'info', message: 'Opt-out removed.');
        } catch (\Throwable $e) {
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function getViewData(): array
    {
        $cid = TenantContext::companyId();
        $service = app(MessagingService::class);
        $parties = Party::withoutGlobalScope('company')->where('company_id', $cid)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code', 'mobile']);
        $sampleParty = $this->testPartyId ? $parties->firstWhere('id', $this->testPartyId) : $parties->first();

        $preview = $service->renderBody($this->messageBody, [
            'party_name' => $sampleParty?->name ?? 'Ramesh Trader',
            'amount' => '12,500.00',
            'bill_no' => 'SL-001',
        ]);

        return [
            'areas' => Area::withoutGlobalScope('company')->where('company_id', $cid)->orderBy('name')->get(),
            'messagingDriver' => (string) config('mandi.messaging_driver', 'log'),
            'liveProviderConfigured' => $service->isLiveProviderConfigured(),
            'parties' => $parties,
            'templates' => MessageTemplate::withoutGlobalScope('company')->where('company_id', $cid)->get(),
            'logs' => MessageLog::withoutGlobalScope('company')
                ->where('company_id', $cid)
                ->when($this->logStatusFilter !== '', fn ($q) => $q->where('status', $this->logStatusFilter))
                ->when(trim($this->logSearch) !== '', function ($q): void {
                    $s = '%' . trim($this->logSearch) . '%';
                    $q->where(fn ($sub) => $sub->where('recipient', 'like', $s)
                        ->orWhereHas('party', fn ($pq) => $pq->where('name', 'like', $s)->orWhere('code', 'like', $s)));
                })
                ->with('party')
                ->latest('id')
                ->paginate(20, ['*'], 'logsPage'),
            'optouts' => MessageOptout::withoutGlobalScope('company')->where('company_id', $cid)->with('party')->get(),
            'preview' => $preview,
            'waMeUrl' => $service->buildWaMeLink($sampleParty?->mobile, $preview),
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.messaging-center', $this->getViewData());
    }
}
