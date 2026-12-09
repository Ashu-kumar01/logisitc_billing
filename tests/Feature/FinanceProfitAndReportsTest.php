<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\Transporter;
use App\Models\User;
use App\Models\Vendor;
use App\Services\BookingService;
use App\Services\DispatchService;
use App\Services\ProfitLossService;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RbacAndSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FinanceProfitAndReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $accounts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RbacAndSettingsSeeder::class, MasterDataSeeder::class]);
        $this->admin = User::where('email', 'admin@logisticserp.local')->firstOrFail();
        $this->accounts = User::where('email', 'accounts@logisticserp.local')->firstOrFail();
    }

    public function test_vendor_collections_transporter_payments_expenses_profit_and_refunds(): void
    {
        $vendor = Vendor::where('opening_balance', 0)->firstOrFail();
        $raipur = City::where('name', 'Raipur')->firstOrFail();
        $durg = City::where('name', 'Durg')->firstOrFail();
        $product = Product::firstOrFail();
        $transporter = Transporter::firstOrFail();

        // 4 pcs Raipur -> Durg: Vendor = 160, Transporter = 100
        $booking = app(BookingService::class)->createBooking([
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
        ], $this->admin);

        // Dispatch all 4 pcs
        $dispatch = app(DispatchService::class)->createDispatch([
            'booking_id' => $booking->id,
            'booking_destination_id' => $booking->destinations()->first()->id,
            'transporter_id' => $transporter->id,
            'dispatch_date' => now()->toDateString(),
            'actual_transport_cost' => '100.00',
            'items' => [['booking_item_id' => $booking->items()->first()->id, 'dispatched_quantity' => 4]],
        ], $this->admin);

        // Record ₹10 operational expense allocated to booking
        $cat = ExpenseCategory::firstOrFail();
        $this->actingAs($this->accounts)->post('/expenses', [
            'expense_category_id' => $cat->id,
            'expense_date' => now()->toDateString(),
            'amount' => '10.00',
            'booking_id' => $booking->id,
            'payment_mode' => 'cash',
            'description' => 'Loading labour',
        ])->assertRedirect('/expenses');

        $booking->refresh();
        $this->assertEquals('60.00', $booking->gross_profit);
        $this->assertEquals('50.00', $booking->net_profit);

        // Partial vendor collection ₹100 + duplicate idempotency check
        $payKey = (string) Str::uuid();
        $this->actingAs($this->accounts)->post('/payments', [
            'vendor_id' => $vendor->id,
            'booking_id' => $booking->id,
            'transaction_type' => 'collection',
            'amount' => '100.00',
            'payment_date' => now()->toDateString(),
            'payment_mode' => 'upi',
            'transaction_reference' => 'UPI-12345',
            'idempotency_key' => $payKey,
        ])->assertRedirect();

        $this->actingAs($this->accounts)->post('/payments', [
            'vendor_id' => $vendor->id,
            'booking_id' => $booking->id,
            'transaction_type' => 'collection',
            'amount' => '100.00',
            'payment_date' => now()->toDateString(),
            'payment_mode' => 'upi',
            'transaction_reference' => 'UPI-12345',
            'idempotency_key' => $payKey,
        ])->assertSessionHasErrors('idempotency_key');

        $booking->refresh();
        $this->assertEquals('60.00', $booking->balance_amount);

        // Refund ₹20 to vendor -> balance becomes 80.00
        $this->actingAs($this->accounts)->post('/payments', [
            'vendor_id' => $vendor->id,
            'booking_id' => $booking->id,
            'transaction_type' => 'refund',
            'amount' => '20.00',
            'payment_date' => now()->toDateString(),
            'payment_mode' => 'cash',
        ])->assertRedirect();

        $booking->refresh();
        $this->assertEquals('80.00', $booking->balance_amount);

        // Pay transporter ₹60 out of ₹100
        $exp = $dispatch->transporterExpense;
        $this->actingAs($this->accounts)->post("/transporter-expenses/{$exp->id}/pay", [
            'amount' => '60.00',
            'payment_date' => now()->toDateString(),
            'payment_mode' => 'bank_transfer',
            'transaction_reference' => 'NEFT-TP-1',
        ])->assertRedirect();

        $exp->refresh();
        $this->assertEquals('40.00', $exp->balance_amount);
        $this->assertEquals('partial', $exp->status);

        // Verify ProfitLossService summary
        $pl = app(ProfitLossService::class)->summary();
        $this->assertEquals('160.00', $pl['booked_revenue']);
        $this->assertEquals('100.00', $pl['transportation_cost']);
        $this->assertEquals('10.00', $pl['operational_expenses']);
        $this->assertEquals('60.00', $pl['gross_profit']);
        $this->assertEquals('50.00', $pl['net_profit']);
    }

    public function test_booking_cancellation_reverses_ledger_and_pdf_excel_exports_work(): void
    {
        $vendor = Vendor::where('opening_balance', 0)->firstOrFail();
        $raipur = City::where('name', 'Raipur')->firstOrFail();
        $durg = City::where('name', 'Durg')->firstOrFail();
        $product = Product::firstOrFail();

        $booking = app(BookingService::class)->createBooking([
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
        ], $this->admin);

        // Receipt PDF works
        $receipt = $booking->receipts()->firstOrFail();
        $pdfRes = $this->actingAs($this->admin)->get("/receipts/{$receipt->id}/pdf");
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        // Cancel booking
        $this->actingAs($this->admin)->post("/bookings/{$booking->id}/cancel", [
            'cancellation_reason' => 'Vendor postponed shipment',
        ])->assertRedirect("/bookings/{$booking->id}");

        $booking->refresh();
        $this->assertEquals('cancelled', $booking->status);
        $this->assertEquals('0.00', $vendor->fresh()->outstanding_balance);

        // Reports & Exports (PDF + Excel .xlsx)
        $this->actingAs($this->admin)->get('/reports?report_type=cancelled_booking')
            ->assertOk()
            ->assertSee($booking->booking_number);

        $repPdf = $this->actingAs($this->admin)->get('/reports/pdf?report_type=profit_loss');
        $repPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $repPdf->headers->get('content-type'));

        $repExcel = $this->actingAs($this->admin)->get('/reports/excel?report_type=booking');
        $repExcel->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $repExcel->headers->get('content-type'));
    }
}
