<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\Dispatch;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokeAndRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_core_erp_pages_and_apis_render_cleanly_with_demo_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@logisticserp.local')->firstOrFail();

        $routes = [
            '/',
            '/dashboard',
            '/bookings',
            '/bookings/create',
            '/receipts',
            '/dispatches',
            '/dispatches/create',
            '/deliveries',
            '/deliveries/create',
            '/payments',
            '/payments/create',
            '/transporter-expenses',
            '/expenses',
            '/expenses/create',
            '/ledgers/vendors',
            '/ledgers/transporters',
            '/vendors',
            '/vendors/create',
            '/products',
            '/products/create',
            '/locations',
            '/locations/create',
            '/transporters',
            '/transporters/create',
            '/vehicles',
            '/vehicles/create',
            '/vendor-rates',
            '/vendor-rates/create',
            '/transporter-rates',
            '/transporter-rates/create',
            '/profit-loss',
            '/reports',
            '/users',
            '/users/create',
            '/roles',
            '/settings',
            '/audit-logs',
        ];

        foreach ($routes as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }

        // Detail pages & PDFs
        $booking = Booking::firstOrFail();
        $receipt = $booking->receipts()->firstOrFail();
        $dispatch = Dispatch::firstOrFail();

        $this->actingAs($admin)->get("/bookings/{$booking->id}")->assertOk();
        $this->actingAs($admin)->get("/receipts/{$receipt->id}")->assertOk();
        $this->get("/share/receipt/{$receipt->share_token}")->assertOk();
        $this->actingAs($admin)->get("/dispatches/{$dispatch->id}")->assertOk();
        $this->actingAs($admin)->get("/dispatches/{$dispatch->id}/challan")->assertOk();

        // Rate Calculation JSON API
        $raipur = City::where('name', 'Raipur')->firstOrFail();
        $durg = City::where('name', 'Durg')->firstOrFail();
        $product = Product::firstOrFail();
        $vendor = Vendor::firstOrFail();

        $this->actingAs($admin)->getJson('/api/rates/calculate?'.http_build_query([
            'origin_city_id' => $raipur->id,
            'destination_city_id' => $durg->id,
            'product_id' => $product->id,
            'unit_id' => $product->unit_id,
            'quantity' => 4,
            'vendor_id' => $vendor->id,
        ]))->assertOk()
            ->assertJsonPath('vendor_rate.calculated_charge', '160.00')
            ->assertJsonPath('transporter_rate.calculated_cost', '100.00');

        // Report filters across all 13 report types
        $reportTypes = [
            'booking', 'vendor', 'product', 'city', 'route',
            'dispatch', 'delivery', 'vendor_collection',
            'transporter_payment', 'expense', 'profit_loss',
            'outstanding', 'cancelled_booking',
        ];
        foreach ($reportTypes as $rt) {
            $this->actingAs($admin)
                ->get("/reports?report_type={$rt}&from_date=".now()->subMonth()->toDateString().'&to_date='.now()->toDateString()."&vendor_id={$vendor->id}&destination_city_id={$durg->id}")
                ->assertOk();
        }
    }
}
