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
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class SettingsCentrePage extends Component
{
    use WithPagination;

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

    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && (
                $user->hasAnyRole(['Super Admin', 'Owner'])
                || $user->can('settings.edit')
                || $user->can('settings.manage')
                || $user->can('settings_centre.manage')
            ),
            403
        );
    }

    public function getTitle(): string
    {
        return __('m26_m28.title');
    }

    public function mount(): void
    {
        $cid = TenantContext::companyId();
        foreach (self::settingDefinitions() as $def) {
            Arr::set($this->settingsValues, $def['key'], Setting::get($def['key'], $def['default'], $cid));
        }
    }

    /**
     * @return list<array{key: string, group: string, label: string, type: string, default: mixed, options?: array<string, string>}>
     */
    public static function settingDefinitions(): array
    {
        return [
            ['key' => 'stock.allow_negative', 'group' => 'Stock', 'label' => 'Allow Negative Stock', 'type' => 'bool', 'default' => false],
            ['key' => 'pos.allow_negative_stock', 'group' => 'POS', 'label' => 'POS Allow Negative Stock', 'type' => 'bool', 'default' => true],
            ['key' => 'sale.credit_limit_block', 'group' => 'Credit', 'label' => 'Block Sale on Credit Limit Exceeded', 'type' => 'bool', 'default' => false],
            ['key' => 'sale.overdue_days_block', 'group' => 'Credit', 'label' => 'Overdue Days Block Threshold', 'type' => 'number', 'default' => '30'],
            ['key' => 'gst.mandi_fee_payer', 'group' => 'Tax', 'label' => 'Mandi Fee Payer', 'type' => 'select', 'default' => 'buyer', 'options' => ['buyer' => 'Buyer', 'seller' => 'Seller']],
            ['key' => 'features.ripening', 'group' => 'Features', 'label' => 'Enable Fruit Ripening Fields', 'type' => 'bool', 'default' => true],
            ['key' => 'features.pos', 'group' => 'Features', 'label' => 'Enable Retail POS', 'type' => 'bool', 'default' => true],
            ['key' => 'features.gst', 'group' => 'Features', 'label' => 'Enable GST & Compliance', 'type' => 'bool', 'default' => true],
            ['key' => 'features.multi_branch', 'group' => 'Features', 'label' => 'Enable Multi-Branch', 'type' => 'bool', 'default' => true],
            ['key' => 'ai.enabled', 'group' => 'AI', 'label' => 'Enable AI Helpers (Draft Only)', 'type' => 'bool', 'default' => false],
            ['key' => 'ui.theme', 'group' => 'Theme', 'label' => 'Default Theme', 'type' => 'select', 'default' => 'light', 'options' => ['light' => 'Light', 'dark' => 'Dark']],
            ['key' => 'security.session_timeout_minutes', 'group' => 'Security', 'label' => 'Session Timeout (Minutes)', 'type' => 'number', 'default' => '60'],
            ['key' => 'backup.keep_days', 'group' => 'Backup', 'label' => 'Backup Retention Days', 'type' => 'number', 'default' => '30'],
            ['key' => 'backup.remote_disk', 'group' => 'Backup', 'label' => 'Remote Backup Disk', 'type' => 'select', 'default' => 'local', 'options' => ['local' => 'Local Storage', 's3' => 'Amazon S3', 'gdrive' => 'Google Drive', 'ftp' => 'FTP']],
        ];
    }

    public function saveSettings(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();

        try {
            $cid = TenantContext::companyId();
            foreach (self::settingDefinitions() as $def) {
                $val = Arr::get($this->settingsValues, $def['key'], $def['default']);
                Setting::set($def['key'], $def['type'] === 'bool' ? (bool) $val : $val, strtolower($def['group']), $cid);
            }

            $this->dispatch('mandi-toast', type: 'success', message: __('m26_m28.settings_saved'));
        } catch (\Throwable $e) {
            $this->addError('settings', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function runManualBackup(BackupAndImportService $backup): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();

        try {
            $cid = TenantContext::companyId();
            $disk = (string) Setting::get('backup.remote_disk', 'local', $cid);
            $log = $backup->createBackup($cid, $disk);
            $this->resetPage('backupPage');
            $this->dispatch('mandi-toast', type: $log->status === 'success' ? 'success' : 'error', message: __('m26_m28.backup_done') . " ({$log->status})");
        } catch (\Throwable $e) {
            $this->addError('backup', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function downloadBackup(int $logId)
    {
        $this->authorizeWrite();

        $log = BackupLog::withoutGlobalScope('company')
            ->where('company_id', TenantContext::companyId())
            ->findOrFail($logId);

        if (! Storage::disk($log->disk)->exists($log->filename)) {
            $this->dispatch('mandi-toast', type: 'error', message: 'Backup file not found on disk.');

            return null;
        }

        return Storage::disk($log->disk)->download($log->filename);
    }

    public function saveInterBranchTransfer(MultiBranchService $service): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();
        $cid = TenantContext::companyId();
        $this->validate([
            'fromBranchId' => ['required', 'integer', Rule::exists('branches', 'id')->where('company_id', $cid)],
            'toBranchId' => ['required', 'integer', Rule::exists('branches', 'id')->where('company_id', $cid), 'different:fromBranchId'],
            'transferItemId' => ['required', 'integer', Rule::exists('items', 'id')->where('company_id', $cid)],
            'transferWeight' => ['required', 'numeric', 'gt:0'],
            'transferAmount' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $service->transferBetweenBranches([
                'date' => now()->toDateString(),
                'from_branch_id' => (int) $this->fromBranchId,
                'to_branch_id' => (int) $this->toBranchId,
                'item_id' => (int) $this->transferItemId,
                'weight' => $this->transferWeight,
                'settlement_amount' => $this->transferAmount,
            ]);

            $this->transferWeight = '0.000';
            $this->transferAmount = '0.00';
            $this->resetPage('transferPage');
            $this->dispatch('mandi-toast', type: 'success', message: 'Inter-branch transfer settled');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->addError('transferWeight', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function parseAiDraft(AiHelperInterface $ai): void
    {
        $this->resetErrorBag();
        $this->validate([
            'aiPrompt' => ['required', 'string', 'min:2'],
        ]);

        try {
            $this->aiDraft = $ai->parseQuickEntryText($this->aiPrompt, TenantContext::companyId());
            $this->dispatch('mandi-toast', type: 'success', message: 'AI draft parsed.');
        } catch (\Throwable $e) {
            $this->addError('aiPrompt', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function activateLicence(LicenceService $service): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();
        $this->validate([
            'licenceKey' => ['required', 'string', 'min:4', 'max:100'],
            'maxUsers' => ['required', 'integer', 'min:1'],
            'maxDevices' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $service->activate(trim($this->licenceKey), $this->maxUsers, $this->maxDevices);
            $this->dispatch('mandi-toast', type: 'success', message: __('m26_m28.licence_saved'));
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->addError('licenceKey', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function getViewData(): array
    {
        $cid = TenantContext::companyId();
        $defs = array_values(array_filter(self::settingDefinitions(), function ($d) {
            if (trim($this->settingSearch) === '') {
                return true;
            }
            $q = mb_strtolower(trim($this->settingSearch));

            return str_contains(mb_strtolower($d['key'] . ' ' . $d['group'] . ' ' . $d['label']), $q);
        }));

        return [
            'definitions' => $defs,
            'backupLogs' => BackupLog::where('company_id', $cid)->latest('id')->paginate(15, ['*'], 'backupPage'),
            'branches' => Branch::withoutGlobalScope('company')->where('company_id', $cid)->orderBy('name')->get(),
            'items' => Item::withoutGlobalScope('company')->where('company_id', $cid)->where('is_active', true)->orderBy('name')->get(),
            'transfers' => InterBranchTransfer::withoutGlobalScope('company')->where('company_id', $cid)->with(['fromBranch', 'toBranch', 'item'])->latest('id')->paginate(15, ['*'], 'transferPage'),
            'licences' => ProductLicence::withoutGlobalScope('company')->where('company_id', $cid)->latest('id')->get(),
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.settings-centre', $this->getViewData());
    }
}
