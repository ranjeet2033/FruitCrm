<?php

namespace App\Exports;

use App\Models\Item;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ItemsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        private readonly ?int $companyId = null,
    ) {}

    public function query(): Builder
    {
        $resolvedCompanyId = $this->companyId ?? TenantContext::companyId();

        return Item::withoutGlobalScope('company')
            ->with(['group', 'baseUnit'])
            ->when($resolvedCompanyId !== null, fn (Builder $q) => $q->where('company_id', $resolvedCompanyId))
            ->orderBy('code');
    }

    public function headings(): array
    {
        return [
            'Code',
            'Name',
            'Hindi Name',
            'Group',
            'Base Unit',
            'HSN Code',
            'GST %',
            'Commission %',
            'Comm / Crate',
            'Pack Kg',
            'Tare Kg',
            'Mandi Fee',
            'Is Fruit',
            'Active',
        ];
    }

    /**
     * @param  Item  $row
     */
    public function map($row): array
    {
        return [
            $row->code,
            $row->name,
            $row->name_hindi,
            $row->group?->name,
            $row->baseUnit?->short_name,
            $row->hsn_code,
            $row->gst_percent,
            $row->default_commission_percent,
            $row->default_commission_per_crate,
            $row->default_pack_kg,
            $row->default_tare_kg,
            $row->mandi_fee_applicable ? 'Yes' : 'No',
            $row->is_fruit ? 'Yes' : 'No',
            $row->is_active ? 'Yes' : 'No',
        ];
    }
}
