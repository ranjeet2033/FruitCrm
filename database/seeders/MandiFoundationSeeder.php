<?php

namespace Database\Seeders;

use App\Enums\DocumentType;
use App\Enums\FinancialYearStatus;
use App\Enums\SettingGroup;
use App\Enums\UserLocale;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\FinancialYear;
use App\Models\NumberSeries;
use App\Models\User;
use App\Support\Setting;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MandiFoundationSeeder extends Seeder
{
    public function run(): void
    {
        TenantContext::reset();

        $company = Company::query()->updateOrCreate(
            ['code' => 'SGFC'],
            [
                'name' => 'Shree Ganesh Fruit & Sabzi Co.',
                'name_hi' => 'श्री गणेश फ्रूट एवं सब्जी कंपनी',
                'owner_name' => 'Ramesh Agrawal',
                'phone' => '9826000001',
                'mobile' => '9826000001',
                'email' => 'owner@mandierp.local',
                'mandi_license_no' => 'MP-IND-2026-0142',
                'mandi_licence_no' => 'MP-IND-2026-0142',
                'mandi_licence_expiry' => '2028-03-31',
                'address' => 'Shop 12, Devi Ahilya Bai Holkar Choithram Mandi',
                'city' => 'Indore',
                'state' => 'Madhya Pradesh',
                'pincode' => '452014',
                'currency' => 'INR',
                'default_commission_rate' => '6.00',
                'default_mandi_fee_rate' => '1.50',
                'is_active' => true,
            ]
        );

        TenantContext::setCompanyId($company->id);

        $mainBranch = Branch::withoutGlobalScope('company')->updateOrCreate(
            ['company_id' => $company->id, 'code' => 'MAIN'],
            [
                'name' => 'Main Mandi Shop #12',
                'name_hi' => 'मुख्य मंडी दुकान नं. 12',
                'phone' => '9826000012',
                'address' => 'Shop 12, Sabzi Mandi Yard',
                'is_main' => true,
                'is_default' => true,
                'is_active' => true,
            ]
        );

        Branch::withoutGlobalScope('company')->updateOrCreate(
            ['company_id' => $company->id, 'code' => 'COLD'],
            [
                'name' => 'Fruit Cold Store Gate #3',
                'name_hi' => 'फल कोल्ड स्टोर गेट नं. 3',
                'phone' => '9826000013',
                'address' => 'Gate 3, Fruit Platform',
                'is_main' => false,
                'is_default' => false,
                'is_active' => true,
            ]
        );

        FinancialYear::withoutGlobalScope('company')->updateOrCreate(
            ['company_id' => $company->id, 'name' => '2025-26'],
            [
                'start_date' => '2025-04-01',
                'end_date' => '2026-03-31',
                'status' => FinancialYearStatus::CLOSED,
                'is_current' => false,
                'is_closed' => true,
                'is_locked' => true,
                'closed_at' => '2026-04-01 00:00:00',
            ]
        );

        $currentFy = FinancialYear::withoutGlobalScope('company')->updateOrCreate(
            ['company_id' => $company->id, 'name' => '2026-27'],
            [
                'start_date' => '2026-04-01',
                'end_date' => '2027-03-31',
                'status' => FinancialYearStatus::OPEN,
                'is_current' => true,
                'is_closed' => false,
                'is_locked' => false,
            ]
        );

        foreach (DocumentType::cases() as $docType) {
            NumberSeries::withoutGlobalScope('company')->updateOrCreate(
                ['company_id' => $company->id, 'branch_id' => $mainBranch->id, 'doc_type' => $docType->value],
                [
                    'prefix' => $docType->defaultPrefix(),
                    'next_no' => 1,
                    'padding' => 4,
                    'reset_yearly' => true,
                    'last_reset_fy_id' => $currentFy->id,
                    'is_active' => true,
                ]
            );
        }

        $defaultSettings = [
            ['group' => SettingGroup::COMMISSION, 'key' => 'commission.default_rate', 'value' => '6.00', 'label' => 'Default Commission (%)', 'label_hi' => 'डिफ़ॉल्ट आढ़त (%)'],
            ['group' => SettingGroup::MANDI_FEE, 'key' => 'mandi_fee.default_rate', 'value' => '1.50', 'label' => 'Default Mandi Fee (%)', 'label_hi' => 'डिफ़ॉल्ट मंडी शुल्क (%)'],
            ['group' => SettingGroup::TAX, 'key' => 'tax.default_gst_rate', 'value' => '0.00', 'label' => 'Default GST (%)', 'label_hi' => 'डिफ़ॉल्ट जीएसटी (%)'],
            ['group' => SettingGroup::GENERAL, 'key' => 'general.party_code_prefix', 'value' => 'PTY', 'label' => 'Party Code Prefix', 'label_hi' => 'पार्टी कोड उपसर्ग'],
            ['group' => SettingGroup::SECURITY, 'key' => 'security.session_timeout_minutes', 'value' => 60, 'label' => 'Session Timeout (Minutes)', 'label_hi' => 'सेशन टाइमआउट (मिनट)'],
        ];

        foreach ($defaultSettings as $setting) {
            CompanySetting::withoutGlobalScope('company')->updateOrCreate(
                ['company_id' => $company->id, 'branch_id' => null, 'key' => $setting['key']],
                [
                    'group' => $setting['group'],
                    'value' => (string) $setting['value'],
                    'label' => $setting['label'],
                    'label_hi' => $setting['label_hi'],
                ]
            );

            Setting::set(
                $setting['key'],
                $setting['value'],
                $setting['group'],
                $company->id,
                null,
                $setting['label'],
                $setting['label_hi']
            );
        }

        $owner = User::query()->updateOrCreate(
            ['email' => 'owner@mandierp.local'],
            [
                'company_id' => $company->id,
                'default_branch_id' => $mainBranch->id,
                'branch_id' => $mainBranch->id,
                'name' => 'Ramesh Agrawal (Owner)',
                'locale' => UserLocale::EN,
                'language' => 'en',
                'mobile' => '9826000001',
                'is_active' => true,
                'must_change_password' => false,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );
        $owner->syncRoles(['Owner', 'Super Admin']);

        $munim = User::query()->updateOrCreate(
            ['email' => 'munim@mandierp.local'],
            [
                'company_id' => $company->id,
                'default_branch_id' => $mainBranch->id,
                'branch_id' => $mainBranch->id,
                'name' => 'Mahesh Munim',
                'locale' => UserLocale::HI,
                'language' => 'hi',
                'mobile' => '9826000002',
                'is_active' => true,
                'must_change_password' => false,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );
        $munim->syncRoles(['Munim']);

        $gateOperator = User::query()->updateOrCreate(
            ['email' => 'gate@mandierp.local'],
            [
                'company_id' => $company->id,
                'default_branch_id' => $mainBranch->id,
                'branch_id' => $mainBranch->id,
                'name' => 'Suresh Gate Operator',
                'locale' => UserLocale::EN,
                'language' => 'en',
                'mobile' => '9826000003',
                'is_active' => true,
                'must_change_password' => false,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );
        $gateOperator->syncRoles(['Gate Operator']);

        TenantContext::reset();
    }
}
