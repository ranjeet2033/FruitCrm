<?php

declare(strict_types=1);

use App\Livewire\Admin\BranchesPage;
use App\Livewire\Admin\FinancialYearsPage;
use App\Livewire\Admin\NumberSeriesPage;
use App\Livewire\Pages\CompanyProfilePage;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Company;
use App\Models\FinancialYear;
use App\Models\NumberSeries;
use App\Models\User;
use App\Services\ContextService;
use App\Services\SetupWizardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('first run setup initializes company, branch, fy, accounts, series, owner and blocks duplicate setup', function (): void {
    $this->get('/setup')->assertOk();

    $res = $this->post('/setup', [
        'company_name' => 'Bharat Fruit Co',
        'company_code' => 'BFC',
        'owner_name' => 'Vijay Owner',
        'gstin' => '23AABCU9603R1ZM',
        'pan' => 'AABCU9603R',
        'mandi_licence_no' => 'ML-2026-99',
        'currency' => 'INR',
        'branch_name' => 'Main Yard',
        'branch_code' => 'MAIN',
        'fy_name' => '2026-27',
        'fy_start_date' => '01-04-2026',
        'fy_end_date' => '31-03-2027',
        'owner_email' => 'vijay@bharatfruit.local',
        'owner_language' => 'en',
        'owner_password' => 'secret123',
        'owner_password_confirmation' => 'secret123',
    ]);

    $res->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();

    $company = Company::query()->firstOrFail();
    expect($company->gstin)->toBe('23AABCU9603R1ZM')
        ->and($company->pan)->toBe('AABCU9603R')
        ->and($company->mandi_licence_no)->toBe('ML-2026-99')
        ->and(Branch::withoutGlobalScope('company')->where('company_id', $company->id)->count())->toBe(1)
        ->and(FinancialYear::withoutGlobalScope('company')->where('company_id', $company->id)->count())->toBe(1)
        ->and(NumberSeries::withoutGlobalScope('company')->where('company_id', $company->id)->count())->toBeGreaterThan(0)
        ->and(Account::withoutGlobalScope('company')->where('company_id', $company->id)->count())->toBeGreaterThan(0);

    // Duplicate setup blocked
    $this->get('/setup')->assertRedirect(route('dashboard'));
    $this->post('/setup', [
        'company_name' => 'Hack Co',
        'owner_name' => 'Hack Owner',
        'currency' => 'INR',
        'branch_name' => 'Hack Branch',
        'branch_code' => 'HACK',
        'fy_name' => '2026-27',
        'fy_start_date' => '01-04-2026',
        'fy_end_date' => '31-03-2027',
        'owner_email' => 'hack@mandi.local',
        'owner_language' => 'en',
        'owner_password' => 'secret123',
        'owner_password_confirmation' => 'secret123',
    ])->assertRedirect(route('login'));

    expect(Company::count())->toBe(1);
});

test('company profile updates gstin, pan, licence, and replaces logo and signature cleanly', function (): void {
    Storage::fake('public');

    $setup = app(SetupWizardService::class)->completeSetup([
        'company_name' => 'Alpha Fruit Co',
        'owner_name' => 'Alpha Owner',
        'currency' => 'INR',
        'branch_name' => 'Main',
        'branch_code' => 'MAIN',
        'fy_name' => '2026-27',
        'fy_start_date' => '01-04-2026',
        'fy_end_date' => '31-03-2027',
        'owner_email' => 'alpha@mandi.local',
        'owner_language' => 'en',
        'owner_password' => 'password',
    ]);

    $this->actingAs($setup['owner']);

    $logo = UploadedFile::fake()->image('logo.png', 100, 100);
    $sig = UploadedFile::fake()->image('sig.png', 120, 60);

    Livewire::test(CompanyProfilePage::class)
        ->set('gstin', '23AAAAA0000A1Z5')
        ->set('pan', 'AAAAA0000A')
        ->set('mandi_licence_no', 'LIC-555')
        ->set('mandi_licence_expiry', '2027-03-31')
        ->set('logoUpload', $logo)
        ->set('signatureUpload', $sig)
        ->call('save')
        ->assertHasNoErrors();

    $fresh = $setup['company']->fresh();
    expect($fresh->gstin)->toBe('23AAAAA0000A1Z5')
        ->and($fresh->pan)->toBe('AAAAA0000A')
        ->and($fresh->mandi_licence_no)->toBe('LIC-555')
        ->and($fresh->logo)->not->toBeNull()
        ->and($fresh->signature)->not->toBeNull();

    Storage::disk('public')->assertExists($fresh->logo);
    Storage::disk('public')->assertExists($fresh->signature);
});

test('branches, financial years, and number series enforce uniqueness, overlap, and tenant isolation', function (): void {
    $setup = app(SetupWizardService::class)->completeSetup([
        'company_name' => 'Gamma Mandi',
        'owner_name' => 'Gamma Owner',
        'currency' => 'INR',
        'branch_name' => 'Main',
        'branch_code' => 'MAIN',
        'fy_name' => '2026-27',
        'fy_start_date' => '01-04-2026',
        'fy_end_date' => '31-03-2027',
        'owner_email' => 'gamma@mandi.local',
        'owner_language' => 'en',
        'owner_password' => 'password',
    ]);

    $this->actingAs($setup['owner']);

    // Branch: duplicate code rejected, new default syncs is_main
    Livewire::test(BranchesPage::class)
        ->call('openCreate')
        ->set('name', 'Dup Branch')
        ->set('code', 'MAIN')
        ->call('save')
        ->assertHasErrors(['code']);

    Livewire::test(BranchesPage::class)
        ->call('openCreate')
        ->set('name', 'Sub Yard')
        ->set('code', 'SUB1')
        ->set('is_default', true)
        ->call('save')
        ->assertHasNoErrors();

    $subBranch = Branch::withoutGlobalScope('company')->where('code', 'SUB1')->firstOrFail();
    expect($subBranch->is_main)->toBeTrue()->and($subBranch->is_default)->toBeTrue();

    // Financial Year: overlapping date rejected
    Livewire::test(FinancialYearsPage::class)
        ->call('openCreate')
        ->set('name', '2026-27-Overlap')
        ->set('start_date', '2026-06-01')
        ->set('end_date', '2027-02-01')
        ->call('save')
        ->assertHasErrors(['start_date']);

    // Number Series: duplicate doc_type rejected
    $existingDocType = NumberSeries::withoutGlobalScope('company')
        ->where('company_id', $setup['company']->id)
        ->value('doc_type');
    $docTypeStr = $existingDocType instanceof \BackedEnum ? $existingDocType->value : (string) $existingDocType;

    Livewire::test(NumberSeriesPage::class)
        ->call('openCreate')
        ->set('doc_type', $docTypeStr)
        ->set('prefix', 'DUP-')
        ->call('save')
        ->assertHasErrors(['doc_type']);

    // Cross-company branch & FY switch blocked
    $otherCompany = Company::query()->create(['name' => 'Other Co', 'code' => 'OTH', 'currency' => 'INR', 'is_active' => true]);
    $otherBranch = Branch::withoutGlobalScope('company')->create(['company_id' => $otherCompany->id, 'name' => 'Other Br', 'code' => 'OB1', 'is_active' => true]);
    $otherFy = FinancialYear::withoutGlobalScope('company')->create(['company_id' => $otherCompany->id, 'name' => '2026-27', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31', 'is_current' => true, 'status' => 'open']);

    expect(fn () => app(ContextService::class)->switchBranch($setup['owner'], $otherBranch->id))
        ->toThrow(ValidationException::class);

    expect(fn () => app(ContextService::class)->switchFinancialYear($setup['owner'], $otherFy->id))
        ->toThrow(ValidationException::class);
});
