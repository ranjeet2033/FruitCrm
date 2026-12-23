<?php

namespace App\Livewire\Pages;

use App\Services\MasterImportService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;
#[Layout('layouts.app')]
class MasterImportPage extends Component
{
    use WithFileUploads;

    protected string $view = 'livewire.pages.master-import';

            #[Url]
    public string $type = 'parties';

    public mixed $importFile = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $previewResult = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $commitResult = null;

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.masters');
    }

    public static function getNavigationLabel(): string
    {
        return __('m03.excel_import_wizard');
    }

    public function getTitle(): string
    {
        return __('m03.excel_import_wizard');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('masters.create') || $user->can('masters.manage'));
    }

    public function updatedType(): void
    {
        $this->previewResult = null;
        $this->commitResult = null;
        $this->importFile = null;
    }

    public function downloadTemplate(MasterImportService $importService)
    {
        return $this->type === 'items'
            ? $importService->downloadItemTemplate()
            : $importService->downloadPartyTemplate();
    }

    public function previewImport(MasterImportService $importService): void
    {
        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        try {
            $path = $this->importFile->getRealPath() ?: $this->importFile->path();
            $this->commitResult = null;
            $this->previewResult = $this->type === 'items'
                ? $importService->previewItemImport($path)
                : $importService->previewPartyImport($path);
        } catch (\Throwable $e) {
            $this->addError('importFile', 'Could not read Excel/CSV file: ' . $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: 'Failed to parse uploaded file.');
        }
    }

    public function commitImport(MasterImportService $importService): void
    {
        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        try {
            $path = $this->importFile->getRealPath() ?: $this->importFile->path();
            $this->commitResult = $this->type === 'items'
                ? $importService->commitItemImport($path)
                : $importService->commitPartyImport($path);

            $this->dispatch('mandi-toast', type: 'success', message: __('m03.import_completed', [
                'imported' => $this->commitResult['imported_count'],
                'errors' => $this->commitResult['error_count'],
            ]));
        } catch (\Throwable $e) {
            $this->addError('importFile', 'Import failed: ' . $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: 'Import failed. Check file format.');
        }
    }

    public function downloadErrorReport()
    {
        $path = $this->commitResult['error_report_path'] ?? null;
        if (! $path || ! file_exists($path)) {
            return null;
        }

        return response()->download($path, basename($path));
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.master-import');
    }
}
