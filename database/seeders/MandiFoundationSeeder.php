<?php

namespace Database\Seeders;

use App\Enums\FinancialYearStatus;
use App\Enums\SettingGroup;
use App\Enums\UserLocale;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\FinancialYear;
use App\Models\User;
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
                'phone' => '9826000001',
                'mandi_license_no' => 'MP-IND-2026-0142',
                'address' => 'Devi Ahilya Bai Holkar Choithram Mandi, Indore',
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
                'closed_at' => '2026-04-01 00:00:00',
            ]
        );

        FinancialYear::withoutGlobalScope('company')->updateOrCreate(
            ['company_id' => $company->id, 'name' => '2026-27'],
            [
                'start_date' => '2026-04-01',
                'end_date' => '2027-03-31',
                'status' => FinancialYearStatus::OPEN,
                'is_current' => true,
                'is_closed' => false,
            ]
        );

        $defaultSettings = [
            ['group' => SettingGroup::COMMISSION, 'key' => 'commission.default_rate', 'value' => '6.00', 'label' => 'Default Commission (%)', 'label_hi' => 'डिफ़ॉल्ट आढ़त (%)'],
            ['group' => SettingGroup::MANDI_FEE, 'key' => 'mandi_fee.default_rate', 'value' => '1.50', 'label' => 'Default Mandi Fee (%)', 'label_hi' => 'डिफ़ॉल्ट मंडी शुल्क (%)'],
            ['group' => SettingGroup::TAX, 'key' => 'tax.default_gst_rate', 'value' => '0.00', 'label' => 'Default GST (%)', 'label_hi' => 'डिफ़ॉल्ट जीएसटी (%)'],
            ['group' => SettingGroup::GENERAL, 'key' => 'general.party_code_prefix', 'value' => 'PTY', 'label' => 'Party Code Prefix', 'label_hi' => 'पार्टी कोड उपसर्ग'],
        ];

        foreach ($defaultSettings as $setting) {
            CompanySetting::withoutGlobalScope('company')->updateOrCreate(
                ['company_id' => $company->id, 'branch_id' => null, 'key' => $setting['key']],
                $setting
            );
        }

        $owner = User::query()->updateOrCreate(
            ['email' => 'owner@mandierp.local'],
            [
                'company_id' => $company->id,
                'default_branch_id' => $mainBranch->id,
                'name' => 'Ramesh Agrawal (Owner)',
                'locale' => UserLocale::EN,
                'mobile' => '9826000001',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );
        $owner->syncRoles(['Super Admin']);

        $munim = User::query()->updateOrCreate(
            ['email' => 'munim@mandierp.local'],
            [
                'company_id' => $company->id,
                'default_branch_id' => $mainBranch->id,
                'name' => 'Mahesh Munim',
                'locale' => UserLocale::HI,
                'mobile' => '9826000002',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );
        $munim->syncRoles(['Munim']);

        TenantContext::reset();
    }
}
