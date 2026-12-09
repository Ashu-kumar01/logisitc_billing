<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorRate;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RbacAndSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingAndRateEngineTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private User $bookingStaff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RbacAndSettingsSeeder::class, MasterDataSeeder::class]);
        $this->manager = User::where('email', 'manager@logisticserp.local')->firstOrFail();
        $this->bookingStaff = User::where('email', 'booking@logisticserp.local')->firstOrFail();
    }

    public function test_single_product_booking_calculates_vendor_transporter_and_profit_accurately(): void
    {
        $vendor = Vendor::firstOrFail();
        $raipur = City::where('name', 'Raipur')->firstOrFail();
        $durg = City::where('name', 'Durg')->firstOrFail();
        $product = Product::firstOrFail();

        // Raipur -> Durg: Vendor ₹40/pc, Transporter ₹25/pc
        // 4 pieces => Vendor = 160.00, Transporter = 100.00, Gross Profit = 60.00
        $res = $this->actingAs($this->bookingStaff)->post('/bookings', [
            'booking_date' => now()->toDateString(),
            'vendor_id' => $vendor->id,
            'vendor_mobile' => $vendor->mobile,
            'pickup_city_id' => $raipur->id,
            'pickup_address' => 'Raipur Yard',
            'idempotency_key' => (string) Str::uuid(),
            'destinations' => [
                [
                    'destination_city_id' => $durg->id,
                    'destination_address' => 'Durg Market',
                    'receiver_name' => 'Durg Receiver',
                    'receiver_mobile' => '9826100099',
                    'items' => [
                        [
                            'product_id' => $product->id,
                            'unit_id' => $product->unit_id,
                            'quantity' => 4,
                        ],
                    ],
                ],
            ],
        ]);

        $booking = Booking::latest('id')->firstOrFail();
        $res->assertRedirect("/bookings/{$booking->id}");

        $this->assertEquals('160.00', $booking->total_vendor_amount);
        $this->assertEquals('100.00', $booking->estimated_transporter_cost);
        $this->assertEquals('60.00', $booking->gross_profit);
    }

    public function test_multi_destination_and_multi_product_with_fixed_and_minimum_rates(): void
    {
        $vendor = Vendor::firstOrFail();
        $raipur = City::where('name', 'Raipur')->firstOrFail();
        $durg = City::where('name', 'Durg')->firstOrFail();
        $bhilai = City::where('name', 'Bhilai')->firstOrFail();
        $bilaspur = City::where('name', 'Bilaspur')->firstOrFail();
        $products = Product::take(3)->get();

        // Durg: 4 pcs * 40 = 160 (transp 4*25=100)
        // Bhilai: 3 pcs * 35 = 105 (transp fixed 100 per trip!)
        // Bilaspur: 2 pcs * 55 = 110 -> Min Charge 150 applies! (transp 2*35=70 -> Min 100 applies!)
        $this->actingAs($this->bookingStaff)->post('/bookings', [
            'booking_date' => now()->toDateString(),
            'vendor_id' => $vendor->id,
            'vendor_mobile' => $vendor->mobile,
            'pickup_city_id' => $raipur->id,
            'pickup_address' => 'Raipur Yard',
            'destinations' => [
                [
                    'destination_city_id' => $durg->id,
                    'destination_address' => 'Durg',
                    'receiver_name' => 'R1',
                    'receiver_mobile' => '9999900001',
                    'items' => [
                        ['product_id' => $products[0]->id, 'unit_id' => $products[0]->unit_id, 'quantity' => 4],
                    ],
                ],
                [
                    'destination_city_id' => $bhilai->id,
                    'destination_address' => 'Bhilai',
                    'receiver_name' => 'R2',
                    'receiver_mobile' => '9999900002',
                    'items' => [
                        ['product_id' => $products[1]->id, 'unit_id' => $products[1]->unit_id, 'quantity' => 3],
                    ],
                ],
                [
                    'destination_city_id' => $bilaspur->id,
                    'destination_address' => 'Bilaspur',
                    'receiver_name' => 'R3',
                    'receiver_mobile' => '9999900003',
                    'items' => [
                        ['product_id' => $products[2]->id, 'unit_id' => $products[2]->unit_id, 'quantity' => 2],
                    ],
                ],
            ],
        ])->assertRedirect();

        $booking = Booking::with('destinations')->latest('id')->firstOrFail();
        $this->assertCount(3, $booking->destinations);
        // 160 + 105 + 150 = 415.00
        $this->assertEquals('415.00', $booking->total_vendor_amount);
        // 100 + 100 + 100 = 300.00
        $this->assertEquals('300.00', $booking->estimated_transporter_cost);
    }

    public function test_historical_rate_snapshot_preserved_when_master_rate_changes(): void
    {
        $vendor = Vendor::firstOrFail();
        $raipur = City::where('name', 'Raipur')->firstOrFail();
        $durg = City::where('name', 'Durg')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($this->bookingStaff)->post('/bookings', [
            'booking_date' => now()->toDateString(),
            'vendor_id' => $vendor->id,
            'vendor_mobile' => $vendor->mobile,
            'pickup_city_id' => $raipur->id,
            'pickup_address' => 'Raipur Yard',
            'destinations' => [[
                'destination_city_id' => $durg->id,
                'destination_address' => 'Durg',
                'receiver_name' => 'R1',
                'receiver_mobile' => '9826100011',
                'items' => [['product_id' => $product->id, 'unit_id' => $product->unit_id, 'quantity' => 4]],
            ]],
        ]);

        $booking = Booking::latest('id')->firstOrFail();
        $this->assertEquals('160.00', $booking->total_vendor_amount);

        // Update VendorRate in master from 40 to 90
        VendorRate::where('origin_city_id', $raipur->id)
            ->where('destination_city_id', $durg->id)
            ->update(['rate_amount' => 90.00]);

        $booking->refresh();
        $this->assertEquals('160.00', $booking->total_vendor_amount);
        $this->assertEquals('40.00', $booking->items()->first()->vendor_rate_amount);
    }

    public function test_missing_rate_requires_authorized_override_and_reason_and_prevents_duplicate_booking(): void
    {
        $vendor = Vendor::firstOrFail();
        $korba = City::where('name', 'Korba')->firstOrFail();
        $nagpur = City::where('name', 'Nagpur')->firstOrFail(); // No rate seeded for Korba -> Nagpur
        $product = Product::firstOrFail();

        // Unauthorized booking staff cannot override missing rate
        $this->actingAs($this->bookingStaff)->post('/bookings', [
            'booking_date' => now()->toDateString(),
            'vendor_id' => $vendor->id,
            'vendor_mobile' => $vendor->mobile,
            'pickup_city_id' => $korba->id,
            'pickup_address' => 'Korba Yard',
            'destinations' => [[
                'destination_city_id' => $nagpur->id,
                'destination_address' => 'Nagpur',
                'receiver_name' => 'R1',
                'receiver_mobile' => '9826100011',
                'items' => [[
                    'product_id' => $product->id,
                    'unit_id' => $product->unit_id,
                    'quantity' => 5,
                    'vendor_rate_type' => 'per_piece',
                    'vendor_rate_amount' => 100,
                    'transporter_rate_type' => 'per_piece',
                    'transporter_rate_amount' => 70,
                    'override_reason' => 'Special route',
                ]],
            ]],
        ])->assertSessionHasErrors();

        $idemKey = (string) Str::uuid();
        // Manager can override with reason
        $this->actingAs($this->manager)->post('/bookings', [
            'booking_date' => now()->toDateString(),
            'vendor_id' => $vendor->id,
            'vendor_mobile' => $vendor->mobile,
            'pickup_city_id' => $korba->id,
            'pickup_address' => 'Korba Yard',
            'idempotency_key' => $idemKey,
            'destinations' => [[
                'destination_city_id' => $nagpur->id,
                'destination_address' => 'Nagpur',
                'receiver_name' => 'R1',
                'receiver_mobile' => '9826100011',
                'items' => [[
                    'product_id' => $product->id,
                    'unit_id' => $product->unit_id,
                    'quantity' => 5,
                    'is_vendor_rate_overridden' => 1,
                    'vendor_rate_type' => 'per_piece',
                    'vendor_rate_amount' => 100,
                    'is_transporter_rate_overridden' => 1,
                    'transporter_rate_type' => 'per_piece',
                    'transporter_rate_amount' => 70,
                    'override_reason' => 'Approved special route quote',
                ]],
            ]],
        ])->assertRedirect();

        // Duplicate submission with same idempotency_key is rejected
        $this->actingAs($this->manager)->post('/bookings', [
            'booking_date' => now()->toDateString(),
            'vendor_id' => $vendor->id,
            'vendor_mobile' => $vendor->mobile,
            'pickup_city_id' => $korba->id,
            'pickup_address' => 'Korba Yard',
            'idempotency_key' => $idemKey,
            'destinations' => [[
                'destination_city_id' => $nagpur->id,
                'destination_address' => 'Nagpur',
                'receiver_name' => 'R1',
                'receiver_mobile' => '9826100011',
                'items' => [[
                    'product_id' => $product->id,
                    'unit_id' => $product->unit_id,
                    'quantity' => 5,
                    'is_vendor_rate_overridden' => 1,
                    'vendor_rate_type' => 'per_piece',
                    'vendor_rate_amount' => 100,
                    'is_transporter_rate_overridden' => 1,
                    'transporter_rate_type' => 'per_piece',
                    'transporter_rate_amount' => 70,
                    'override_reason' => 'Approved special route quote',
                ]],
            ]],
        ])->assertSessionHasErrors('idempotency_key');
    }
}
