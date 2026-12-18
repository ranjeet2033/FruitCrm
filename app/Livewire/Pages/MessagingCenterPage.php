<?php

namespace App\Livewire\Pages;

use App\Models\Area;
use App\Models\MessageLog;
use App\Models\MessageOptout;
use App\Models\MessageTemplate;
use App\Models\Party;
use App\Services\MessagingService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class MessagingCenterPage extends Component
{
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

    public function getTitle(): string
    {
        return __('m23.title');
    }

    public function updatedSelectedTemplateId(): void
    {
        if ($this->selectedTemplateId) {
            $tpl = MessageTemplate::withoutGlobalScope('company')->find($this->selectedTemplateId);
            if ($tpl) {
                $this->messageBody = $tpl->body;
                $this->channel = $tpl->channel;
            }
        }
    }

    public function sendBulk(MessagingService $service): void
    {
        $cid = TenantContext::companyId();
        $parties = Party::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->where('is_active', true)
            ->when($this->areaId, fn ($q) => $q->where('area_id', $this->areaId))
            ->get();

        $tpl = $this->selectedTemplateId ? MessageTemplate::withoutGlobalScope('company')->find($this->selectedTemplateId) : null;
        $res = $service->sendBulk($parties, $this->channel, $this->messageBody, $tpl);

        $this->dispatch('mandi-toast', type: 'success', message: __('m23.queued_summary', ['queued' => $res['queued'], 'skipped' => $res['skipped_optout']]));
    }

    public function sendTest(MessagingService $service): void
    {
        if (! $this->testPartyId) {
            return;
        }
        $party = Party::withoutGlobalScope('company')->findOrFail($this->testPartyId);
        $service->sendToParty($party, $this->channel, $this->messageBody);
        $this->dispatch('mandi-toast', type: 'success', message: 'Test message queued');
    }

    public function saveTemplate(): void
    {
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
        $this->dispatch('mandi-toast', type: 'success', message: __('m23.template_saved'));
    }

    public function resendFailed(int $logId, MessagingService $service): void
    {
        $service->resendFailed($logId);
        $this->dispatch('mandi-toast', type: 'success', message: __('m23.resent_ok'));
    }

    public function addOptout(): void
    {
        if (! $this->optoutPartyId) {
            return;
        }
        MessageOptout::withoutGlobalScope('company')->firstOrCreate(
            ['company_id' => TenantContext::companyId(), 'party_id' => $this->optoutPartyId, 'channel' => $this->optoutChannel],
            ['reason' => $this->optoutReason ?: 'Requested by party']
        );
        $this->optoutReason = '';
        $this->dispatch('mandi-toast', type: 'success', message: __('m23.optout_saved'));
    }

    public function getViewData(): array
    {
        $cid = TenantContext::companyId();
        $service = app(MessagingService::class);
        $parties = Party::withoutGlobalScope('company')->where('company_id', $cid)->where('is_active', true)->orderBy('name')->limit(100)->get();
        $sampleParty = $this->testPartyId ? $parties->firstWhere('id', $this->testPartyId) : $parties->first();

        $preview = $service->renderBody($this->messageBody, [
            'party_name' => $sampleParty?->name ?? 'Ramesh Trader',
            'amount' => '12,500.00',
            'bill_no' => 'SL-001',
        ]);

        return [
            'areas' => Area::withoutGlobalScope('company')->where('company_id', $cid)->orderBy('name')->get(),
            'parties' => $parties,
            'templates' => MessageTemplate::withoutGlobalScope('company')->where('company_id', $cid)->get(),
            'logs' => MessageLog::withoutGlobalScope('company')
                ->where('company_id', $cid)
                ->when($this->logStatusFilter !== '', fn ($q) => $q->where('status', $this->logStatusFilter))
                ->with('party')
                ->latest('id')
                ->limit(50)
                ->get(),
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
