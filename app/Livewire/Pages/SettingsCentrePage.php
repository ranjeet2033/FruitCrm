<?php

namespace App\Livewire\Pages;

use App\Contracts\AiHelperInterface;
use App\Models\BackupLog;
use App\Models\Branch;
use App\Models\InterBranchTransfer;
use App\Models\Item;
use App\Models\ProductLicence;
use App\Services\BackupAndImportService;
use App\Services\LicenceService;
use App\Services\MultiBranchService;
use App\Support\Setting;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class SettingsCentrePage extends Component
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

        protected string $view = 'livewire.pages.settings-centre';

    public string $activeTab = 'settings';

    public string $settingSearch = '';

    /** @var array<string, mixed> */
    public array $settingsValues = [];

    // Inter-branch transfer
    public ?int $fromBranchId = null;

    public ?int $toBranchId = null;

    public ?int $transferItemId = null;

    public string $transferWeight = '0.000';

    public string $transferAmount = '0.00';

    // AI Helper
    public string $aiPrompt = 'Ramesh 10 crate tamatar 22 rupaye';

    public ?array $aiDraft = null;

    // Licence
    public string $licenceKey = 'MANDI-2026-PRO';

    public int $maxUsers = 15;

    public int $maxDevices = 15;

    public static function getNavigationLabel(): string
    {
        return __('m26_m28.title');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('settings_centre.view') || $user->can('settings.view'));
    }

    public function getTitle(): string
    {
        return __('m26_m28.title');
    }

    public function mount(): void
    {
        $cid = TenantContext::companyId();
        foreach (self::settingDefinitions() as $def) {
            $this->settingsValues[$def['key']] = Setting::get($def['key'], $def['default'], $cid);
        }
    }

    /**
     * @return list<array{key: string, group: string, label: string, type: string, default: mixed}>
     */
    public static function settingDefinitions(): array
    {
        return [
            ['key' => 'stock.allow_negative', 'group' => 'Stock', 'label' => 'Allow Negative Stock', 'type' => 'bool', 'default' => false],
            ['key' => 'pos.allow_negative_stock', 'group' => 'POS', 'label' => 'POS Allow Negative Stock', 'type' => 'bool', 'default' => true],
            ['key' => 'sale.credit_limit_block', 'group' => 'Credit', 'label' => 'Block Sale on Credit Limit Exceeded', 'type' => 'bool', 'default' => false],
            ['key' => 'sale.overdue_days_block', 'group' => 'Credit', 'label' => 'Overdue Days Block Threshold', 'type' => 'text', 'default' => '30'],
            ['key' => 'gst.mandi_fee_payer', 'group' => 'Tax', 'label' => 'Mandi Fee Payer (buyer/seller)', 'type' => 'text', 'default' => 'buyer'],
            ['key' => 'features.ripening', 'group' => 'Features', 'label' => 'Enable Fruit Ripening Fields', 'type' => 'bool', 'default' => true],
            ['key' => 'features.pos', 'group' => 'Features', 'label' => 'Enable Retail POS', 'type' => 'bool', 'default' => true],
            ['key' => 'features.gst', 'group' => 'Features', 'label' => 'Enable GST & Compliance', 'type' => 'bool', 'default' => true],
            ['key' => 'features.multi_branch', 'group' => 'Features', 'label' => 'Enable Multi-Branch', 'type' => 'bool', 'default' => true],
            ['key' => 'ai.enabled', 'group' => 'AI', 'label' => 'Enable AI Helpers (Draft Only)', 'type' => 'bool', 'default' => false],
            ['key' => 'ui.theme', 'group' => 'Theme', 'label' => 'Default Theme (light/dark)', 'type' => 'text', 'default' => 'light'],
            ['key' => 'security.session_timeout_minutes', 'group' => 'Security', 'label' => 'Session Timeout (Minutes)', 'type' => 'text', 'default' => '60'],
            ['key' => 'backup.keep_days', 'group' => 'Backup', 'label' => 'Backup Retention Days', 'type' => 'text', 'default' => '30'],
            ['key' => 'backup.remote_disk', 'group' => 'Backup', 'label' => 'Remote Backup Disk (local/s3/gdrive/ftp)', 'type' => 'text', 'default' => 'local'],
        ];
    }

    public function saveSettings(): void
    {
        $cid = TenantContext::companyId();
        foreach (self::settingDefinitions() as $def) {
            $val = $this->settingsValues[$def['key']] ?? $def['default'];
            Setting::set($def['key'], $def['type'] === 'bool' ? (bool) $val : $val, strtolower($def['group']), $cid);
        }

        $this->dispatch('mandi-toast', type: 'success', message: __('m26_m28.settings_saved'));
    }

    public function runManualBackup(BackupAndImportService $backup): void
    {
        $log = $backup->createBackup(TenantContext::companyId());
        $this->dispatch('mandi-toast', type: 'success', message: __('m26_m28.backup_done') . " ({$log->status})");
    }

    public function saveInterBranchTransfer(MultiBranchService $service): void
    {
        $service->transferBetweenBranches([
            'date' => now()->toDateString(),
            'from_branch_id' => (int) $this->fromBranchId,
            'to_branch_id' => (int) $this->toBranchId,
            'item_id' => (int) $this->transferItemId,
            'weight' => $this->transferWeight,
            'settlement_amount' => $this->transferAmount,
        ]);

        $this->dispatch('mandi-toast', type: 'success', message: 'Inter-branch transfer settled');
    }

    public function parseAiDraft(AiHelperInterface $ai): void
    {
        $this->aiDraft = $ai->parseQuickEntryText($this->aiPrompt, TenantContext::companyId());
    }

    public function activateLicence(LicenceService $service): void
    {
        $service->activate($this->licenceKey, $this->maxUsers, $this->maxDevices);
        $this->dispatch('mandi-toast', type: 'success', message: __('m26_m28.licence_saved'));
    }

    public function getViewData(): array
    {
        $cid = TenantContext::companyId();
        $defs = array_values(array_filter(self::settingDefinitions(), function ($d) {
            if ($this->settingSearch === '') {
                return true;
            }
            $q = mb_strtolower($this->settingSearch);

            return str_contains(mb_strtolower($d['key'] . ' ' . $d['group'] . ' ' . $d['label']), $q);
        }));

        return [
            'definitions' => $defs,
            'backupLogs' => BackupLog::where('company_id', $cid)->latest('id')->limit(20)->get(),
            'branches' => Branch::withoutGlobalScope('company')->where('company_id', $cid)->get(),
            'items' => Item::withoutGlobalScope('company')->where('company_id', $cid)->orderBy('name')->limit(50)->get(),
            'transfers' => InterBranchTransfer::withoutGlobalScope('company')->where('company_id', $cid)->with(['fromBranch', 'toBranch', 'item'])->latest('id')->limit(20)->get(),
            'licences' => ProductLicence::withoutGlobalScope('company')->where('company_id', $cid)->get(),
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.settings-centre', $this->getViewData());
    }
}
