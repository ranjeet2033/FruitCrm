<?php

namespace App\Exports;

use App\Enums\DrCr;
use App\Enums\PartyType;
use App\Enums\RiskRating;
use App\Models\Party;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PartiesExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        private readonly ?int $companyId = null,
    ) {}

    public function query(): Builder
    {
        $resolvedCompanyId = $this->companyId ?? TenantContext::companyId();

        return Party::withoutGlobalScope('company')
            ->with(['area', 'defaultSalesman'])
            ->when($resolvedCompanyId !== null, fn (Builder $q) => $q->where('company_id', $resolvedCompanyId))
            ->orderBy('code');
    }

    public function headings(): array
    {
        return [
            'Code',
            'Type',
            'Name',
            'Hindi Name',
            'Shop Name',
            'Mobile',
            'Alt Mobile',
            'WhatsApp',
            'Area',
            'Village / City',
            'Opening Balance',
            'Dr/Cr',
            'Credit Limit',
            'Credit Days',
            'Risk Rating',
            'Active',
        ];
    }

    /**
     * @param  Party  $row
     */
    public function map($row): array
    {
        return [
            $row->code,
            $row->type instanceof PartyType ? $row->type->value : (string) $row->type,
            $row->name,
            $row->name_hindi,
            $row->shop_name,
            $row->mobile,
            $row->alt_mobile,
            $row->whatsapp_no,
            $row->area?->name,
            $row->village_city,
            $row->opening_balance,
            $row->dr_cr instanceof DrCr ? $row->dr_cr->value : (string) $row->dr_cr,
            $row->credit_limit,
            $row->credit_days,
            $row->risk_rating instanceof RiskRating ? $row->risk_rating->value : (string) $row->risk_rating,
            $row->is_active ? 'Yes' : 'No',
        ];
    }
}
