<?php

namespace App\Filament\Pages;

use App\Services\MasterImportService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;
use UnitEnum;

class MasterImportPage extends Page
{
    use WithFileUploads;

    protected string $view = 'filament.pages.master-import';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?int $navigationSort = 20;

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

    public static function getNavigationGroup(): string | UnitEnum | null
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

        $path = $this->importFile->getRealPath();
        $this->commitResult = null;
        $this->previewResult = $this->type === 'items'
            ? $importService->previewItemImport($path)
            : $importService->previewPartyImport($path);
    }

    public function commitImport(MasterImportService $importService): void
    {
        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $path = $this->importFile->getRealPath();
        $this->commitResult = $this->type === 'items'
            ? $importService->commitItemImport($path)
            : $importService->commitPartyImport($path);

        Notification::make()
            ->title(__('m03.import_completed', [
                'imported' => $this->commitResult['imported_count'],
                'errors' => $this->commitResult['error_count'],
            ]))
            ->success()
            ->send();
    }

    public function downloadErrorReport()
    {
        $path = $this->commitResult['error_report_path'] ?? null;
        if (! $path || ! file_exists($path)) {
            return null;
        }

        return response()->download($path, basename($path));
    }
}
