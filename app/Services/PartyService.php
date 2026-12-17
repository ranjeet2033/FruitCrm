<?php

namespace App\Services;

use App\Enums\DrCr;
use App\Enums\PartyType;
use App\Models\LedgerPlaceholder;
use App\Models\Party;
use App\Support\Setting;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PartyService extends BaseService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createParty(array $data): Party
    {
        return $this->transaction(function () use ($data): Party {
            $companyId = (int) ($data['company_id'] ?? TenantContext::companyId());
            if ($companyId <= 0) {
                throw ValidationException::withMessages([
                    'company_id' => __('m03.company_required'),
                ]);
            }

            $data['company_id'] = $companyId;
            $data['is_active'] ??= true;
            $data['code'] = ! empty($data['code'])
                ? strtoupper(trim((string) $data['code']))
                : $this->generateNextPartyCode($companyId);

            $party = Party::withoutGlobalScope('company')->create($data);

            $this->ensureLedgerPlaceholder($party);
            app(AccountService::class)->createLedgersForParty($party);

            return $party->fresh(['area', 'defaultSalesman', 'ledgerPlaceholder']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateParty(Party $party, array $data): Party
    {
        return $this->transaction(function () use ($party, $data): Party {
            $oldPhoto = $party->photo;

            if (array_key_exists('code', $data) && ! empty($data['code'])) {
                $data['code'] = strtoupper(trim((string) $data['code']));
            }

            $party->fill($data);
            $party->save();

            if ($oldPhoto && $party->photo !== $oldPhoto && Storage::disk('public')->exists($oldPhoto)) {
                Storage::disk('public')->delete($oldPhoto);
            }

            $this->ensureLedgerPlaceholder($party);
            app(AccountService::class)->createLedgersForParty($party);

            return $party->fresh(['area', 'defaultSalesman', 'ledgerPlaceholder']);
        });
    }

    public function setActive(Party $party, bool $active): Party
    {
        return $this->transaction(function () use ($party, $active): Party {
            $party->update(['is_active' => $active]);

            return $party;
        });
    }

    /**
     * Find active/existing parties with matching mobile, alt_mobile, or whatsapp_no within the company.
     */
    public function findDuplicateMobileParties(
        ?string $mobile,
        ?int $ignorePartyId = null,
        ?int $companyId = null
    ): Collection {
        $digits = preg_replace('/\D/', '', (string) $mobile);
        if ($digits === '' || strlen($digits) < 7) {
            return new Collection();
        }

        $resolvedCompanyId = $companyId ?? TenantContext::companyId();
        $lastTen = strlen($digits) > 10 ? substr($digits, -10) : $digits;

        return Party::withoutGlobalScope('company')
            ->when($resolvedCompanyId !== null, fn ($q) => $q->where('company_id', $resolvedCompanyId))
            ->when($ignorePartyId !== null, fn ($q) => $q->where('id', '!=', $ignorePartyId))
            ->where(function ($query) use ($digits, $lastTen): void {
                $query->where('mobile', 'like', '%' . $lastTen)
                    ->orWhere('alt_mobile', 'like', '%' . $lastTen)
                    ->orWhere('whatsapp_no', 'like', '%' . $lastTen)
                    ->orWhere('mobile', $digits);
            })
            ->limit(5)
            ->get();
    }

    public function search(string $term, ?PartyType $type = null, int $limit = 20, ?int $companyId = null): Collection
    {
        $trimmed = trim($term);
        $resolvedCompanyId = $companyId ?? TenantContext::companyId();

        return Party::withoutGlobalScope('company')
            ->with(['area', 'defaultSalesman'])
            ->when($resolvedCompanyId !== null, fn ($q) => $q->where('company_id', $resolvedCompanyId))
            ->when($type !== null, function ($q) use ($type): void {
                $q->whereIn('type', [$type->value, PartyType::BOTH->value]);
            })
            ->when($trimmed !== '', fn ($q) => $q->quickSearch($trimmed))
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    /**
     * Stub for merging duplicate parties (moves future transactions when modules are active).
     *
     * @return array{source_code: string, target_code: string, message: string}
     */
    public function mergeParties(Party $sourceParty, Party $targetParty): array
    {
        if ($sourceParty->id === $targetParty->id) {
            throw ValidationException::withMessages([
                'target_party_id' => __('m03.merge_same_party_error'),
            ]);
        }

        if ((int) $sourceParty->company_id !== (int) $targetParty->company_id) {
            throw ValidationException::withMessages([
                'target_party_id' => __('m03.merge_diff_company_error'),
            ]);
        }

        return $this->transaction(function () use ($sourceParty, $targetParty): array {
            $sourceParty->update([
                'merged_into_party_id' => $targetParty->id,
                'is_active' => false,
                'is_blocked' => true,
                'blocked_reason' => 'Merged into ' . $targetParty->code,
            ]);

            if ($sourceParty->ledgerPlaceholder) {
                $sourceParty->ledgerPlaceholder->update([
                    'status' => 'merged_into_' . $targetParty->code,
                ]);
            }

            $this->logActivity($targetParty, 'Merged duplicate party ' . $sourceParty->code . ' into ' . $targetParty->code, [
                'source_party_id' => $sourceParty->id,
                'source_code' => $sourceParty->code,
                'target_party_id' => $targetParty->id,
                'target_code' => $targetParty->code,
            ], 'merged');

            return [
                'source_code' => $sourceParty->code,
                'target_code' => $targetParty->code,
                'message' => __('m03.merge_success', [
                    'source' => $sourceParty->code,
                    'target' => $targetParty->code,
                ]),
            ];
        });
    }

    public function generateNextPartyCode(int $companyId): string
    {
        $prefix = (string) Setting::get('general.party_code_prefix', 'PTY', $companyId);
        $cleanPrefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $prefix) ?: 'PTY');

        $existingCodes = Party::withoutGlobalScope('company')
            ->withTrashed()
            ->where('company_id', $companyId)
            ->where('code', 'like', $cleanPrefix . '-%')
            ->lockForUpdate()
            ->pluck('code');

        $maxNumber = 0;
        foreach ($existingCodes as $code) {
            if (preg_match('/-(\d+)$/', (string) $code, $matches) === 1) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }

        $candidate = partyCode($cleanPrefix, $maxNumber + 1);
        while (
            Party::withoutGlobalScope('company')
                ->withTrashed()
                ->where('company_id', $companyId)
                ->where('code', $candidate)
                ->exists()
        ) {
            $maxNumber++;
            $candidate = partyCode($cleanPrefix, $maxNumber + 1);
        }

        return $candidate;
    }

    private function ensureLedgerPlaceholder(Party $party): LedgerPlaceholder
    {
        $typeVal = $party->type instanceof PartyType ? $party->type->value : (string) $party->type;
        $groupType = match ($typeVal) {
            PartyType::SUPPLIER->value => 'sundry_creditor',
            PartyType::CUSTOMER->value => 'sundry_debtor',
            default => 'sundry_party',
        };

        return LedgerPlaceholder::withoutGlobalScope('company')->updateOrCreate(
            [
                'company_id' => $party->company_id,
                'party_id' => $party->id,
            ],
            [
                'branch_id' => $party->branch_id,
                'account_name' => $party->name . ' (' . $party->code . ')',
                'group_type' => $groupType,
                'opening_balance' => $party->opening_balance ?? '0.00',
                'dr_cr' => $party->dr_cr ?? DrCr::DR,
                'status' => $party->ledger_id ? 'linked' : 'pending_accounts',
                'synced_ledger_id' => $party->ledger_id,
            ]
        );
    }
}
