<?php

namespace App\Livewire\Pages;

use App\Enums\PrintDocType;
use App\Enums\PrintPaperSize;
use App\Models\ChequeLayout;
use App\Models\PrintFormat;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class PrintDesignerPage extends Component
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

        protected string $view = 'livewire.pages.print-designer';

    public string $docType = 'customer_bill';

    public ?int $selectedFormatId = null;

    public string $paperSize = '80mm';

    public string $language = 'bilingual';

    public int $fontSize = 12;

    public string $logoPosition = 'left';

    public string $headerText = '';

    public string $footerText = '';

    public int $copiesCount = 1;

    public bool $showDuplicateWatermark = true;

    public bool $showUpiQr = true;

    public bool $showBillQr = true;

    // Cheque Calibration
    public ?int $chequeLayoutId = null;

    public string $dateX = '152.00';

    public string $dateY = '10.00';

    public string $payeeX = '22.00';

    public string $payeeY = '24.00';

    public string $wordsX = '28.00';

    public string $wordsY = '36.00';

    public string $amountX = '155.00';

    public string $amountY = '36.00';

    public static function getNavigationGroup(): ?string
    {
        return __('menu.groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('m09_m25.print_designer');
    }

    public function getTitle(): string
    {
        return __('m09_m25.print_designer');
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
            || $user->can('print_formats.view')
            || $user->can('settings.manage')
            || $user->can('settings.view')
        );
    }

    protected function authorizeWrite(): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && (
                $user->hasAnyRole(['Super Admin', 'Owner'])
                || $user->can('print_formats.create')
                || $user->can('print_formats.edit')
                || $user->can('print_formats.manage')
                || $user->can('settings.manage')
            ),
            403
        );
    }

    public function mount(): void
    {
        $this->loadDefaultFormat();
        $layout = ChequeLayout::query()
            ->where('company_id', TenantContext::companyId())
            ->first();
        if ($layout) {
            $this->loadChequeLayout($layout);
        }
    }

    public function updatedDocType(): void
    {
        $this->resetErrorBag();
        $this->loadDefaultFormat();
    }

    public function updatedChequeLayoutId($value): void
    {
        if (! $value) {
            return;
        }
        $layout = ChequeLayout::query()
            ->where('company_id', TenantContext::companyId())
            ->find($value);
        if ($layout) {
            $this->loadChequeLayout($layout);
        }
    }

    public function loadFormat(int $id): void
    {
        $fmt = PrintFormat::query()
            ->where('company_id', TenantContext::companyId())
            ->findOrFail($id);
        $this->selectedFormatId = $fmt->id;
        $this->paperSize = $fmt->paper_size?->value ?? '80mm';
        $this->language = $fmt->language ?? 'bilingual';
        $this->fontSize = (int) ($fmt->font_size ?? 12);
        $this->logoPosition = $fmt->logo_position ?? 'left';
        $this->headerText = (string) ($fmt->header_text ?? '');
        $this->footerText = (string) ($fmt->footer_text ?? '');
        $this->copiesCount = (int) ($fmt->copies_count ?? 1);
        $this->showDuplicateWatermark = (bool) $fmt->show_duplicate_watermark;
        $this->showUpiQr = (bool) ($fmt->visible_fields['show_upi_qr'] ?? true);
        $this->showBillQr = (bool) ($fmt->visible_fields['show_bill_qr'] ?? true);
    }

    protected function loadDefaultFormat(): void
    {
        $fmt = PrintFormat::query()
            ->where('company_id', TenantContext::companyId())
            ->where('doc_type', $this->docType)
            ->orderByDesc('is_default')
            ->first();
        if ($fmt) {
            $this->loadFormat($fmt->id);
        } else {
            $this->selectedFormatId = null;
            $this->paperSize = '80mm';
            $this->language = 'bilingual';
            $this->fontSize = 12;
            $this->logoPosition = 'left';
            $this->headerText = '';
            $this->footerText = '';
            $this->copiesCount = 1;
            $this->showDuplicateWatermark = true;
            $this->showUpiQr = true;
            $this->showBillQr = true;
        }
    }

    public function saveFormat(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();
        $this->validate([
            'docType' => ['required', 'string'],
            'paperSize' => ['required', 'string'],
            'language' => ['required', 'in:bilingual,en,hi'],
            'fontSize' => ['required', 'integer', 'min:8', 'max:36'],
            'logoPosition' => ['required', 'in:left,center,right,none'],
            'headerText' => ['nullable', 'string', 'max:500'],
            'footerText' => ['nullable', 'string', 'max:500'],
            'copiesCount' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        try {
            $companyId = TenantContext::companyId();

            DB::transaction(function () use ($companyId): void {
                if ($this->selectedFormatId) {
                    $fmt = PrintFormat::query()
                        ->where('company_id', $companyId)
                        ->findOrFail($this->selectedFormatId);

                    PrintFormat::query()
                        ->where('company_id', $companyId)
                        ->where('doc_type', $fmt->doc_type->value)
                        ->update(['is_default' => false]);

                    $fields = $fmt->visible_fields ?? [];
                    $fields['show_upi_qr'] = $this->showUpiQr;
                    $fields['show_bill_qr'] = $this->showBillQr;

                    $fmt->update([
                        'paper_size' => $this->paperSize,
                        'language' => $this->language,
                        'font_size' => $this->fontSize,
                        'logo_position' => $this->logoPosition,
                        'header_text' => $this->headerText,
                        'footer_text' => $this->footerText,
                        'copies_count' => $this->copiesCount,
                        'show_duplicate_watermark' => $this->showDuplicateWatermark,
                        'visible_fields' => $fields,
                        'is_default' => true,
                    ]);
                } else {
                    PrintFormat::query()
                        ->where('company_id', $companyId)
                        ->where('doc_type', $this->docType)
                        ->update(['is_default' => false]);

                    $fmt = PrintFormat::query()->create([
                        'company_id' => $companyId,
                        'doc_type' => $this->docType,
                        'preset_name' => 'Custom Default',
                        'paper_size' => $this->paperSize,
                        'language' => $this->language,
                        'font_size' => $this->fontSize,
                        'logo_position' => $this->logoPosition,
                        'header_text' => $this->headerText,
                        'footer_text' => $this->footerText,
                        'copies_count' => $this->copiesCount,
                        'show_duplicate_watermark' => $this->showDuplicateWatermark,
                        'visible_fields' => [
                            'show_upi_qr' => $this->showUpiQr,
                            'show_bill_qr' => $this->showBillQr,
                        ],
                        'is_default' => true,
                    ]);

                    $this->selectedFormatId = $fmt->id;
                }
            });

            $this->dispatch('mandi-toast', type: 'success', message: 'Print format saved as default.');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->addError('saveFormat', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    protected function loadChequeLayout(ChequeLayout $layout): void
    {
        $this->chequeLayoutId = $layout->id;
        $this->dateX = (string) $layout->date_x_mm;
        $this->dateY = (string) $layout->date_y_mm;
        $this->payeeX = (string) $layout->payee_x_mm;
        $this->payeeY = (string) $layout->payee_y_mm;
        $this->wordsX = (string) $layout->words_x_mm;
        $this->wordsY = (string) $layout->words_y_mm;
        $this->amountX = (string) $layout->amount_x_mm;
        $this->amountY = (string) $layout->amount_y_mm;
    }

    public function saveChequeLayout(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();
        if (! $this->chequeLayoutId) {
            $this->dispatch('mandi-toast', type: 'error', message: 'No cheque layout selected.');

            return;
        }

        $this->validate([
            'dateX' => ['required', 'numeric', 'min:0', 'max:300'],
            'dateY' => ['required', 'numeric', 'min:0', 'max:200'],
            'payeeX' => ['required', 'numeric', 'min:0', 'max:300'],
            'payeeY' => ['required', 'numeric', 'min:0', 'max:200'],
            'wordsX' => ['required', 'numeric', 'min:0', 'max:300'],
            'wordsY' => ['required', 'numeric', 'min:0', 'max:200'],
            'amountX' => ['required', 'numeric', 'min:0', 'max:300'],
            'amountY' => ['required', 'numeric', 'min:0', 'max:200'],
        ]);

        try {
            ChequeLayout::query()
                ->where('company_id', TenantContext::companyId())
                ->findOrFail($this->chequeLayoutId)
                ->update([
                    'date_x_mm' => $this->dateX,
                    'date_y_mm' => $this->dateY,
                    'payee_x_mm' => $this->payeeX,
                    'payee_y_mm' => $this->payeeY,
                    'words_x_mm' => $this->wordsX,
                    'words_y_mm' => $this->wordsY,
                    'amount_x_mm' => $this->amountX,
                    'amount_y_mm' => $this->amountY,
                ]);

            $this->dispatch('mandi-toast', type: 'success', message: 'Cheque calibration saved.');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->addError('chequeLayout', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    protected function getViewData(): array
    {
        $companyId = TenantContext::companyId();

        return [
            'docTypes' => PrintDocType::cases(),
            'paperSizes' => PrintPaperSize::cases(),
            'presets' => PrintFormat::query()->where('company_id', $companyId)->where('doc_type', $this->docType)->get(),
            'chequeLayouts' => ChequeLayout::query()->where('company_id', $companyId)->get(),
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.print-designer', $this->getViewData());
    }
}
