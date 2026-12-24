<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\FinancialYearStatus;
use App\Enums\SettingGroup;
use App\Enums\UserLocale;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\NumberSeries;
use App\Models\User;
use App\Support\Setting;
use App\Support\TenantContext;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SetupWizardService extends BaseService
{
    public function __construct(
        private readonly RolePermissionService $rolePermissionService,
        private readonly UserSecurityService $userSecurityService,
    ) {}

    public function needsSetup(): bool
    {
        return ! Company::query()->exists() || ! User::query()->exists();
    }

    /**
     * Create initial company, default branch, current financial year, number series, settings, and owner user.
     *
     * @param  array<string, mixed>  $data
     * @return array{company: Company, branch: Branch, financialYear: FinancialYear, owner: User}
     */
    public function completeSetup(array $data): array
    {
        $result = $this->transaction(function () use ($data): array {
            (new RolePermissionSeeder())->run();
            $this->rolePermissionService->syncRegistryPermissions();

            $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($data['company_code'] ?? '')) ?: '');
            if ($code === '') {
                $code = strtoupper(Str::limit(preg_replace('/[^A-Za-z0-9]/', '', (string) $data['company_name']), 6, ''));
                $code = $code !== '' ? $code : 'MANDI1';
            }

            $company = Company::create([
                'name' => $data['company_name'],
                'name_hi' => $data['company_name_hi'] ?? null,
                'owner_name' => $data['owner_name'],
                'code' => $code,
                'gstin' => $data['gstin'] ?? null,
                'pan' => $data['pan'] ?? null,
                'mandi_licence_no' => $data['mandi_licence_no'] ?? null,
                'mandi_licence_expiry' => $data['mandi_licence_expiry'] ?? null,
                'mobile' => $data['company_mobile'] ?? $data['owner_mobile'] ?? null,
                'phone' => $data['company_mobile'] ?? $data['owner_mobile'] ?? null,
                'email' => $data['company_email'] ?? $data['owner_email'],
                'address' => $data['company_address'] ?? null,
                'city' => $data['city'] ?? null,
                'state' => $data['state'] ?? null,
                'pincode' => $data['pincode'] ?? null,
                'bank_name' => $data['bank_name'] ?? null,
                'bank_account_no' => $data['bank_account_no'] ?? null,
                'bank_ifsc' => $data['bank_ifsc'] ?? null,
                'bank_branch' => $data['bank_branch'] ?? null,
                'currency' => $data['currency'] ?? 'INR',
                'default_commission_rate' => $data['default_commission_rate'] ?? '6.00',
                'default_mandi_fee_rate' => $data['default_mandi_fee_rate'] ?? '1.50',
                'is_active' => true,
            ]);

            TenantContext::setCompanyId($company->id);

            $branch = Branch::withoutGlobalScope('company')->create([
                'company_id' => $company->id,
                'name' => $data['branch_name'],
                'name_hi' => $data['branch_name_hi'] ?? null,
                'code' => strtoupper(trim((string) ($data['branch_code'] ?? 'MAIN'))),
                'phone' => $data['company_mobile'] ?? $data['owner_mobile'] ?? null,
                'address' => $data['branch_address'] ?? $data['company_address'] ?? null,
                'is_main' => true,
                'is_default' => true,
                'is_active' => true,
            ]);

            TenantContext::setBranchId($branch->id);

            $financialYear = FinancialYear::withoutGlobalScope('company')->create([
                'company_id' => $company->id,
                'name' => $data['fy_name'],
                'start_date' => $this->parseDate($data['fy_start_date'])->toDateString(),
                'end_date' => $this->parseDate($data['fy_end_date'])->toDateString(),
                'status' => FinancialYearStatus::OPEN,
                'is_current' => true,
                'is_closed' => false,
                'is_locked' => false,
            ]);

            TenantContext::setFinancialYearId($financialYear->id);

            foreach (DocumentType::cases() as $docType) {
                NumberSeries::withoutGlobalScope('company')->create([
                    'company_id' => $company->id,
                    'branch_id' => $branch->id,
                    'doc_type' => $docType,
                    'prefix' => $docType->defaultPrefix(),
                    'next_no' => 1,
                    'padding' => 4,
                    'reset_yearly' => true,
                    'last_reset_fy_id' => $financialYear->id,
                    'is_active' => true,
                ]);
            }

            Setting::set('commission.default_rate', (string) ($data['default_commission_rate'] ?? '6.00'), SettingGroup::COMMISSION, $company->id, null, 'Default Commission (%)', 'डिफ़ॉल्ट आढ़त (%)');
            Setting::set('mandi_fee.default_rate', (string) ($data['default_mandi_fee_rate'] ?? '1.50'), SettingGroup::MANDI_FEE, $company->id, null, 'Default Mandi Fee (%)', 'डिफ़ॉल्ट मंडी शुल्क (%)');
            Setting::set('tax.default_gst_rate', '0.00', SettingGroup::TAX, $company->id, null, 'Default GST (%)', 'डिफ़ॉल्ट जीएसटी (%)');
            Setting::set('general.party_code_prefix', 'PTY', SettingGroup::GENERAL, $company->id, null, 'Party Code Prefix', 'पार्टी कोड उपसर्ग');
            Setting::set('security.session_timeout_minutes', 60, SettingGroup::SECURITY, $company->id, null, 'Session Timeout (Minutes)', 'सेशन टाइमआउट (मिनट)');

            app(AccountService::class)->seedDefaultChartOfAccounts($company->id);

            $locale = in_array($data['owner_language'] ?? 'en', ['en', 'hi', 'ur'], true)
                ? (string) $data['owner_language']
                : UserLocale::EN->value;

            $owner = User::create([
                'company_id' => $company->id,
                'default_branch_id' => $branch->id,
                'branch_id' => $branch->id,
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'mobile' => $data['owner_mobile'] ?? null,
                'locale' => $locale,
                'language' => $locale,
                'is_active' => true,
                'must_change_password' => false,
                'password_changed_at' => now(),
                'email_verified_at' => now(),
                'password' => Hash::make((string) $data['owner_password']),
            ]);

            $owner->syncRoles(['Owner', 'Super Admin']);

            return [
                'company' => $company,
                'branch' => $branch,
                'financialYear' => $financialYear,
                'owner' => $owner,
            ];
        });

        Auth::login($result['owner']);
        TenantContext::setCompanyId($result['company']->id);
        TenantContext::setBranchId($result['branch']->id);
        TenantContext::setFinancialYearId($result['financialYear']->id);

        if (app()->bound('session') && session()->isStarted()) {
            session(['locale' => $result['owner']->preferredLocale()]);
        }

        $this->userSecurityService->recordLoginSuccess(
            $result['owner'],
            request()?->ip(),
            request()?->userAgent()
        );

        return $result;
    }
}
