<?php

namespace Database\Seeders;

use App\Enums\PrintDocType;
use App\Enums\PrintPaperSize;
use App\Models\ChequeLayout;
use App\Models\Company;
use App\Models\PrintFormat;
use Illuminate\Database\Seeder;

class PrintFormatSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Company::withoutGlobalScope('company')->get() as $company) {
            self::seedForCompany($company->id);
        }
    }

    public static function seedForCompany(int $companyId): void
    {
        $defaultFields = [
            'show_gstin' => true,
            'show_licence' => true,
            'show_upi_qr' => true,
            'show_bill_qr' => true,
            'show_prev_balance' => true,
            'show_crate_balance' => true,
            'show_amount_words' => true,
        ];

        $presets = [
            ['name' => 'Thermal 80mm', 'paper' => PrintPaperSize::THERMAL_80MM, 'font' => 11, 'default' => true],
            ['name' => 'A5 Standard', 'paper' => PrintPaperSize::A5, 'font' => 12, 'default' => false],
            ['name' => 'A4 / Dot Matrix', 'paper' => PrintPaperSize::A4, 'font' => 13, 'default' => false],
        ];

        foreach (PrintDocType::cases() as $docType) {
            foreach ($presets as $p) {
                PrintFormat::withoutGlobalScope('company')->firstOrCreate(
                    [
                        'company_id' => $companyId,
                        'doc_type' => $docType->value,
                        'preset_name' => $p['name'],
                    ],
                    [
                        'paper_size' => $p['paper']->value,
                        'language' => 'bilingual',
                        'font_size' => $p['font'],
                        'logo_position' => 'left',
                        'header_text' => 'Thank you for your business / धन्यवाद!',
                        'footer_text' => 'Subject to Mandi Jurisdiction',
                        'copies_count' => 1,
                        'show_duplicate_watermark' => true,
                        'visible_fields' => $defaultFields,
                        'is_default' => $p['default'],
                    ]
                );
            }
        }

        ChequeLayout::withoutGlobalScope('company')->firstOrCreate(
            ['company_id' => $companyId, 'bank_name' => 'Standard CTS-2010 Cheque'],
            [
                'width_mm' => 203.00,
                'height_mm' => 92.00,
                'date_x_mm' => 152.00,
                'date_y_mm' => 10.00,
                'payee_x_mm' => 22.00,
                'payee_y_mm' => 24.00,
                'words_x_mm' => 28.00,
                'words_y_mm' => 36.00,
                'amount_x_mm' => 155.00,
                'amount_y_mm' => 36.00,
                'is_ac_payee' => true,
            ]
        );
    }
}
