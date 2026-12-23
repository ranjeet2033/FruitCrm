<?php

use App\Enums\DrCr;
use App\Enums\PartyType;
use App\Exports\ArrayExport;
use App\Imports\RawHeadingRowsImport;
use App\Models\Area;
use App\Models\ChargeMaster;
use App\Models\Company;
use App\Models\CrateType;
use App\Models\Item;
use App\Models\LedgerPlaceholder;
use App\Models\Party;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\ContextService;
use App\Services\MasterImportService;
use App\Services\PartyService;
use App\Support\TenantContext;
use Database\Seeders\M03MasterDataSeeder;
use Database\Seeders\MandiFoundationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    TenantContext::reset();
    $this->seed([
        RolePermissionSeeder::class,
        MandiFoundationSeeder::class,
    ]);
});

afterEach(function () {
    TenantContext::reset();
});

test('party service creates supplier and customer with auto code, ledger placeholder, and masked aadhaar', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();
    $this->actingAs($owner);
    TenantContext::setCompanyId($company->id);

    $partyService = app(PartyService::class);

    $supplier = $partyService->createParty([
        'type' => PartyType::SUPPLIER,
        'name' => 'Kisan Arjun Patel',
        'mobile' => '9826011111',
        'aadhaar' => '123456789012',
        'opening_balance' => '25000.00',
        'dr_cr' => DrCr::CR,
        'default_commission_percent' => '6.00',
    ]);

    $customer = $partyService->createParty([
        'type' => PartyType::CUSTOMER,
        'name' => 'Shree Sai Mart',
        'mobile' => '9826022222',
        'opening_balance' => '12000.00',
        'dr_cr' => DrCr::DR,
        'credit_limit' => '100000.00',
        'collection_cycle_days' => 7,
    ]);

    expect($supplier->code)->toBe('PTY-0001')
        ->and($customer->code)->toBe('PTY-0002')
        ->and($supplier->ledger_id)->not->toBeNull()
        ->and($supplier->masked_aadhaar)->toBe('XXXX-XXXX-9012')
        ->and($supplier->ledgerPlaceholder)->not->toBeNull()
        ->and($supplier->ledgerPlaceholder->group_type)->toBe('sundry_creditor')
        ->and($customer->ledgerPlaceholder->group_type)->toBe('sundry_debtor')
        ->and(LedgerPlaceholder::count())->toBe(2);

    // Ensure raw aadhaar is excluded from activity log
    $activity = Activity::where('subject_type', Party::class)->where('subject_id', $supplier->id)->first();
    expect($activity)->not->toBeNull()
        ->and(json_encode($activity->properties))->not->toContain('123456789012');
});

test('duplicate mobile detection warns on matching mobile, alt mobile, or whatsapp', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    TenantContext::setCompanyId($company->id);
    $partyService = app(PartyService::class);

    $existing = $partyService->createParty([
        'type' => PartyType::CUSTOMER,
        'name' => 'Mohan Fruit Shop',
        'mobile' => '9826055555',
        'whatsapp_no' => '9826066666',
    ]);

    $dupesOnPrimary = $partyService->findDuplicateMobileParties('9826055555');
    $dupesOnWhatsapp = $partyService->findDuplicateMobileParties('9826066666');
    $ignoredSelf = $partyService->findDuplicateMobileParties('9826055555', $existing->id);

    expect($dupesOnPrimary)->toHaveCount(1)
        ->and($dupesOnPrimary->first()->id)->toBe($existing->id)
        ->and($dupesOnWhatsapp)->toHaveCount(1)
        ->and($ignoredSelf)->toHaveCount(0);
});

test('search ram finds party by name, code, or mobile', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    TenantContext::setCompanyId($company->id);
    $partyService = app(PartyService::class);

    $byName = $partyService->createParty([
        'type' => PartyType::CUSTOMER,
        'name' => 'Rameshwar Traders',
        'code' => 'CUS-0101',
        'mobile' => '9826010001',
    ]);

    $byCode = $partyService->createParty([
        'type' => PartyType::CUSTOMER,
        'name' => 'Shyam Sabzi Store',
        'code' => 'RAM-0102',
        'mobile' => '9826010002',
    ]);

    $byShop = $partyService->createParty([
        'type' => PartyType::SUPPLIER,
        'name' => 'Kisan Farm',
        'name_hindi' => 'रामू किसान फार्म',
        'shop_name' => 'Ramu Krishi Kendra',
        'code' => 'SUP-0103',
        'mobile' => '9826010003',
    ]);

    $results = $partyService->search('ram');
    expect($results->pluck('id')->all())
        ->toContain($byName->id, $byCode->id, $byShop->id);

    $hindiResults = $partyService->search('राम');
    expect($hindiResults->pluck('id')->all())->toContain($byShop->id);

    $global = app(ContextService::class)->searchGlobal('ram', $company->id);
    expect(count($global['parties']))->toBe(3);

    $byMobile = $partyService->search('9826010002');
    expect($byMobile->pluck('id')->all())->toBe([$byCode->id]);
});

test('imports 100-party excel file with 3 deliberate errors and generates downloadable error report', function () {
    $company = Company::where('code', 'SGFC')->firstOrFail();
    TenantContext::setCompanyId($company->id);

    $importService = app(MasterImportService::class);
    $headers = $importService->partyTemplateHeaders();

    $rows = [];
    for ($i = 1; $i <= 97; $i++) {
        $rows[] = [
            "Party {$i}",
            $i % 3 === 0 ? 'supplier' : 'customer',
            '',
            '',
            "Shop {$i}",
            '98263' . str_pad((string) $i, 5, '0', STR_PAD_LEFT),
            '',
            '',
            'Vijay Nagar',
            'Indore',
            'Mandi Road',
            '',
            '',
            '1000.00',
            'dr',
            '50000.00',
            '15',
            '7',
            '',
            'A',
            '',
            '',
        ];
    }

    // 3 deliberate error rows
    $rows[] = ['', 'customer', '', '', 'Missing Name', '9826399001', '', '', '', '', '', '', '', '0', 'dr', '0', '0', '', '', 'A', '', '']; // Error 1: blank name
    $rows[] = ['Bad Type Party', 'invalid_type', '', '', 'Bad Type', '9826399002', '', '', '', '', '', '', '', '0', 'dr', '0', '0', '', '', 'A', '', '']; // Error 2: invalid type
    $rows[] = ['Bad Mobile Party', 'customer', '', '', 'Bad Mobile', '12AB', '', '', '', '', '', '', '', '0', 'dr', '0', '0', '', '', 'A', '', '']; // Error 3: invalid mobile

    $relativeInputPath = 'imports/test_100_parties.xlsx';
    Excel::store(new ArrayExport($headers, $rows), $relativeInputPath, 'local');
    $fullInputPath = Storage::disk('local')->path($relativeInputPath);

    $preview = $importService->previewPartyImport($fullInputPath, $company->id);
    expect($preview['total_rows'])->toBe(100)
        ->and($preview['valid_count'])->toBe(97)
        ->and($preview['error_count'])->toBe(3);

    $commit = $importService->commitPartyImport($fullInputPath, $company->id);
    expect($commit['imported_count'])->toBe(97)
        ->and($commit['error_count'])->toBe(3)
        ->and($commit['error_report_path'])->not->toBeNull()
        ->and(file_exists($commit['error_report_path']))->toBeTrue()
        ->and(Party::withoutGlobalScope('company')->where('company_id', $company->id)->count())->toBe(97)
        ->and(LedgerPlaceholder::withoutGlobalScope('company')->where('company_id', $company->id)->count())->toBe(97);

    $errorSheet = Excel::toCollection(new RawHeadingRowsImport(), $commit['error_report_path'])->first();
    expect($errorSheet)->toHaveCount(3);

    @unlink($fullInputPath);
    @unlink($commit['error_report_path']);
});

test('inactive instead of delete, merge duplicate party stub, seeder counts, and filament master screens work', function () {
    $this->seed(M03MasterDataSeeder::class);

    $company = Company::where('code', 'SGFC')->firstOrFail();
    $owner = User::where('email', 'owner@mandierp.local')->firstOrFail();
    TenantContext::setCompanyId($company->id);

    expect(Item::count())->toBe(25)
        ->and(Area::count())->toBe(5)
        ->and(Party::where('type', PartyType::CUSTOMER)->count())->toBe(20)
        ->and(Party::where('type', PartyType::SUPPLIER)->count())->toBe(10)
        ->and(Vehicle::count())->toBe(3)
        ->and(ChargeMaster::count())->toBe(8)
        ->and(CrateType::count())->toBe(3);

    $partyA = Party::where('type', PartyType::CUSTOMER)->firstOrFail();
    $partyB = Party::where('type', PartyType::CUSTOMER)->where('id', '!=', $partyA->id)->firstOrFail();

    expect($owner->can('delete', $partyA))->toBeFalse();

    $this->actingAs($owner);
    $mergeResult = app(PartyService::class)->mergeParties($partyB, $partyA);
    expect($mergeResult['target_code'])->toBe($partyA->code)
        ->and($partyB->fresh()->is_active)->toBeFalse()
        ->and($partyB->fresh()->merged_into_party_id)->toBe($partyA->id);

    foreach ([
        '/modules/masters',
        '/masters/parties',
        '/masters/items',
        '/masters/item-groups',
        '/masters/units',
        '/masters/areas',
        '/masters/routes',
        '/masters/salesmen',
        '/masters/agencies',
        '/masters/vehicles',
        '/masters/transporters',
        '/masters/labours',
        '/masters/banks',
        '/masters/cash-accounts',
        '/masters/stores',
        '/masters/charge-masters',
        '/masters/rate-lists',
        '/masters/crate-types',
        '/masters/expense-heads',
        '/masters/income-heads',
        '/masters/import',
    ] as $url) {
        $this->get($url)->assertOk();
    }

    // Verify PartiesPage rejects overlong whatsappNo cleanly (no SQL truncation 500)
    Livewire::test(\App\Livewire\Masters\PartiesPage::class)
        ->call('openCreate')
        ->set('type', 'both')
        ->set('name', 'Long Whatsapp Test')
        ->set('mobile', '9988776601')
        ->set('whatsappNo', str_repeat('1234567890', 3))
        ->call('saveParty')
        ->assertHasErrors(['whatsappNo']);

    // Verify PartiesPage create, duplicate warning, edit, and status toggle
    Livewire::test(\App\Livewire\Masters\PartiesPage::class)
        ->call('openCreate')
        ->set('type', 'customer')
        ->set('name', 'Test Submenu Party')
        ->set('mobile', '9988776600')
        ->call('saveParty')
        ->assertHasNoErrors();

    $createdParty = \App\Models\Party::where('mobile', '9988776600')->firstOrFail();

    Livewire::test(\App\Livewire\Masters\PartiesPage::class)
        ->call('openCreate')
        ->set('mobile', '9988776600')
        ->assertSee('already exists')
        ->call('openEdit', $createdParty->id)
        ->set('name', 'Test Submenu Party Updated')
        ->call('saveParty')
        ->assertHasNoErrors();

    expect($createdParty->fresh()->name)->toBe('Test Submenu Party Updated');

    // Verify SimpleMasterPage Edit works cleanly on BackedEnum fields (e.g. Unit::$type)
    $unit = \App\Models\Unit::query()->firstOrFail();
    Livewire::test(\App\Livewire\Masters\SimpleMasterPage::class, ['type' => 'units'])
        ->call('openEdit', $unit->id)
        ->set('form.name', $unit->name . ' Edited')
        ->call('save')
        ->assertHasNoErrors();

    // Verify SimpleMasterPage Agencies mobile validation shows friendly message (never form.mobile)
    Livewire::test(\App\Livewire\Masters\SimpleMasterPage::class, ['type' => 'agencies'])
        ->call('openCreate')
        ->set('form.name', 'Test Agency')
        ->set('form.mobile', 'abc')
        ->call('save')
        ->assertHasErrors(['form.mobile'])
        ->assertDontSee('form.mobile field format');

    // Verify ItemsPage required fields, HSN/GST validation, auto code, and edit
    $group = \App\Models\ItemGroup::query()->firstOrFail();

    Livewire::test(\App\Livewire\Masters\ItemsPage::class)
        ->call('openCreate')
        ->set('name', 'Taxable Item Missing HSN')
        ->set('taxability', 'taxable')
        ->set('gst_percent', '0')
        ->call('save')
        ->assertHasErrors(['group_id', 'base_unit_id', 'hsn_code', 'gst_percent']);

    Livewire::test(\App\Livewire\Masters\ItemsPage::class)
        ->call('openCreate')
        ->set('name', 'Test Mango AutoCode')
        ->set('group_id', $group->id)
        ->set('base_unit_id', $unit->id)
        ->set('taxability', 'taxable')
        ->set('gst_percent', '5')
        ->set('hsn_code', '080450')
        ->call('save')
        ->assertHasNoErrors();

    $createdItem = \App\Models\Item::where('name', 'Test Mango AutoCode')->firstOrFail();
    expect($createdItem->code)->toStartWith('ITM-');

    Livewire::test(\App\Livewire\Masters\ItemsPage::class)
        ->call('openEdit', $createdItem->id)
        ->set('name', 'Test Mango Edited')
        ->call('save')
        ->assertHasNoErrors();

    expect($createdItem->fresh()->name)->toBe('Test Mango Edited');

    // Verify VehiclesPage create, validation, and edit
    Livewire::test(\App\Livewire\Masters\VehiclesPage::class)
        ->call('openCreate')
        ->set('number', 'MP09XY9988')
        ->set('driver_mobile', 'bad')
        ->call('save')
        ->assertHasErrors(['driver_mobile'])
        ->set('driver_mobile', '9876543210')
        ->set('default_freight', '2500')
        ->call('save')
        ->assertHasNoErrors();

    $vehicle = \App\Models\Vehicle::where('number', 'MP09XY9988')->firstOrFail();
    Livewire::test(\App\Livewire\Masters\VehiclesPage::class)
        ->call('openEdit', $vehicle->id)
        ->set('driver_name', 'Raju Driver')
        ->call('save')
        ->assertHasNoErrors();

    expect($vehicle->fresh()->driver_name)->toBe('Raju Driver');

    // Verify Stores (Godowns) enum rendering & create/edit
    Livewire::test(\App\Livewire\Masters\SimpleMasterPage::class, ['type' => 'stores'])
        ->call('openCreate')
        ->set('form.name', 'Cold Godown A')
        ->set('form.type', 'godown')
        ->call('save')
        ->assertHasNoErrors();

    $store = \App\Models\Store::where('name', 'Cold Godown A')->firstOrFail();
    Livewire::test(\App\Livewire\Masters\SimpleMasterPage::class, ['type' => 'stores'])
        ->call('openEdit', $store->id)
        ->set('form.type', 'shop')
        ->call('save')
        ->assertHasNoErrors();

    // Verify ChargeMastersPage validation, create, and edit
    Livewire::test(\App\Livewire\Masters\ChargeMastersPage::class)
        ->call('openCreate')
        ->set('name', 'Test Charge')
        ->set('basis', 'percent_of_amount')
        ->set('value', '150')
        ->call('save')
        ->assertHasErrors(['value'])
        ->set('value', '5')
        ->call('save')
        ->assertHasNoErrors();

    // Verify RateListsPage create, edit, and item rate add/remove
    Livewire::test(\App\Livewire\Masters\RateListsPage::class)
        ->call('openCreate')
        ->set('name', 'VIP Wholesale')
        ->call('save')
        ->assertHasNoErrors();

    $rateList = \App\Models\RateList::where('name', 'VIP Wholesale')->firstOrFail();
    Livewire::test(\App\Livewire\Masters\RateListsPage::class)
        ->call('selectList', $rateList->id)
        ->set('item_id', $createdItem->id)
        ->set('item_rate', '125')
        ->call('saveItemRate')
        ->assertHasNoErrors();

    $rli = \App\Models\RateListItem::where('rate_list_id', $rateList->id)->where('item_id', $createdItem->id)->firstOrFail();

    // Remove and re-add same item (verifies soft-delete restore without unique constraint collision)
    Livewire::test(\App\Livewire\Masters\RateListsPage::class)
        ->call('selectList', $rateList->id)
        ->call('removeItemRate', $rli->id)
        ->set('item_id', $createdItem->id)
        ->set('item_rate', '140')
        ->call('saveItemRate')
        ->assertHasNoErrors();

    expect((float) $rli->fresh()->rate)->toBe(140.0);

    // Verify CrateTypes, ExpenseHeads, IncomeHeads create with blank numeric defaults
    Livewire::test(\App\Livewire\Masters\SimpleMasterPage::class, ['type' => 'crate-types'])
        ->call('openCreate')
        ->set('form.name', 'Jumbo Crate')
        ->set('form.value_amount', '')
        ->call('save')
        ->assertHasNoErrors();

    Livewire::test(\App\Livewire\Masters\SimpleMasterPage::class, ['type' => 'expense-heads'])
        ->call('openCreate')
        ->set('form.name', 'Cold Storage Rent')
        ->call('save')
        ->assertHasNoErrors();

    Livewire::test(\App\Livewire\Masters\SimpleMasterPage::class, ['type' => 'income-heads'])
        ->call('openCreate')
        ->set('form.name', 'Empty Crate Rent')
        ->call('save')
        ->assertHasNoErrors();

    // Verify MasterImportPage downloads template and handles missing file validation cleanly
    Livewire::test(\App\Livewire\Pages\MasterImportPage::class)
        ->call('previewImport')
        ->assertHasErrors(['importFile'])
        ->call('downloadTemplate')
        ->assertFileDownloaded('mandi_parties_template.xlsx');
});
