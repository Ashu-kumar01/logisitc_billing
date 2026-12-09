<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Product;
use App\Models\State;
use App\Models\User;
use App\Models\Vendor;
use App\Services\BookingService;
use App\Services\VendorStatementService;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RbacAndSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RbacAndSettingsSeeder::class, MasterDataSeeder::class]);
        $this->admin = User::where('email', 'admin@logisticserp.local')->firstOrFail();
    }

    public function test_can_create_update_and_search_vendor(): void
    {
        $city = City::firstOrFail();
        $state = State::firstOrFail();

        $res = $this->actingAs($this->admin)->post('/vendors', [
            'vendor_code' => 'VND-9001',
            'vendor_name' => 'Alpha Freight Client',
            'contact_person' => 'Rohan Sharma',
            'mobile' => '9826199999',
            'state_id' => $state->id,
            'city_id' => $city->id,
            'opening_balance' => '0',
            'opening_balance_type' => 'debit',
            'payment_terms' => '7 Days',
            'status' => 'active',
        ]);

        $vendor = Vendor::where('vendor_code', 'VND-9001')->firstOrFail();
        $res->assertRedirect("/vendors/{$vendor->id}");

        $this->actingAs($this->admin)->put("/vendors/{$vendor->id}", [
            'vendor_code' => 'VND-9001',
            'vendor_name' => 'Alpha Freight Client Updated',
            'mobile' => '9826199999',
            'opening_balance_type' => 'debit',
            'payment_terms' => '15 Days',
            'status' => 'active',
        ])->assertRedirect("/vendors/{$vendor->id}");

        $this->assertDatabaseHas('vendors', [
            'id' => $vendor->id,
            'vendor_name' => 'Alpha Freight Client Updated',
        ]);

        $this->actingAs($this->admin)->get('/vendors?search=Alpha+Freight')
            ->assertOk()
            ->assertSee('Alpha Freight Client Updated');
    }

    public function test_vendor_validation_fails_without_required_fields(): void
    {
        $this->actingAs($this->admin)->post('/vendors', [
            'vendor_name' => '',
            'mobile' => '',
        ])->assertSessionHasErrors(['vendor_name', 'mobile']);
    }

    public function test_particular_vendor_date_range_pdf_statement_shows_filtered_list(): void
    {
        $vendor = Vendor::firstOrFail();
        $raipur = City::where('name', 'Raipur')->firstOrFail();
        $durg = City::where('name', 'Durg')->firstOrFail();
        $product = Product::firstOrFail();
        $bookingService = app(BookingService::class);

        $oldDate = now()->subDays(25)->toDateString();
        $inRangeDate = now()->subDays(5)->toDateString();
        $fromDate = now()->subDays(10)->toDateString();
        $toDate = now()->toDateString();

        $oldBooking = $bookingService->createBooking([
            'booking_date' => $oldDate,
            'vendor_id' => $vendor->id,
            'vendor_mobile' => $vendor->mobile,
            'pickup_city_id' => $raipur->id,
            'pickup_address' => 'Raipur Yard',
            'destinations' => [[
                'destination_city_id' => $durg->id,
                'destination_address' => 'Durg',
                'receiver_name' => 'Old R',
                'receiver_mobile' => '9826100001',
                'items' => [['product_id' => $product->id, 'unit_id' => $product->unit_id, 'quantity' => 2]],
            ]],
        ], $this->admin);

        $inRangeBooking = $bookingService->createBooking([
            'booking_date' => $inRangeDate,
            'vendor_id' => $vendor->id,
            'vendor_mobile' => $vendor->mobile,
            'pickup_city_id' => $raipur->id,
            'pickup_address' => 'Raipur Yard',
            'destinations' => [[
                'destination_city_id' => $durg->id,
                'destination_address' => 'Durg',
                'receiver_name' => 'Feb R',
                'receiver_mobile' => '9826100002',
                'items' => [['product_id' => $product->id, 'unit_id' => $product->unit_id, 'quantity' => 4]],
            ]],
        ], $this->admin);

        // Verify date filtering in VendorStatementService
        $data = app(VendorStatementService::class)->buildData($vendor, $fromDate, $toDate);
        $this->assertTrue($data['bookings']->contains('id', $inRangeBooking->id));
        $this->assertFalse($data['bookings']->contains('id', $oldBooking->id));
        $this->assertEquals('160.00', $data['summary']['total_billed']);

        // Inline view PDF (application/pdf)
        $inlineRes = $this->actingAs($this->admin)->get("/vendors/{$vendor->id}/statement-pdf?from_date={$fromDate}&to_date={$toDate}");
        $inlineRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $inlineRes->headers->get('content-type'));

        // Download PDF
        $dlRes = $this->actingAs($this->admin)->get("/vendors/{$vendor->id}/statement-pdf?from_date={$fromDate}&to_date={$toDate}&download=1");
        $dlRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $dlRes->headers->get('content-type'));

        // Reports PDF export for single vendor
        $repRes = $this->actingAs($this->admin)->get("/reports/pdf?report_type=vendor&vendor_id={$vendor->id}&from_date={$fromDate}&to_date={$toDate}&stream=1");
        $repRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $repRes->headers->get('content-type'));

        // Invalid date range rejected
        $this->actingAs($this->admin)->get("/vendors/{$vendor->id}/statement-pdf?from_date={$toDate}&to_date={$fromDate}")
            ->assertSessionHasErrors('to_date');
    }
}
