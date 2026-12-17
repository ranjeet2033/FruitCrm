<?php

namespace Database\Seeders;

use App\Enums\ChargeAppliesTo;
use App\Enums\ChargeBasis;
use App\Enums\DrCr;
use App\Enums\PartyType;
use App\Enums\RiskRating;
use App\Enums\SalesmanType;
use App\Enums\StoreType;
use App\Enums\UnitType;
use App\Models\Agency;
use App\Models\Area;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\CashAccount;
use App\Models\ChargeMaster;
use App\Models\Company;
use App\Models\CrateType;
use App\Models\ExpenseHead;
use App\Models\IncomeHead;
use App\Models\Item;
use App\Models\ItemGrade;
use App\Models\ItemGroup;
use App\Models\ItemPacking;
use App\Models\Labour;
use App\Models\MandiRoute;
use App\Models\RateList;
use App\Models\RateListItem;
use App\Models\Salesman;
use App\Models\Store;
use App\Models\Transporter;
use App\Models\Unit;
use App\Models\Vehicle;
use App\Services\PartyService;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;

class M03MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::query()->where('code', 'SGFC')->first() ?? Company::query()->first();
        if (! $company) {
            return;
        }

        TenantContext::setCompanyId($company->id);
        $mainBranch = Branch::withoutGlobalScope('company')
            ->where('company_id', $company->id)
            ->orderByDesc('is_default')
            ->first();

        // 1. Item Groups
        $groups = [];
        foreach ([
            ['name' => 'Sabzi', 'name_hindi' => 'सब्जी'],
            ['name' => 'Fruit', 'name_hindi' => 'फल'],
            ['name' => 'Dry fruit', 'name_hindi' => 'सूखे मेवे'],
            ['name' => 'Packing material', 'name_hindi' => 'पैकिंग सामग्री'],
        ] as $g) {
            $groups[$g['name']] = ItemGroup::withoutGlobalScope('company')->firstOrCreate(
                ['company_id' => $company->id, 'name' => $g['name']],
                ['name_hindi' => $g['name_hindi'], 'is_active' => true]
            );
        }

        // 2. Units
        $units = [];
        foreach ([
            ['name' => 'Kilogram', 'short_name' => 'kg', 'type' => UnitType::WEIGHT, 'kg_conversion' => '1.000'],
            ['name' => 'Quintal', 'short_name' => 'qtl', 'type' => UnitType::WEIGHT, 'kg_conversion' => '100.000'],
            ['name' => 'Crate', 'short_name' => 'crate', 'type' => UnitType::CRATE, 'kg_conversion' => '20.000'],
            ['name' => 'Peti', 'short_name' => 'peti', 'type' => UnitType::CRATE, 'kg_conversion' => '18.000'],
            ['name' => 'Box', 'short_name' => 'box', 'type' => UnitType::CRATE, 'kg_conversion' => '10.000'],
            ['name' => 'Bori', 'short_name' => 'bori', 'type' => UnitType::CRATE, 'kg_conversion' => '50.000'],
            ['name' => 'Dozen', 'short_name' => 'doz', 'type' => UnitType::COUNT, 'kg_conversion' => null],
            ['name' => 'Piece', 'short_name' => 'pcs', 'type' => UnitType::COUNT, 'kg_conversion' => null],
        ] as $u) {
            $units[$u['short_name']] = Unit::withoutGlobalScope('company')->firstOrCreate(
                ['company_id' => $company->id, 'short_name' => $u['short_name']],
                [
                    'name' => $u['name'],
                    'type' => $u['type'],
                    'kg_conversion' => $u['kg_conversion'],
                    'is_active' => true,
                ]
            );
        }

        // 3. 25 Common Indian Sabzi & Fruits with Hindi names
        $itemsData = [
            ['code' => 'ITM-0001', 'name' => 'Potato (Aloo)', 'name_hindi' => 'आलू', 'group' => 'Sabzi', 'unit' => 'kg', 'hsn' => '0701', 'pack' => '50.000', 'tare' => '1.000', 'fruit' => false],
            ['code' => 'ITM-0002', 'name' => 'Onion (Pyaz)', 'name_hindi' => 'प्याज़', 'group' => 'Sabzi', 'unit' => 'kg', 'hsn' => '0703', 'pack' => '50.000', 'tare' => '1.000', 'fruit' => false],
            ['code' => 'ITM-0003', 'name' => 'Tomato (Tamatar)', 'name_hindi' => 'टमाटर', 'group' => 'Sabzi', 'unit' => 'crate', 'hsn' => '0702', 'pack' => '25.000', 'tare' => '1.500', 'fruit' => false],
            ['code' => 'ITM-0004', 'name' => 'Garlic (Lehsun)', 'name_hindi' => 'लहसुन', 'group' => 'Sabzi', 'unit' => 'kg', 'hsn' => '0703', 'pack' => '40.000', 'tare' => '0.800', 'fruit' => false],
            ['code' => 'ITM-0005', 'name' => 'Ginger (Adrak)', 'name_hindi' => 'अदरक', 'group' => 'Sabzi', 'unit' => 'kg', 'hsn' => '0910', 'pack' => '40.000', 'tare' => '0.800', 'fruit' => false],
            ['code' => 'ITM-0006', 'name' => 'Green Chilli (Hari Mirch)', 'name_hindi' => 'हरी मिर्च', 'group' => 'Sabzi', 'unit' => 'kg', 'hsn' => '0709', 'pack' => '20.000', 'tare' => '0.500', 'fruit' => false],
            ['code' => 'ITM-0007', 'name' => 'Cauliflower (Phool Gobhi)', 'name_hindi' => 'फूलगोभी', 'group' => 'Sabzi', 'unit' => 'kg', 'hsn' => '0704', 'pack' => '30.000', 'tare' => '0.500', 'fruit' => false],
            ['code' => 'ITM-0008', 'name' => 'Cabbage (Patta Gobhi)', 'name_hindi' => 'पत्तागोभी', 'group' => 'Sabzi', 'unit' => 'kg', 'hsn' => '0704', 'pack' => '35.000', 'tare' => '0.500', 'fruit' => false],
            ['code' => 'ITM-0009', 'name' => 'Brinjal (Baingan)', 'name_hindi' => 'बैंगन', 'group' => 'Sabzi', 'unit' => 'kg', 'hsn' => '0709', 'pack' => '25.000', 'tare' => '0.500', 'fruit' => false],
            ['code' => 'ITM-0010', 'name' => 'Lady Finger (Bhindi)', 'name_hindi' => 'भिंडी', 'group' => 'Sabzi', 'unit' => 'kg', 'hsn' => '0709', 'pack' => '20.000', 'tare' => '0.500', 'fruit' => false],
            ['code' => 'ITM-0011', 'name' => 'Bottle Gourd (Lauki)', 'name_hindi' => 'लौकी', 'group' => 'Sabzi', 'unit' => 'kg', 'hsn' => '0709', 'pack' => '30.000', 'tare' => '0.500', 'fruit' => false],
            ['code' => 'ITM-0012', 'name' => 'Bitter Gourd (Karela)', 'name_hindi' => 'करेला', 'group' => 'Sabzi', 'unit' => 'kg', 'hsn' => '0709', 'pack' => '20.000', 'tare' => '0.500', 'fruit' => false],
            ['code' => 'ITM-0013', 'name' => 'Green Peas (Matar)', 'name_hindi' => 'हरी मटर', 'group' => 'Sabzi', 'unit' => 'kg', 'hsn' => '0708', 'pack' => '40.000', 'tare' => '0.800', 'fruit' => false],
            ['code' => 'ITM-0014', 'name' => 'Carrot (Gajar)', 'name_hindi' => 'गाजर', 'group' => 'Sabzi', 'unit' => 'kg', 'hsn' => '0706', 'pack' => '40.000', 'tare' => '0.800', 'fruit' => false],
            ['code' => 'ITM-0015', 'name' => 'Lemon (Nimbu)', 'name_hindi' => 'नींबू', 'group' => 'Sabzi', 'unit' => 'kg', 'hsn' => '0805', 'pack' => '25.000', 'tare' => '0.500', 'fruit' => false],
            ['code' => 'ITM-0016', 'name' => 'Apple (Seb)', 'name_hindi' => 'सेब', 'group' => 'Fruit', 'unit' => 'peti', 'hsn' => '0808', 'pack' => '18.000', 'tare' => '1.500', 'fruit' => true],
            ['code' => 'ITM-0017', 'name' => 'Banana (Kela)', 'name_hindi' => 'केला', 'group' => 'Fruit', 'unit' => 'kg', 'hsn' => '0803', 'pack' => '20.000', 'tare' => '0.000', 'fruit' => true],
            ['code' => 'ITM-0018', 'name' => 'Mango (Aam)', 'name_hindi' => 'आम', 'group' => 'Fruit', 'unit' => 'peti', 'hsn' => '0804', 'pack' => '15.000', 'tare' => '1.200', 'fruit' => true],
            ['code' => 'ITM-0019', 'name' => 'Orange (Santra)', 'name_hindi' => 'संतरा', 'group' => 'Fruit', 'unit' => 'crate', 'hsn' => '0805', 'pack' => '22.000', 'tare' => '1.500', 'fruit' => true],
            ['code' => 'ITM-0020', 'name' => 'Pomegranate (Anar)', 'name_hindi' => 'अनार', 'group' => 'Fruit', 'unit' => 'box', 'hsn' => '0810', 'pack' => '10.000', 'tare' => '0.800', 'fruit' => true],
            ['code' => 'ITM-0021', 'name' => 'Grapes (Angoor)', 'name_hindi' => 'अंगूर', 'group' => 'Fruit', 'unit' => 'box', 'hsn' => '0806', 'pack' => '10.000', 'tare' => '0.800', 'fruit' => true],
            ['code' => 'ITM-0022', 'name' => 'Papaya (Papita)', 'name_hindi' => 'पपीता', 'group' => 'Fruit', 'unit' => 'kg', 'hsn' => '0807', 'pack' => '25.000', 'tare' => '0.500', 'fruit' => true],
            ['code' => 'ITM-0023', 'name' => 'Watermelon (Tarbooz)', 'name_hindi' => 'तरबूज', 'group' => 'Fruit', 'unit' => 'kg', 'hsn' => '0807', 'pack' => '30.000', 'tare' => '0.000', 'fruit' => true],
            ['code' => 'ITM-0024', 'name' => 'Guava (Amrood)', 'name_hindi' => 'अमरूद', 'group' => 'Fruit', 'unit' => 'crate', 'hsn' => '0804', 'pack' => '20.000', 'tare' => '1.500', 'fruit' => true],
            ['code' => 'ITM-0025', 'name' => 'Mosambi (Sweet Lime)', 'name_hindi' => 'मौसंबी', 'group' => 'Fruit', 'unit' => 'crate', 'hsn' => '0805', 'pack' => '22.000', 'tare' => '1.500', 'fruit' => true],
        ];

        $seededItems = [];
        foreach ($itemsData as $row) {
            $item = Item::withoutGlobalScope('company')->firstOrCreate(
                ['company_id' => $company->id, 'code' => $row['code']],
                [
                    'group_id' => $groups[$row['group']]->id,
                    'base_unit_id' => $units[$row['unit']]->id,
                    'name' => $row['name'],
                    'name_hindi' => $row['name_hindi'],
                    'hsn_code' => $row['hsn'],
                    'gst_percent' => '0.00',
                    'default_commission_percent' => '6.00',
                    'default_commission_per_crate' => '0.00',
                    'default_pack_kg' => $row['pack'],
                    'default_tare_kg' => $row['tare'],
                    'mandi_fee_applicable' => true,
                    'is_fruit' => $row['fruit'],
                    'ripening_required' => $row['fruit'] && in_array($row['code'], ['ITM-0017', 'ITM-0018', 'ITM-0022'], true),
                    'default_ripening_days' => $row['fruit'] && in_array($row['code'], ['ITM-0017', 'ITM-0018', 'ITM-0022'], true) ? 3 : null,
                    'is_active' => true,
                ]
            );

            if ($row['fruit'] && $item->grades()->count() === 0) {
                foreach (['A', 'B', 'C', 'Mix'] as $gradeName) {
                    ItemGrade::withoutGlobalScope('company')->create([
                        'company_id' => $company->id,
                        'item_id' => $item->id,
                        'name' => $gradeName,
                        'is_active' => true,
                    ]);
                }
            }

            if ($item->packings()->count() === 0) {
                ItemPacking::withoutGlobalScope('company')->create([
                    'company_id' => $company->id,
                    'item_id' => $item->id,
                    'name' => ucfirst($row['unit']),
                    'kg_per_pack' => $row['pack'],
                    'tare_kg' => $row['tare'],
                    'is_default' => true,
                    'is_active' => true,
                ]);
            }

            $seededItems[] = $item;
        }

        // 4. Routes & 5 Areas
        $routeNorth = MandiRoute::withoutGlobalScope('company')->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'North City Route'],
            ['is_active' => true]
        );
        $routeSouth = MandiRoute::withoutGlobalScope('company')->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'South Highway Route'],
            ['is_active' => true]
        );

        $areas = [];
        foreach ([
            ['name' => 'Rajwada Bazaar', 'day' => 'Monday', 'route' => $routeNorth],
            ['name' => 'Vijay Nagar', 'day' => 'Tuesday', 'route' => $routeNorth],
            ['name' => 'Bhawarkua', 'day' => 'Wednesday', 'route' => $routeSouth],
            ['name' => 'Annapurna Road', 'day' => 'Thursday', 'route' => $routeSouth],
            ['name' => 'Dewas Naka', 'day' => 'Friday', 'route' => $routeNorth],
        ] as $a) {
            $areas[] = Area::withoutGlobalScope('company')->firstOrCreate(
                ['company_id' => $company->id, 'name' => $a['name']],
                ['route_id' => $a['route']->id, 'collection_day' => $a['day'], 'is_active' => true]
            );
        }

        // 5. Salesman, Agency, Transporters, 3 Vehicles, Labours, Banks, Cash, Stores
        $salesman = Salesman::withoutGlobalScope('company')->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Kamlesh Patidar'],
            ['type' => SalesmanType::SALESMAN, 'mobile' => '9826055111', 'commission_percent' => '1.00', 'is_active' => true]
        );

        Agency::withoutGlobalScope('company')->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Malwa Agro Agency'],
            ['mobile' => '9826066222', 'address' => 'A.B. Road, Indore', 'is_active' => true]
        );

        $transporter = Transporter::withoutGlobalScope('company')->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Narmada Goods Transport'],
            ['mobile' => '9826077333', 'is_active' => true]
        );

        foreach ([
            ['number' => 'MP09-AB-1122', 'type' => 'Pickup', 'driver' => 'Raju Yadav', 'mobile' => '9826088001', 'freight' => '1200.00'],
            ['number' => 'MP09-CD-3344', 'type' => 'Eicher 14ft', 'driver' => 'Babu Verma', 'mobile' => '9826088002', 'freight' => '2500.00'],
            ['number' => 'MP09-EF-5566', 'type' => 'Tempo', 'driver' => 'Sohan Patel', 'mobile' => '9826088003', 'freight' => '900.00'],
        ] as $v) {
            Vehicle::withoutGlobalScope('company')->firstOrCreate(
                ['company_id' => $company->id, 'number' => $v['number']],
                [
                    'transporter_id' => $transporter->id,
                    'type' => $v['type'],
                    'driver_name' => $v['driver'],
                    'driver_mobile' => $v['mobile'],
                    'default_freight' => $v['freight'],
                    'is_active' => true,
                ]
            );
        }

        Labour::withoutGlobalScope('company')->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Shankar Toli'],
            ['gang_name' => 'Yard Gate #1', 'mobile' => '9826099001', 'rate_per_crate' => '5.00', 'rate_per_kg' => '0.25', 'is_active' => true]
        );

        Bank::withoutGlobalScope('company')->firstOrCreate(
            ['company_id' => $company->id, 'account_no' => '3012000100123456'],
            ['name' => 'State Bank of India', 'ifsc' => 'SBIN0004321', 'branch' => 'Choithram Mandi', 'opening_balance' => '250000.00', 'is_active' => true]
        );

        foreach (['Cash in hand', 'Counter cash'] as $cashName) {
            CashAccount::withoutGlobalScope('company')->firstOrCreate(
                ['company_id' => $company->id, 'name' => $cashName],
                ['opening_balance' => '50000.00', 'is_active' => true]
            );
        }

        Store::withoutGlobalScope('company')->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Main Mandi Shop'],
            ['type' => StoreType::MANDI, 'branch_id' => $mainBranch?->id, 'is_active' => true]
        );
        Store::withoutGlobalScope('company')->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Cold Storage Godown'],
            ['type' => StoreType::GODOWN, 'branch_id' => $mainBranch?->id, 'is_active' => true]
        );

        // 6. Charge Masters
        foreach ([
            ['name' => 'Commission', 'hi' => 'आढ़त', 'to' => ChargeAppliesTo::BOTH, 'basis' => ChargeBasis::PERCENT_OF_AMOUNT, 'val' => '6.00', 'on' => true],
            ['name' => 'Mandi Fee', 'hi' => 'मंडी शुल्क', 'to' => ChargeAppliesTo::BOTH, 'basis' => ChargeBasis::PERCENT_OF_AMOUNT, 'val' => '1.50', 'on' => true],
            ['name' => 'Hammali', 'hi' => 'हम्माली', 'to' => ChargeAppliesTo::BOTH, 'basis' => ChargeBasis::PER_CRATE, 'val' => '5.00', 'on' => true],
            ['name' => 'Tulai', 'hi' => 'तुलाई', 'to' => ChargeAppliesTo::SUPPLIER, 'basis' => ChargeBasis::PER_CRATE, 'val' => '2.00', 'on' => false],
            ['name' => 'Freight', 'hi' => 'भाड़ा', 'to' => ChargeAppliesTo::SUPPLIER, 'basis' => ChargeBasis::FIXED, 'val' => '0.00', 'on' => false],
            ['name' => 'Ice', 'hi' => 'बर्फ', 'to' => ChargeAppliesTo::CUSTOMER, 'basis' => ChargeBasis::PER_CRATE, 'val' => '10.00', 'on' => false],
            ['name' => 'Packing', 'hi' => 'पैकिंग', 'to' => ChargeAppliesTo::CUSTOMER, 'basis' => ChargeBasis::PER_CRATE, 'val' => '15.00', 'on' => false],
            ['name' => 'Laga', 'hi' => 'लागा / धर्मकांटा', 'to' => ChargeAppliesTo::BOTH, 'basis' => ChargeBasis::FIXED, 'val' => '10.00', 'on' => false],
        ] as $ch) {
            ChargeMaster::withoutGlobalScope('company')->firstOrCreate(
                ['company_id' => $company->id, 'name' => $ch['name']],
                [
                    'name_hindi' => $ch['hi'],
                    'applies_to' => $ch['to'],
                    'basis' => $ch['basis'],
                    'value' => $ch['val'],
                    'default_on' => $ch['on'],
                    'is_active' => true,
                ]
            );
        }

        // 7. Crate Types
        foreach ([
            ['name' => 'Plastic Crate 20kg', 'size' => '20kg', 'val' => '250.00', 'own' => true],
            ['name' => 'Jumbo Crate 25kg', 'size' => '25kg', 'val' => '320.00', 'own' => true],
            ['name' => 'Wooden Peti', 'size' => '18kg', 'val' => '120.00', 'own' => false],
        ] as $ct) {
            CrateType::withoutGlobalScope('company')->firstOrCreate(
                ['company_id' => $company->id, 'name' => $ct['name']],
                ['size' => $ct['size'], 'value_amount' => $ct['val'], 'is_own' => $ct['own'], 'is_active' => true]
            );
        }

        // 8. Expense Heads & Income Heads
        foreach ([
            ['name' => 'Shop Tea & Refreshment', 'hi' => 'चाय-पानी खर्च'],
            ['name' => 'Electricity & Generator', 'hi' => 'बिजली खर्च'],
            ['name' => 'Staff Salary', 'hi' => 'स्टाफ वेतन'],
        ] as $eh) {
            ExpenseHead::withoutGlobalScope('company')->firstOrCreate(
                ['company_id' => $company->id, 'name' => $eh['name']],
                ['name_hindi' => $eh['hi'], 'is_active' => true]
            );
        }
        foreach ([
            ['name' => 'Crate Rent Income', 'hi' => 'क्रेट किराया आय'],
            ['name' => 'Weighbridge / Kanta Fee', 'hi' => 'कांटा आय'],
        ] as $ih) {
            IncomeHead::withoutGlobalScope('company')->firstOrCreate(
                ['company_id' => $company->id, 'name' => $ih['name']],
                ['name_hindi' => $ih['hi'], 'is_active' => true]
            );
        }

        // 9. Sample Rate List
        $rateList = RateList::withoutGlobalScope('company')->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Wholesale Daily Rate'],
            ['description' => 'Default wholesale customer rate category', 'is_active' => true]
        );
        if (isset($seededItems[0])) {
            RateListItem::withoutGlobalScope('company')->firstOrCreate(
                ['rate_list_id' => $rateList->id, 'item_id' => $seededItems[0]->id],
                ['company_id' => $company->id, 'rate' => '24.00']
            );
        }

        // 10. 20 Customers + 10 Suppliers via PartyService (creates auto-codes + ledger placeholders)
        $partyService = app(PartyService::class);

        if (\App\Models\Party::withoutGlobalScope('company')->where('company_id', $company->id)->count() === 0) {
            $customerNames = [
                ['Ram Lal Sabzi Bhandar', 'राम लाल सब्जी भंडार', '9826100001'],
                ['Mahadev Fruit Mart', 'महादेव फ्रूट मार्ट', '9826100002'],
                ['Kisan Fresh Bazaar', 'किसान फ्रेश बाज़ार', '9826100003'],
                ['Shree Balaji Traders', 'श्री बालाजी ट्रेडर्स', '9826100004'],
                ['Om Sai Sabzi Kendra', 'ओम साईं सब्जी केंद्र', '9826100005'],
                ['Ambika Fruit Corner', 'अंबिका फ्रूट कॉर्नर', '9826100006'],
                ['Ganpati Vegetable Mart', 'गणपति वेजिटेबल मार्ट', '9826100007'],
                ['Narmada Green Store', 'नर्मदा ग्रीन स्टोर', '9826100008'],
                ['Laxmi Fruit Shop', 'लक्ष्मी फ्रूट शॉप', '9826100009'],
                ['Surya Sabzi Wholesale', 'सूर्या सब्जी होलसेल', '9826100010'],
                ['Bharat Fruit Suppliers', 'भारत फ्रूट सप्लायर्स', '9826100011'],
                ['Raghavendra Kirana & Veg', 'राघवेंद्र सब्जी', '9826100012'],
                ['Annpurna Mart', 'अन्नपूर्णा मार्ट', '9826100013'],
                ['Krishna Super Sabzi', 'कृष्णा सुपर सब्जी', '9826100014'],
                ['Gokul Fruit Palace', 'गोकुल फ्रूट पैलेस', '9826100015'],
                ['Janta Mandi Shop', 'जनता मंडी शॉप', '9826100016'],
                ['Patel Brothers Mart', 'पटेल ब्रदर्स मार्ट', '9826100017'],
                ['Choudhary Fresh Point', 'चौधरी फ्रेश पॉइंट', '9826100018'],
                ['Verma Sabzi Traders', 'वर्मा सब्जी ट्रेडर्स', '9826100019'],
                ['Rathore Fruit Store', 'राठौर फ्रूट स्टोर', '9826100020'],
            ];

            foreach ($customerNames as $idx => $cust) {
                $partyService->createParty([
                    'company_id' => $company->id,
                    'type' => PartyType::CUSTOMER,
                    'name' => $cust[0],
                    'name_hindi' => $cust[1],
                    'shop_name' => $cust[0],
                    'mobile' => $cust[2],
                    'area_id' => $areas[$idx % count($areas)]->id,
                    'village_city' => 'Indore',
                    'opening_balance' => '15000.00',
                    'dr_cr' => DrCr::DR,
                    'credit_limit' => '100000.00',
                    'credit_days' => 15,
                    'collection_cycle_days' => 7,
                    'default_salesman_id' => $salesman->id,
                    'risk_rating' => RiskRating::A,
                    'is_active' => true,
                ]);
            }

            $supplierNames = [
                ['Rameshwar Patel (Kisan)', 'रामेश्वर पटेल (किसान)', '9826200001', 'Sanwer'],
                ['Harishchandra Patidar', 'हरिश्चंद्र पाटीदार', '9826200002', 'Depalpur'],
                ['Mohan Singh Farm', 'मोहन सिंह फार्म', '9826200003', 'Mhow'],
                ['Babulal Verma Kisan', 'बाबूलाल वर्मा किसान', '9826200004', 'Dhar'],
                ['Devendra Choudhary', 'देवेंद्र चौधरी', '9826200005', 'Dewas'],
                ['Satish Solanki Agro', 'सतीश सोलंकी एग्रो', '9826200006', 'Ujjain'],
                ['Kailash Yadav Farm', 'कैलाश यादव फार्म', '9826200007', 'Hatod'],
                ['Nandkishore Parmar', 'नंदकिशोर परमार', '9826200008', 'Betma'],
                ['Suresh Jat Krishi Farm', 'सुरेश जाट कृषि फार्म', '9826200009', 'Rau'],
                ['Gopal Nagar Orchard', 'गोपाल नागर बगीचा', '9826200010', 'Ratlam'],
            ];

            foreach ($supplierNames as $sup) {
                $partyService->createParty([
                    'company_id' => $company->id,
                    'type' => PartyType::SUPPLIER,
                    'name' => $sup[0],
                    'name_hindi' => $sup[1],
                    'mobile' => $sup[2],
                    'village_city' => $sup[3],
                    'opening_balance' => '25000.00',
                    'dr_cr' => DrCr::CR,
                    'default_commission_percent' => '6.00',
                    'risk_rating' => RiskRating::A,
                    'is_active' => true,
                ]);
            }
        }

        TenantContext::reset();
    }
}
