<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Delivery;
use App\Models\Dispatch;
use App\Models\Product;
use App\Models\Transporter;
use App\Models\User;
use App\Models\Vendor;
use App\Services\BookingService;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RbacAndSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DispatchAndDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private User $dispatchStaff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RbacAndSettingsSeeder::class, MasterDataSeeder::class]);
        $this->dispatchStaff = User::where('email', 'dispatch@logisticserp.local')->firstOrFail();
    }

    public function test_partial_dispatch_excess_prevention_and_partial_full_delivery(): void
    {
        $vendor = Vendor::firstOrFail();
        $raipur = City::where('name', 'Raipur')->firstOrFail();
        $durg = City::where('name', 'Durg')->firstOrFail();
        $product = Product::firstOrFail();
        $transporters = Transporter::take(2)->get();

        $booking = app(BookingService::class)->createBooking([
            'booking_date' => now()->toDateString(),
            'vendor_id' => $vendor->id,
            'vendor_mobile' => $vendor->mobile,
            'pickup_city_id' => $raipur->id,
            'pickup_address' => 'Raipur Yard',
            'destinations' => [[
                'destination_city_id' => $durg->id,
                'destination_address' => 'Durg Market',
                'receiver_name' => 'Receiver',
                'receiver_mobile' => '9826100011',
                'items' => [['product_id' => $product->id, 'unit_id' => $product->unit_id, 'quantity' => 10]],
            ]],
        ], $this->dispatchStaff);

        $dest = $booking->destinations()->first();
        $bItem = $booking->items()->first();

        // Excess dispatch (11 > 10) must be rejected
        $this->actingAs($this->dispatchStaff)->post('/dispatches', [
            'booking_id' => $booking->id,
            'booking_destination_id' => $dest->id,
            'transporter_id' => $transporters[0]->id,
            'dispatch_date' => now()->toDateString(),
            'items' => [['booking_item_id' => $bItem->id, 'dispatched_quantity' => 11]],
        ])->assertSessionHasErrors('items.0.dispatched_quantity');

        // Partial dispatch 1: 6 units with Transporter 1
        $this->actingAs($this->dispatchStaff)->post('/dispatches', [
            'booking_id' => $booking->id,
            'booking_destination_id' => $dest->id,
            'transporter_id' => $transporters[0]->id,
            'dispatch_date' => now()->toDateString(),
            'items' => [['booking_item_id' => $bItem->id, 'dispatched_quantity' => 6]],
        ])->assertRedirect();

        $booking->refresh();
        $this->assertEquals('partially_dispatched', $booking->status);

        // Partial dispatch 2: remaining 4 units with Transporter 2
        $this->actingAs($this->dispatchStaff)->post('/dispatches', [
            'booking_id' => $booking->id,
            'booking_destination_id' => $dest->id,
            'transporter_id' => $transporters[1]->id,
            'dispatch_date' => now()->toDateString(),
            'items' => [['booking_item_id' => $bItem->id, 'dispatched_quantity' => 4]],
        ])->assertRedirect();

        $booking->refresh();
        $this->assertEquals('dispatched', $booking->status);

        $dispatch1 = Dispatch::where('transporter_id', $transporters[0]->id)->firstOrFail();
        $dItem1 = $dispatch1->items()->first();

        // Excess delivery (7 > 6) must be rejected
        $this->actingAs($this->dispatchStaff)->post('/deliveries', [
            'dispatch_id' => $dispatch1->id,
            'delivery_date' => now()->toDateString(),
            'receiver_name' => 'Receiver',
            'delivery_status' => 'delivered',
            'items' => [['dispatch_item_id' => $dItem1->id, 'delivered_quantity' => 7]],
        ])->assertSessionHasErrors('items.0.delivered_quantity');

        // Partial delivery: 4 of 6
        $this->actingAs($this->dispatchStaff)->post('/deliveries', [
            'dispatch_id' => $dispatch1->id,
            'delivery_date' => now()->toDateString(),
            'receiver_name' => 'Receiver',
            'delivery_status' => 'partially_delivered',
            'items' => [['dispatch_item_id' => $dItem1->id, 'delivered_quantity' => 4]],
        ])->assertRedirect();

        $dispatch1->refresh();
        $this->assertEquals('partially_delivered', $dispatch1->status);

        // Full delivery of dispatch 1 (remaining 2)
        $this->actingAs($this->dispatchStaff)->post('/deliveries', [
            'dispatch_id' => $dispatch1->id,
            'delivery_date' => now()->toDateString(),
            'receiver_name' => 'Receiver',
            'delivery_status' => 'delivered',
            'items' => [['dispatch_item_id' => $dItem1->id, 'delivered_quantity' => 2]],
        ])->assertRedirect();

        $dispatch1->refresh();
        $this->assertEquals('delivered', $dispatch1->status);

        // Failed delivery status on dispatch 2
        $dispatch2 = Dispatch::where('transporter_id', $transporters[1]->id)->firstOrFail();
        $dItem2 = $dispatch2->items()->first();
        $this->actingAs($this->dispatchStaff)->post('/deliveries', [
            'dispatch_id' => $dispatch2->id,
            'delivery_date' => now()->toDateString(),
            'receiver_name' => 'Receiver',
            'delivery_status' => 'failed_delivery',
            'items' => [['dispatch_item_id' => $dItem2->id, 'delivered_quantity' => 0]],
        ])->assertRedirect();

        $this->assertDatabaseHas('deliveries', [
            'dispatch_id' => $dispatch2->id,
            'delivery_status' => 'failed_delivery',
        ]);
    }
}
