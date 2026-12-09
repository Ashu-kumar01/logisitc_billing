<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Company;
use App\Models\ExpenseCategory;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\State;
use App\Models\Transporter;
use App\Models\TransporterRate;
use App\Models\Unit;
use App\Models\Vehicle;
use App\Models\Vendor;
use App\Models\VendorRate;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::where('company_code', 'CMP-0001')->first();
        if ($company) {
            TenantContext::setCompanyId($company->id);
        }

        // States
        $cg = State::firstOrCreate(['name' => 'Chhattisgarh'], ['code' => 'CG', 'is_active' => true]);
        $mh = State::firstOrCreate(['name' => 'Maharashtra'], ['code' => 'MH', 'is_active' => true]);

        // 10 Cities (including required Raipur, Durg, Bhilai, Bilaspur, Korba)
        $cityDefs = [
            ['state_id' => $cg->id, 'name' => 'Raipur', 'code' => 'RPR'],
            ['state_id' => $cg->id, 'name' => 'Durg', 'code' => 'DRG'],
            ['state_id' => $cg->id, 'name' => 'Bhilai', 'code' => 'BHL'],
            ['state_id' => $cg->id, 'name' => 'Bilaspur', 'code' => 'BSP'],
            ['state_id' => $cg->id, 'name' => 'Korba', 'code' => 'KRB'],
            ['state_id' => $cg->id, 'name' => 'Rajnandgaon', 'code' => 'RJN'],
            ['state_id' => $cg->id, 'name' => 'Raigarh', 'code' => 'RGH'],
            ['state_id' => $cg->id, 'name' => 'Jagdalpur', 'code' => 'JGD'],
            ['state_id' => $cg->id, 'name' => 'Dhamtari', 'code' => 'DMT'],
            ['state_id' => $mh->id, 'name' => 'Nagpur', 'code' => 'NGP'],
        ];

        $cities = [];
        foreach ($cityDefs as $c) {
            $cities[$c['name']] = City::firstOrCreate(
                ['state_id' => $c['state_id'], 'name' => $c['name']],
                ['code' => $c['code'], 'is_active' => true]
            );
        }

        // Locations
        foreach ($cities as $name => $city) {
            Location::firstOrCreate(
                ['city_id' => $city->id, 'location_name' => "{$name} Main Transport Hub"],
                [
                    'pin_code' => '49'.str_pad((string) $city->id, 4, '0', STR_PAD_LEFT),
                    'full_address' => "Transport Nagar Yard, {$name}",
                    'contact_person' => "{$name} Hub Supervisor",
                    'contact_number' => '98262'.str_pad((string) $city->id, 5, '0', STR_PAD_LEFT),
                    'location_type' => $name === 'Raipur' ? 'both' : 'delivery',
                    'is_active' => true,
                ]
            );
        }
        Location::firstOrCreate(
            ['city_id' => $cities['Raipur']->id, 'location_name' => 'Raipur Rawabhata Warehouse'],
            [
                'pin_code' => '492001',
                'full_address' => 'Plot 42, Rawabhata Industrial Area, Raipur',
                'contact_person' => 'Ramesh Sahu',
                'contact_number' => '9826199001',
                'location_type' => 'warehouse',
                'is_active' => true,
            ]
        );

        // Units
        $unitDefs = [
            ['name' => 'Piece', 'short_code' => 'pcs', 'allows_decimal' => false],
            ['name' => 'Box', 'short_code' => 'box', 'allows_decimal' => false],
            ['name' => 'Bag', 'short_code' => 'bag', 'allows_decimal' => false],
            ['name' => 'Kilogram', 'short_code' => 'kg', 'allows_decimal' => true],
            ['name' => 'Ton', 'short_code' => 'ton', 'allows_decimal' => true],
            ['name' => 'Carton', 'short_code' => 'ctn', 'allows_decimal' => false],
        ];
        $units = [];
        foreach ($unitDefs as $u) {
            $units[$u['short_code']] = Unit::firstOrCreate(
                ['short_code' => $u['short_code']],
                ['name' => $u['name'], 'allows_decimal' => $u['allows_decimal'], 'is_active' => true]
            );
        }

        // Product Categories
        $catNames = ['FMCG & Grocery', 'Hardware & Electrical', 'Pharmaceuticals', 'Textiles & Garments', 'Agri & Grains', 'Industrial Parts'];
        $cats = [];
        foreach ($catNames as $cn) {
            $cats[$cn] = ProductCategory::firstOrCreate(['name' => $cn], ['description' => "{$cn} freight category", 'is_active' => true]);
        }

        // 10 Products
        $productDefs = [
            ['PRD-001', 'Electrical Switchgear Box', 'Hardware & Electrical', 'pcs', '8537'],
            ['PRD-002', 'Packed Edible Oil Carton', 'FMCG & Grocery', 'box', '1512'],
            ['PRD-003', 'Basmati Rice Sack (25kg)', 'Agri & Grains', 'bag', '1006'],
            ['PRD-004', 'Pharma Cold-Chain Crate', 'Pharmaceuticals', 'box', '3004'],
            ['PRD-005', 'Cotton Fabric Bale', 'Textiles & Garments', 'pcs', '5208'],
            ['PRD-006', 'Steel Pipe Bundle', 'Industrial Parts', 'ton', '7306'],
            ['PRD-007', 'Solar Inverter Unit', 'Hardware & Electrical', 'pcs', '8504'],
            ['PRD-008', 'Detergent Powder Bag', 'FMCG & Grocery', 'bag', '3402'],
            ['PRD-009', 'Agricultural Fertilizer', 'Agri & Grains', 'kg', '3102'],
            ['PRD-010', 'Automotive Spare Carton', 'Industrial Parts', 'ctn', '8708'],
        ];
        $products = [];
        foreach ($productDefs as [$code, $name, $cat, $unitCode, $hsn]) {
            $products[$code] = Product::firstOrCreate(
                ['product_code' => $code],
                [
                    'product_name' => $name,
                    'category_id' => $cats[$cat]->id,
                    'unit_id' => $units[$unitCode]->id,
                    'hsn_code' => $hsn,
                    'description' => "Standard freight cargo: {$name}",
                    'status' => 'active',
                ]
            );
        }

        // 10 Vendors
        $vendorDefs = [
            ['VND-0001', 'Mahamaya Traders', 'Anil Agrawal', '9826110001', 'Raipur', 'Immediate'],
            ['VND-0002', 'Shree Ganesh Distributors', 'Rajesh Verma', '9826110002', 'Raipur', '7 Days'],
            ['VND-0003', 'Kaveri Pharma Agency', 'Priya Sharma', '9826110003', 'Raipur', '15 Days'],
            ['VND-0004', 'Chhattisgarh Agro Mills', 'Vikram Chandrakar', '9826110004', 'Durg', '15 Days'],
            ['VND-0005', 'Narmada Hardware Mart', 'Suresh Gupta', '9826110005', 'Raipur', 'Immediate'],
            ['VND-0006', 'Surya Textile Emporium', 'Deepak Jain', '9826110006', 'Bhilai', '30 Days'],
            ['VND-0007', 'Apex Electricals & Solar', 'Manoj Tiwari', '9826110007', 'Raipur', '7 Days'],
            ['VND-0008', 'Bharat FMCG Wholesale', 'Kiran Patel', '9826110008', 'Bilaspur', '15 Days'],
            ['VND-0009', 'Vindhya Auto Spares', 'Harish Deshmukh', '9826110009', 'Raipur', 'Immediate'],
            ['VND-0010', 'Daksh Industrial Supplies', 'Nitin Dubey', '9826110010', 'Nagpur', '30 Days'],
        ];
        foreach ($vendorDefs as $idx => [$code, $name, $contact, $mobile, $cityName, $terms]) {
            Vendor::firstOrCreate(
                ['vendor_code' => $code],
                [
                    'vendor_name' => $name,
                    'contact_person' => $contact,
                    'mobile' => $mobile,
                    'email' => strtolower(str_replace([' ', '&'], '', $code)).'@vendor.local',
                    'gst_number' => '22AABCV'.str_pad((string) ($idx + 1001), 4, '0', STR_PAD_LEFT).'A1Z5',
                    'state_id' => $cities[$cityName]->state_id,
                    'city_id' => $cities[$cityName]->id,
                    'pin_code' => '49200'.($idx % 9),
                    'full_address' => "Shop ".($idx + 12).", Vyapar Vihar, {$cityName}",
                    'opening_balance' => $idx === 0 ? 500.00 : 0.00,
                    'opening_balance_type' => 'debit',
                    'payment_terms' => $terms,
                    'status' => 'active',
                ]
            );
        }

        // 5 Transporters & 10 Vehicles
        $transporterDefs = [
            ['TRN-0001', 'Balaji Roadlines', 'Balaji Freight Movers Pvt Ltd', '9893110001', 'Raipur'],
            ['TRN-0002', 'Maa Bamleshwari Transport', 'MBT Cargo Services', '9893110002', 'Durg'],
            ['TRN-0003', 'Central India Carriers', 'Central India Logistics', '9893110003', 'Bilaspur'],
            ['TRN-0004', 'Kalinga Express Fleet', 'Kalinga Fleet Corp', '9893110004', 'Raipur'],
            ['TRN-0005', 'Nandan Cargo Line', 'Nandan Heavy Haulage', '9893110005', 'Korba'],
        ];
        $transporters = [];
        foreach ($transporterDefs as $idx => [$code, $name, $company, $mobile, $cityName]) {
            $t = Transporter::firstOrCreate(
                ['transporter_code' => $code],
                [
                    'transporter_name' => $name,
                    'company_name' => $company,
                    'mobile' => $mobile,
                    'email' => strtolower($code).'@transporter.local',
                    'city_id' => $cities[$cityName]->id,
                    'address' => "Transport Yard {$idx}, {$cityName}",
                    'opening_balance' => 0.00,
                    'opening_balance_type' => 'credit',
                    'payment_terms' => '7 Days',
                    'status' => 'active',
                ]
            );
            $transporters[] = $t;

            // 2 vehicles per transporter = 10 vehicles total
            foreach ([1, 2] as $vIdx) {
                $num = 'CG-04-TR-'.(1000 + ($idx * 10) + $vIdx);
                Vehicle::firstOrCreate(
                    ['vehicle_number' => $num],
                    [
                        'transporter_id' => $t->id,
                        'vehicle_type' => $vIdx === 1 ? '14ft Closed Body' : 'Pickup 2.5T',
                        'vehicle_capacity' => $vIdx === 1 ? '5 Ton' : '2.5 Ton',
                        'driver_name' => "Driver {$name} {$vIdx}",
                        'driver_mobile' => '97550'.str_pad((string) (($idx * 10) + $vIdx), 5, '0', STR_PAD_LEFT),
                        'status' => 'active',
                    ]
                );
            }
        }

        // Vendor Rates & Transporter Rates (covering prompt examples + routes)
        $rpr = $cities['Raipur']->id;
        $effectiveFrom = now()->subMonths(6)->toDateString();

        $routeRates = [
            // [origin, dest, vRateType, vRate, vMin, tRateType, tRate, tMin]
            ['Raipur', 'Durg', 'per_piece', 40.00, 0.00, 'per_piece', 25.00, 0.00],
            ['Raipur', 'Bhilai', 'per_piece', 35.00, 0.00, 'fixed', 100.00, 100.00],
            ['Raipur', 'Bilaspur', 'per_piece', 55.00, 150.00, 'per_piece', 35.00, 100.00],
            ['Raipur', 'Korba', 'per_piece', 75.00, 200.00, 'per_piece', 48.00, 150.00],
            ['Raipur', 'Rajnandgaon', 'per_piece', 45.00, 100.00, 'per_piece', 28.00, 75.00],
            ['Raipur', 'Raigarh', 'per_piece', 85.00, 250.00, 'per_piece', 55.00, 180.00],
            ['Raipur', 'Jagdalpur', 'per_piece', 110.00, 300.00, 'per_piece', 72.00, 220.00],
            ['Raipur', 'Dhamtari', 'per_piece', 42.00, 100.00, 'fixed', 120.00, 120.00],
            ['Raipur', 'Nagpur', 'per_piece', 120.00, 350.00, 'per_piece', 80.00, 250.00],
            ['Durg', 'Bilaspur', 'per_piece', 65.00, 150.00, 'per_piece', 42.00, 100.00],
        ];

        foreach ($routeRates as [$orig, $dest, $vType, $vAmt, $vMin, $tType, $tAmt, $tMin]) {
            VendorRate::firstOrCreate(
                [
                    'vendor_id' => null,
                    'origin_city_id' => $cities[$orig]->id,
                    'destination_city_id' => $cities[$dest]->id,
                    'product_id' => null,
                    'unit_id' => null,
                ],
                [
                    'rate_type' => $vType,
                    'rate_amount' => $vAmt,
                    'minimum_charge' => $vMin,
                    'effective_from' => $effectiveFrom,
                    'status' => 'active',
                    'remarks' => "Standard vendor rate {$orig} to {$dest}",
                ]
            );

            TransporterRate::firstOrCreate(
                [
                    'transporter_id' => null,
                    'origin_city_id' => $cities[$orig]->id,
                    'destination_city_id' => $cities[$dest]->id,
                    'product_id' => null,
                    'unit_id' => null,
                ],
                [
                    'rate_type' => $tType,
                    'rate_amount' => $tAmt,
                    'minimum_charge' => $tMin,
                    'effective_from' => $effectiveFrom,
                    'status' => 'active',
                    'remarks' => "Standard transporter rate {$orig} to {$dest}",
                ]
            );
        }

        // Expense Categories
        $expCategories = [
            'Loading',
            'Unloading',
            'Labour',
            'Packaging',
            'Fuel',
            'Toll & Parking',
            'Other Operational Expenses',
        ];
        foreach ($expCategories as $ec) {
            ExpenseCategory::firstOrCreate(['name' => $ec], ['is_active' => true]);
        }

        TenantContext::reset();
    }
}
