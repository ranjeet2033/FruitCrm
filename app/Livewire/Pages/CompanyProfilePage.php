<?php

declare(strict_types=1);

namespace App\Livewire\Pages;

use App\Models\Company;
use App\Services\CompanyService;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class CompanyProfilePage extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $name_hi = '';

    public string $owner_name = '';

    public string $mobile = '';

    public string $email = '';

    public string $gstin = '';

    public string $pan = '';

    public string $mandi_licence_no = '';

    public ?string $mandi_licence_expiry = null;

    public string $currency = 'INR';

    public string $address = '';

    public string $city = '';

    public string $state = '';

    public string $pincode = '';

    public string $bank_name = '';

    public string $bank_account_no = '';

    public string $bank_ifsc = '';

    public string $bank_branch = '';

    public mixed $logoUpload = null;

    public mixed $signatureUpload = null;

    public ?string $existingLogo = null;

    public ?string $existingSignature = null;

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('companies.view') || $user->can('settings.view'));
    }

    public function mount(): void
    {
        $company = $this->resolveCompany();
        if (! $company) {
            return;
        }

        $this->name = (string) ($company->name ?? '');
        $this->name_hi = (string) ($company->name_hi ?? '');
        $this->owner_name = (string) ($company->owner_name ?? '');
        $this->mobile = (string) ($company->mobile ?? '');
        $this->email = (string) ($company->email ?? '');
        $this->gstin = (string) ($company->gstin ?? '');
        $this->pan = (string) ($company->pan ?? '');
        $this->mandi_licence_no = (string) ($company->mandi_licence_no ?? '');
        $this->mandi_licence_expiry = $company->mandi_licence_expiry?->format('Y-m-d');
        $this->currency = (string) ($company->currency ?? 'INR');
        $this->address = (string) ($company->address ?? '');
        $this->city = (string) ($company->city ?? '');
        $this->state = (string) ($company->state ?? '');
        $this->pincode = (string) ($company->pincode ?? '');
        $this->bank_name = (string) ($company->bank_name ?? '');
        $this->bank_account_no = (string) ($company->bank_account_no ?? '');
        $this->bank_ifsc = (string) ($company->bank_ifsc ?? '');
        $this->bank_branch = (string) ($company->bank_branch ?? '');
        $this->existingLogo = $company->logo;
        $this->existingSignature = $company->signature;
    }

    public function save(CompanyService $companyService): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('companies.update') || $user->can('settings.manage')), 403);

        $company = $this->resolveCompany();
        if (! $company) {
            return;
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_hi' => ['nullable', 'string', 'max:255'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'pan' => ['nullable', 'string', 'max:20'],
            'mandi_licence_no' => ['nullable', 'string', 'max:50'],
            'mandi_licence_expiry' => ['nullable', 'date'],
            'currency' => ['required', 'string', 'max:10'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:12'],
            'bank_name' => ['nullable', 'string', 'max:150'],
            'bank_account_no' => ['nullable', 'string', 'max:50'],
            'bank_ifsc' => ['nullable', 'string', 'max:20'],
            'bank_branch' => ['nullable', 'string', 'max:150'],
            'logoUpload' => ['nullable', 'image', 'max:2048'],
            'signatureUpload' => ['nullable', 'image', 'max:2048'],
        ]);

        unset($validated['logoUpload'], $validated['signatureUpload']);
        $validated['mandi_licence_expiry'] = filled($this->mandi_licence_expiry) ? $this->mandi_licence_expiry : null;

        try {
            if ($this->logoUpload) {
                $validated['logo'] = $this->logoUpload->store('company/logos', 'public');
                $this->existingLogo = $validated['logo'];
            }
            if ($this->signatureUpload) {
                $validated['signature'] = $this->signatureUpload->store('company/signatures', 'public');
                $this->existingSignature = $validated['signature'];
            }

            $companyService->updateProfile($company, $validated);
            $this->logoUpload = null;
            $this->signatureUpload = null;
            $this->dispatch('mandi-toast', type: 'success', message: __('m01.company_profile_saved'));
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->addError('save', $e->getMessage());
            $this->dispatch('mandi-toast', type: 'error', message: $e->getMessage());
        }
    }

    public function removeLogo(CompanyService $companyService): void
    {
        $company = $this->resolveCompany();
        if (! $company) {
            return;
        }

        $companyService->updateProfile($company, ['logo' => null]);
        $this->existingLogo = null;
        $this->logoUpload = null;
        $this->dispatch('mandi-toast', type: 'success', message: 'Company logo removed.');
    }

    public function removeSignature(CompanyService $companyService): void
    {
        $company = $this->resolveCompany();
        if (! $company) {
            return;
        }

        $companyService->updateProfile($company, ['signature' => null]);
        $this->existingSignature = null;
        $this->signatureUpload = null;
        $this->dispatch('mandi-toast', type: 'success', message: 'Company signature removed.');
    }

    public function render(): View
    {
        return view('livewire.pages.company-profile');
    }

    private function resolveCompany(): ?Company
    {
        return TenantContext::company() ?? Company::query()->first();
    }
}
