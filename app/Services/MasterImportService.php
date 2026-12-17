<?php

namespace App\Services;

use App\Enums\DrCr;
use App\Enums\PartyType;
use App\Enums\RiskRating;
use App\Enums\UnitType;
use App\Exports\ArrayExport;
use App\Imports\RawHeadingRowsImport;
use App\Models\Area;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Party;
use App\Models\Salesman;
use App\Models\Unit;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MasterImportService extends BaseService
{
    public function __construct(
        private readonly PartyService $partyService,
        private readonly MasterDataService $masterDataService,
    ) {}

    /**
     * @return list<string>
     */
    public function partyTemplateHeaders(): array
    {
        return [
            'name',
            'type',
            'code',
            'name_hindi',
            'shop_name',
            'mobile',
            'alt_mobile',
            'whatsapp_no',
            'area_name',
            'village_city',
            'address',
            'gstin',
            'pan',
            'opening_balance',
            'dr_cr',
            'credit_limit',
            'credit_days',
            'collection_cycle_days',
            'default_commission_percent',
            'risk_rating',
            'salesman_name',
            'notes',
        ];
    }

    /**
     * @return list<string>
     */
    public function itemTemplateHeaders(): array
    {
        return [
            'name',
            'name_hindi',
            'code',
            'group_name',
            'unit_short_name',
            'hsn_code',
            'gst_percent',
            'default_commission_percent',
            'default_commission_per_crate',
            'default_pack_kg',
            'default_tare_kg',
            'mandi_fee_applicable',
            'is_fruit',
        ];
    }

    public function downloadPartyTemplate(): BinaryFileResponse
    {
        return Excel::download(
            new ArrayExport($this->partyTemplateHeaders(), [[
                'Ram Lal Traders',
                'customer',
                '',
                'राम लाल ट्रेडर्स',
                'Shop 14',
                '9826012345',
                '',
                '9826012345',
                'Vijay Nagar',
                'Indore',
                'Main Market Road',
                '',
                '',
                '5000.00',
                'dr',
                '100000.00',
                '15',
                '7',
                '',
                'A',
                '',
                'Regular buyer',
            ]]),
            'mandi_parties_template.xlsx'
        );
    }

    public function downloadItemTemplate(): BinaryFileResponse
    {
        return Excel::download(
            new ArrayExport($this->itemTemplateHeaders(), [[
                'Aloo (Potato)',
                'आलू',
                'ALOO-01',
                'Sabzi',
                'kg',
                '0701',
                '0.00',
                '6.00',
                '0.00',
                '50.000',
                '1.000',
                '1',
                '0',
            ]]),
            'mandi_items_template.xlsx'
        );
    }

    /**
     * @return array{total_rows: int, valid_count: int, error_count: int, preview_rows: list<array<string, mixed>>, errors: list<array{row: int, values: array<string, mixed>, messages: list<string>}>}
     */
    public function previewPartyImport(string $filePath, ?int $companyId = null): array
    {
        return $this->analyzeRows($filePath, 'party', $companyId);
    }

    /**
     * @return array{total_rows: int, valid_count: int, error_count: int, preview_rows: list<array<string, mixed>>, errors: list<array{row: int, values: array<string, mixed>, messages: list<string>}>}
     */
    public function previewItemImport(string $filePath, ?int $companyId = null): array
    {
        return $this->analyzeRows($filePath, 'item', $companyId);
    }

    /**
     * @return array{imported_count: int, error_count: int, errors: list<array{row: int, values: array<string, mixed>, messages: list<string>}>, error_report_path: ?string}
     */
    public function commitPartyImport(string $filePath, ?int $companyId = null): array
    {
        $resolvedCompanyId = $companyId ?? (int) TenantContext::companyId();
        $analysis = $this->analyzeRows($filePath, 'party', $resolvedCompanyId);

        $importedCount = 0;
        $errors = $analysis['errors'];

        foreach ($analysis['valid_entries'] as $entry) {
            try {
                $row = $entry['normalized'];
                $areaId = null;
                if (! empty($row['area_name'])) {
                    $area = Area::withoutGlobalScope('company')->firstOrCreate(
                        ['company_id' => $resolvedCompanyId, 'name' => trim((string) $row['area_name'])],
                        ['is_active' => true]
                    );
                    $areaId = $area->id;
                }

                $salesmanId = null;
                if (! empty($row['salesman_name'])) {
                    $salesman = Salesman::withoutGlobalScope('company')
                        ->where('company_id', $resolvedCompanyId)
                        ->where('name', trim((string) $row['salesman_name']))
                        ->first();
                    $salesmanId = $salesman?->id;
                }

                $this->partyService->createParty([
                    'company_id' => $resolvedCompanyId,
                    'type' => $row['type'],
                    'code' => $row['code'] !== '' ? $row['code'] : null,
                    'name' => $row['name'],
                    'name_hindi' => $row['name_hindi'] ?: null,
                    'shop_name' => $row['shop_name'] ?: null,
                    'mobile' => $row['mobile'] ?: null,
                    'alt_mobile' => $row['alt_mobile'] ?: null,
                    'whatsapp_no' => $row['whatsapp_no'] ?: null,
                    'area_id' => $areaId,
                    'village_city' => $row['village_city'] ?: null,
                    'address' => $row['address'] ?: null,
                    'gstin' => $row['gstin'] ?: null,
                    'pan' => $row['pan'] ?: null,
                    'opening_balance' => $row['opening_balance'] !== '' ? $row['opening_balance'] : '0.00',
                    'dr_cr' => $row['dr_cr'] !== '' ? $row['dr_cr'] : DrCr::DR->value,
                    'credit_limit' => $row['credit_limit'] !== '' ? $row['credit_limit'] : '0.00',
                    'credit_days' => $row['credit_days'] !== '' ? (int) $row['credit_days'] : 0,
                    'collection_cycle_days' => $row['collection_cycle_days'] !== '' ? (int) $row['collection_cycle_days'] : null,
                    'default_salesman_id' => $salesmanId,
                    'default_commission_percent' => $row['default_commission_percent'] !== '' ? $row['default_commission_percent'] : null,
                    'risk_rating' => $row['risk_rating'] !== '' ? strtoupper((string) $row['risk_rating']) : RiskRating::A->value,
                    'notes' => $row['notes'] ?: null,
                    'is_active' => true,
                ]);

                $importedCount++;
            } catch (\Throwable $e) {
                $errors[] = [
                    'row' => $entry['row'],
                    'values' => $entry['raw'],
                    'messages' => [$e->getMessage()],
                ];
            }
        }

        $errorReportPath = $this->storeErrorReport('parties', $this->partyTemplateHeaders(), $errors);

        return [
            'imported_count' => $importedCount,
            'error_count' => count($errors),
            'errors' => $errors,
            'error_report_path' => $errorReportPath,
        ];
    }

    /**
     * @return array{imported_count: int, error_count: int, errors: list<array{row: int, values: array<string, mixed>, messages: list<string>}>, error_report_path: ?string}
     */
    public function commitItemImport(string $filePath, ?int $companyId = null): array
    {
        $resolvedCompanyId = $companyId ?? (int) TenantContext::companyId();
        $analysis = $this->analyzeRows($filePath, 'item', $resolvedCompanyId);

        $importedCount = 0;
        $errors = $analysis['errors'];

        foreach ($analysis['valid_entries'] as $entry) {
            try {
                $row = $entry['normalized'];

                $groupId = null;
                if (! empty($row['group_name'])) {
                    $group = ItemGroup::withoutGlobalScope('company')->firstOrCreate(
                        ['company_id' => $resolvedCompanyId, 'name' => trim((string) $row['group_name'])],
                        ['is_active' => true]
                    );
                    $groupId = $group->id;
                }

                $unitId = null;
                if (! empty($row['unit_short_name'])) {
                    $unit = Unit::withoutGlobalScope('company')->firstOrCreate(
                        ['company_id' => $resolvedCompanyId, 'short_name' => strtolower(trim((string) $row['unit_short_name']))],
                        ['name' => strtoupper(trim((string) $row['unit_short_name'])), 'type' => UnitType::WEIGHT, 'is_active' => true]
                    );
                    $unitId = $unit->id;
                }

                $this->transaction(function () use ($resolvedCompanyId, $row, $groupId, $unitId): void {
                    Item::withoutGlobalScope('company')->create([
                        'company_id' => $resolvedCompanyId,
                        'group_id' => $groupId,
                        'base_unit_id' => $unitId,
                        'name' => $row['name'],
                        'name_hindi' => $row['name_hindi'] ?: null,
                        'code' => $row['code'] !== '' ? strtoupper((string) $row['code']) : $this->masterDataService->generateNextItemCode($resolvedCompanyId),
                        'hsn_code' => $row['hsn_code'] ?: null,
                        'gst_percent' => $row['gst_percent'] !== '' ? $row['gst_percent'] : '0.00',
                        'default_commission_percent' => $row['default_commission_percent'] !== '' ? $row['default_commission_percent'] : '0.00',
                        'default_commission_per_crate' => $row['default_commission_per_crate'] !== '' ? $row['default_commission_per_crate'] : '0.00',
                        'default_pack_kg' => $row['default_pack_kg'] !== '' ? $row['default_pack_kg'] : '0.000',
                        'default_tare_kg' => $row['default_tare_kg'] !== '' ? $row['default_tare_kg'] : '0.000',
                        'mandi_fee_applicable' => $this->toBool($row['mandi_fee_applicable'], true),
                        'is_fruit' => $this->toBool($row['is_fruit'], false),
                        'is_active' => true,
                    ]);
                });

                $importedCount++;
            } catch (\Throwable $e) {
                $errors[] = [
                    'row' => $entry['row'],
                    'values' => $entry['raw'],
                    'messages' => [$e->getMessage()],
                ];
            }
        }

        $errorReportPath = $this->storeErrorReport('items', $this->itemTemplateHeaders(), $errors);

        return [
            'imported_count' => $importedCount,
            'error_count' => count($errors),
            'errors' => $errors,
            'error_report_path' => $errorReportPath,
        ];
    }

    /**
     * @return array{total_rows: int, valid_count: int, error_count: int, preview_rows: list<array<string, mixed>>, valid_entries: list<array<string, mixed>>, errors: list<array{row: int, values: array<string, mixed>, messages: list<string>}>}
     */
    private function analyzeRows(string $filePath, string $kind, ?int $companyId): array
    {
        $resolvedCompanyId = $companyId ?? (int) TenantContext::companyId();
        $sheets = Excel::toCollection(new RawHeadingRowsImport(), $filePath);
        $sheet = $sheets->first() ?? collect();

        $validEntries = [];
        $errors = [];
        $previewRows = [];
        $seenCodes = [];

        $existingCodes = $kind === 'party'
            ? Party::withoutGlobalScope('company')->withTrashed()->where('company_id', $resolvedCompanyId)->pluck('code')->map(fn ($c) => strtoupper((string) $c))->all()
            : Item::withoutGlobalScope('company')->withTrashed()->where('company_id', $resolvedCompanyId)->pluck('code')->map(fn ($c) => strtoupper((string) $c))->all();

        $existingCodeSet = array_flip($existingCodes);

        foreach ($sheet as $index => $rawRow) {
            $rowNumber = $index + 2; // Row 1 = header
            $rowArray = collect($rawRow)->map(fn ($v) => is_string($v) ? trim($v) : ($v === null ? '' : (string) $v))->all();

            // Skip completely blank lines
            if (count(array_filter($rowArray, fn ($v) => $v !== '')) === 0) {
                continue;
            }

            $messages = $kind === 'party'
                ? $this->validatePartyRow($rowArray, $existingCodeSet, $seenCodes)
                : $this->validateItemRow($rowArray, $existingCodeSet, $seenCodes);

            if (! empty($rowArray['code'])) {
                $seenCodes[strtoupper((string) $rowArray['code'])] = true;
            }

            if ($messages === []) {
                $validEntries[] = [
                    'row' => $rowNumber,
                    'raw' => $rowArray,
                    'normalized' => $rowArray,
                ];
            } else {
                $errors[] = [
                    'row' => $rowNumber,
                    'values' => $rowArray,
                    'messages' => $messages,
                ];
            }

            if (count($previewRows) < 25) {
                $previewRows[] = [
                    'row' => $rowNumber,
                    'name' => $rowArray['name'] ?? '',
                    'code' => $rowArray['code'] ?? '',
                    'secondary' => $kind === 'party' ? ($rowArray['mobile'] ?? '') : ($rowArray['group_name'] ?? ''),
                    'status' => $messages === [] ? 'valid' : 'error',
                    'error' => implode('; ', $messages),
                ];
            }
        }

        return [
            'total_rows' => count($validEntries) + count($errors),
            'valid_count' => count($validEntries),
            'error_count' => count($errors),
            'preview_rows' => $previewRows,
            'valid_entries' => $validEntries,
            'errors' => $errors,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, int>  $existingCodeSet
     * @param  array<string, bool>  $seenCodes
     * @return list<string>
     */
    private function validatePartyRow(array $row, array $existingCodeSet, array $seenCodes): array
    {
        $validator = Validator::make($row, [
            'name' => ['required', 'string', 'max:160'],
            'type' => ['required', 'in:supplier,customer,both'],
            'mobile' => ['nullable', 'regex:/^[0-9]{10,15}$/'],
            'alt_mobile' => ['nullable', 'regex:/^[0-9]{10,15}$/'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'dr_cr' => ['nullable', 'in:dr,cr'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'credit_days' => ['nullable', 'integer', 'min:0'],
            'collection_cycle_days' => ['nullable', 'in:1,4,7,10'],
            'risk_rating' => ['nullable', 'in:A,B,C,a,b,c'],
        ]);

        $messages = $validator->errors()->all();

        $code = strtoupper((string) ($row['code'] ?? ''));
        if ($code !== '' && (isset($existingCodeSet[$code]) || isset($seenCodes[$code]))) {
            $messages[] = "Duplicate party code [{$code}].";
        }

        return $messages;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, int>  $existingCodeSet
     * @param  array<string, bool>  $seenCodes
     * @return list<string>
     */
    private function validateItemRow(array $row, array $existingCodeSet, array $seenCodes): array
    {
        $validator = Validator::make($row, [
            'name' => ['required', 'string', 'max:150'],
            'gst_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'default_commission_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'default_commission_per_crate' => ['nullable', 'numeric', 'min:0'],
            'default_pack_kg' => ['nullable', 'numeric', 'min:0'],
            'default_tare_kg' => ['nullable', 'numeric', 'min:0'],
        ]);

        $messages = $validator->errors()->all();

        $code = strtoupper((string) ($row['code'] ?? ''));
        if ($code !== '' && (isset($existingCodeSet[$code]) || isset($seenCodes[$code]))) {
            $messages[] = "Duplicate item code [{$code}].";
        }

        return $messages;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<array{row: int, values: array<string, mixed>, messages: list<string>}>  $errors
     */
    private function storeErrorReport(string $prefix, array $headers, array $errors): ?string
    {
        if ($errors === []) {
            return null;
        }

        $reportHeaders = array_merge(['row_number', 'error_reason'], $headers);
        $reportRows = [];

        foreach ($errors as $error) {
            $row = [
                $error['row'],
                implode('; ', $error['messages']),
            ];

            foreach ($headers as $header) {
                $row[] = $error['values'][$header] ?? '';
            }

            $reportRows[] = $row;
        }

        $relativePath = 'imports/errors/' . $prefix . '_errors_' . now()->format('Ymd_His') . '_' . substr(md5((string) microtime(true)), 0, 6) . '.xlsx';
        Excel::store(new ArrayExport($reportHeaders, $reportRows), $relativePath, 'local');

        return Storage::disk('local')->path($relativePath);
    }

    private function toBool(mixed $value, bool $default): bool
    {
        if ($value === '' || $value === null) {
            return $default;
        }

        $lower = strtolower(trim((string) $value));

        return in_array($lower, ['1', 'true', 'yes', 'y'], true);
    }
}
