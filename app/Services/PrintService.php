<?php

namespace App\Services;

use App\Enums\PrintDocType;
use App\Enums\SaleStatus;
use App\Models\Account;
use App\Models\Company;
use App\Models\Party;
use App\Models\PrintFormat;
use App\Models\Sale;
use App\Support\QrCodeSvg;
use App\Support\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PrintService extends BaseService
{
    public function getFormat(int $companyId, PrintDocType|string $docType, ?string $paperOrPreset = null): PrintFormat
    {
        $docVal = $docType instanceof PrintDocType ? $docType->value : $docType;

        $query = PrintFormat::withoutGlobalScope('company')
            ->where('company_id', $companyId)
            ->where('doc_type', $docVal);

        if ($paperOrPreset) {
            $matched = (clone $query)
                ->where(fn ($q) => $q->where('paper_size', $paperOrPreset)->orWhere('preset_name', $paperOrPreset))
                ->first();
            if ($matched) {
                return $matched;
            }
        }

        return (clone $query)->orderByDesc('is_default')->first()
            ?? new PrintFormat([
                'doc_type' => $docVal,
                'preset_name' => 'Default',
                'paper_size' => $paperOrPreset ?: '80mm',
                'language' => 'bilingual',
                'font_size' => 12,
                'logo_position' => 'left',
                'copies_count' => 1,
                'show_duplicate_watermark' => true,
                'visible_fields' => [
                    'show_gstin' => true,
                    'show_licence' => true,
                    'show_upi_qr' => true,
                    'show_bill_qr' => true,
                    'show_prev_balance' => true,
                    'show_crate_balance' => true,
                    'show_amount_words' => true,
                ],
            ]);
    }

    public function fontCss(): string
    {
        $devReg = str_replace('\\', '/', storage_path('fonts/NotoSansDevanagari-Regular.woff'));
        $devBold = str_replace('\\', '/', storage_path('fonts/NotoSansDevanagari-Bold.woff'));
        $latReg = str_replace('\\', '/', storage_path('fonts/NotoSans-Regular.woff'));
        $latBold = str_replace('\\', '/', storage_path('fonts/NotoSans-Bold.woff'));

        return "
            @font-face { font-family: 'MandiDevanagari'; font-style: normal; font-weight: 400; src: url('file://{$devReg}') format('woff'); }
            @font-face { font-family: 'MandiDevanagari'; font-style: normal; font-weight: 700; src: url('file://{$devBold}') format('woff'); }
            @font-face { font-family: 'MandiLatin'; font-style: normal; font-weight: 400; src: url('file://{$latReg}') format('woff'); }
            @font-face { font-family: 'MandiLatin'; font-style: normal; font-weight: 700; src: url('file://{$latBold}') format('woff'); }
        ";
    }

    public function renderPdf(string $view, array $data, string $paperSize = 'a4'): \Barryvdh\DomPDF\PDF
    {
        $pdf = Pdf::loadView($view, $data + [
            'isPdf' => true,
            'fontCss' => $this->fontCss(),
        ]);

        if ($paperSize === 'a5') {
            $pdf->setPaper('a5', 'portrait');
        } elseif ($paperSize === '80mm') {
            $pdf->setPaper([0, 0, 226.77, 650], 'portrait');
        } elseif ($paperSize === '58mm') {
            $pdf->setPaper([0, 0, 164.41, 650], 'portrait');
        } else {
            $pdf->setPaper('a4', 'portrait');
        }

        return $pdf;
    }

    public function upiQrSvg(?Company $company, float|string $amount, string $refNo, int $size = 68): string
    {
        $upiId = $company
            ? (string) Setting::get('company.upi_id', 'mandi@upi', $company->id)
            : 'mandi@upi';
        $pn = rawurlencode($company?->name ?? 'Mandi ERP');
        $amt = number_format(max(0, (float) $amount), 2, '.', '');
        $payload = "upi://pay?pa={$upiId}&pn={$pn}&am={$amt}&tn=" . rawurlencode($refNo) . '&cu=INR';

        return QrCodeSvg::make($payload, $size);
    }

    /**
     * @return array<string, mixed>
     */
    public function getCustomerBillBalances(Sale $sale): array
    {
        if (! $sale->customer_id) {
            return [
                'prev_balance' => '0.00',
                'today_bill' => number_format((float) $sale->total, 2, '.', ''),
                'paid_amount' => number_format((float) $sale->paid_amount, 2, '.', ''),
                'closing_balance' => bcsub((string) $sale->total, (string) $sale->paid_amount, 2),
                'crate_balance' => 0.0,
            ];
        }

        $ledger = Account::withoutGlobalScope('company')
            ->where('company_id', $sale->company_id)
            ->where('party_id', $sale->customer_id)
            ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Debtors'))
            ->first();

        $closing = '0.00';
        if ($ledger) {
            $bal = app(AccountService::class)->getAccountBalance($ledger, $sale->date);
            $closing = $bal['signed_net'];
        }

        $netToday = bcsub((string) $sale->total, (string) $sale->paid_amount, 2);
        $prev = bcsub($closing, $netToday, 2);

        return [
            'prev_balance' => $prev,
            'today_bill' => number_format((float) $sale->total, 2, '.', ''),
            'paid_amount' => number_format((float) $sale->paid_amount, 2, '.', ''),
            'closing_balance' => $closing,
            'crate_balance' => app(CrateService::class)->getPartyCrateBalance($sale->customer_id, $sale->company_id),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getCustomerDailyConsolidatedData(int $customerId, string $date): array
    {
        $customer = Party::query()->with('company')->findOrFail($customerId);
        $sales = Sale::query()
            ->with(['lines.item', 'charges.charge'])
            ->where('customer_id', $customerId)
            ->whereDate('date', $date)
            ->where('status', SaleStatus::ACTIVE)
            ->orderBy('id')
            ->get();

        $todayBill = '0.00';
        $todayPaid = '0.00';
        foreach ($sales as $s) {
            $todayBill = bcadd($todayBill, (string) $s->total, 2);
            $todayPaid = bcadd($todayPaid, (string) $s->paid_amount, 2);
        }

        $ledger = Account::withoutGlobalScope('company')
            ->where('company_id', $customer->company_id)
            ->where('party_id', $customerId)
            ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Debtors'))
            ->first();

        $closing = $ledger
            ? app(AccountService::class)->getAccountBalance($ledger, Carbon::parse($date))['signed_net']
            : '0.00';
        $prev = bcsub($closing, bcsub($todayBill, $todayPaid, 2), 2);

        return [
            'customer' => $customer,
            'company' => $customer->company,
            'date' => $date,
            'sales' => $sales,
            'prev_balance' => $prev,
            'today_bill' => $todayBill,
            'today_paid' => $todayPaid,
            'closing_balance' => $closing,
            'crate_balance' => app(CrateService::class)->getPartyCrateBalance($customerId, $customer->company_id),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getCustomerStatementData(int $customerId, string $fromDate, string $toDate): array
    {
        $customer = Party::query()->with('company')->findOrFail($customerId);
        $ledger = Account::withoutGlobalScope('company')
            ->where('company_id', $customer->company_id)
            ->where('party_id', $customerId)
            ->whereHas('group', fn ($q) => $q->where('name', 'Sundry Debtors'))
            ->first();

        $report = $ledger
            ? app(AccountingReportService::class)->ledgerStatement($ledger->id, $fromDate, $toDate)
            : ['opening_balance' => '0.00', 'opening_dr_cr' => \App\Enums\DrCr::DR->value, 'entries' => [], 'closing_balance' => '0.00', 'closing_dr_cr' => \App\Enums\DrCr::DR->value];

        $mobile = preg_replace('/\D+/', '', (string) ($customer->whatsapp_no ?: $customer->mobile));
        $closingDrCr = is_object($report['closing_dr_cr']) ? $report['closing_dr_cr']->value : ($report['closing_dr_cr'] ?? 'dr');
        $closingStr = money($report['closing_balance']) . ' ' . $closingDrCr;
        $whatsappUrl = 'https://wa.me/' . $mobile . '?text=' . rawurlencode("Namaste {$customer->name}, your Statement ({$fromDate} to {$toDate}) closing balance is Rs. {$closingStr}.");

        return [
            'customer' => $customer,
            'company' => $customer->company,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'report' => $report,
            'crate_balance' => app(CrateService::class)->getPartyCrateBalance($customerId, $customer->company_id),
            'whatsapp_url' => $whatsappUrl,
        ];
    }
}
