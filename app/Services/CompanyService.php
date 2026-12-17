<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Company;
use Illuminate\Support\Facades\Storage;

class CompanyService extends BaseService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(Company $company, array $data): Company
    {
        return $this->transaction(function () use ($company, $data): Company {
            $oldLogo = $company->logo;
            $oldSignature = $company->signature;

            $company->fill($data);
            $company->save();

            if ($oldLogo && $company->logo !== $oldLogo && Storage::disk('public')->exists($oldLogo)) {
                Storage::disk('public')->delete($oldLogo);
            }

            if ($oldSignature && $company->signature !== $oldSignature && Storage::disk('public')->exists($oldSignature)) {
                Storage::disk('public')->delete($oldSignature);
            }

            return $company;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveBranch(Company $company, array $data, ?Branch $branch = null): Branch
    {
        return $this->transaction(function () use ($company, $data, $branch): Branch {
            $isDefault = (bool) ($data['is_default'] ?? $data['is_main'] ?? false);

            if ($isDefault) {
                Branch::withoutGlobalScope('company')
                    ->where('company_id', $company->id)
                    ->when($branch?->id, fn ($q, $id) => $q->where('id', '!=', $id))
                    ->update(['is_default' => false, 'is_main' => false]);
            }

            $record = $branch ?? new Branch();
            $record->company_id = $company->id;
            $record->fill($data);
            $record->is_default = $isDefault;
            $record->is_main = $isDefault;
            $record->save();

            return $record;
        });
    }
}
