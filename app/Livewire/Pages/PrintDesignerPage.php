<?php

namespace App\Livewire\Pages;

use App\Enums\PrintDocType;
use App\Enums\PrintPaperSize;
use App\Models\ChequeLayout;
use App\Models\PrintFormat;
use App\Support\TenantContext;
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
        return auth()->user()?->can('print_formats.view')
            || auth()->user()?->can('settings.manage')
            ?? false;
    }

    public function mount(): void
    {
        $this->loadDefaultFormat();
        $layout = ChequeLayout::query()->first();
        if ($layout) {
            $this->loadChequeLayout($layout);
        }
    }

    public function updatedDocType(): void
    {
        $this->loadDefaultFormat();
    }

    public function loadFormat(int $id): void
    {
        $fmt = PrintFormat::query()->findOrFail($id);
        $this->selectedFormatId = $fmt->id;
        $this->paperSize = $fmt->paper_size?->value ?? '80mm';
        $this->language = $fmt->language;
        $this->fontSize = $fmt->font_size;
        $this->logoPosition = $fmt->logo_position;
        $this->headerText = (string) ($fmt->header_text ?? '');
        $this->footerText = (string) ($fmt->footer_text ?? '');
        $this->copiesCount = $fmt->copies_count;
        $this->showDuplicateWatermark = $fmt->show_duplicate_watermark;
        $this->showUpiQr = (bool) ($fmt->visible_fields['show_upi_qr'] ?? true);
        $this->showBillQr = (bool) ($fmt->visible_fields['show_bill_qr'] ?? true);
    }

    protected function loadDefaultFormat(): void
    {
        $fmt = PrintFormat::query()
            ->where('doc_type', $this->docType)
            ->orderByDesc('is_default')
            ->first();
        if ($fmt) {
            $this->loadFormat($fmt->id);
        }
    }

    public function saveFormat(): void
    {
        if (! $this->selectedFormatId) {
            return;
        }
        $fmt = PrintFormat::query()->findOrFail($this->selectedFormatId);
        PrintFormat::query()->where('doc_type', $fmt->doc_type->value)->update(['is_default' => false]);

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

        $this->dispatch('mandi-toast', type: 'success', message: 'Print format saved as default.');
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
        if (! $this->chequeLayoutId) {
            return;
        }
        ChequeLayout::query()->findOrFail($this->chequeLayoutId)->update([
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
    }

    protected function getViewData(): array
    {
        return [
            'docTypes' => PrintDocType::cases(),
            'paperSizes' => PrintPaperSize::cases(),
            'presets' => PrintFormat::query()->where('doc_type', $this->docType)->get(),
            'chequeLayouts' => ChequeLayout::query()->where('company_id', TenantContext::companyId())->get(),
        ];
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.print-designer', $this->getViewData());
    }
}
