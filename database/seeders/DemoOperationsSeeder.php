<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\City;
use App\Models\Company;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\Transporter;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Vendor;
use App\Services\BookingService;
use App\Services\DeliveryService;
use App\Services\DispatchService;
use App\Services\PaymentService;
use App\Services\SequenceService;
use App\Services\TransporterPaymentService;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;

class DemoOperationsSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::where('company_code', 'CMP-0001')->first();
        if ($company) {
            TenantContext::setCompanyId($company->id);
        }

        if (Booking::count() >= 20) {
            TenantContext::reset();

            return;
        }

        $admin = User::where('email', 'admin@logisticserp.local')->first() ?? User::first();
        $bookingStaff = User::where('email', 'booking@logisticserp.local')->first() ?? $admin;
        $dispatchStaff = User::where('email', 'dispatch@logisticserp.local')->first() ?? $admin;
        $accountsStaff = User::where('email', 'accounts@logisticserp.local')->first() ?? $admin;

        $vendors = Vendor::orderBy('id')->get();
        $products = Product::orderBy('id')->get();
        $raipur = City::where('name', 'Raipur')->first();
        $destCities = City::whereIn('name', ['Durg', 'Bhilai', 'Bilaspur', 'Korba', 'Rajnandgaon', 'Raigarh', 'Dhamtari', 'Jagdalpur', 'Nagpur'])->get();
        $transporters = Transporter::with('vehicles')->get();
        $expCats = ExpenseCategory::all();

        $bookingService = app(BookingService::class);
        $paymentService = app(PaymentService::class);
        $dispatchService = app(DispatchService::class);
        $deliveryService = app(DeliveryService::class);
        $tpPaymentService = app(TransporterPaymentService::class);

        // Create 20 realistic bookings over the past 25 days (including multi-destination & multi-product!)
        for ($i = 1; $i <= 20; $i++) {
            $vendor = $vendors[($i - 1) % $vendors->count()];
            $bookingDate = now()->subDays(max(0, 20 - $i))->toDateString();

            $isMultiDest = ($i % 3 === 1); // 7 bookings have multiple destinations!
            $destCount = $isMultiDest ? 2 : 1;
            $destinationsPayload = [];

            for ($d = 0; $d < $destCount; $d++) {
                $destCity = $destCities[($i + $d) % $destCities->count()];
                $itemsPayload = [];
                $itemCount = ($i % 2 === 0 && $d === 0) ? 2 : 1;

                for ($p = 0; $p < $itemCount; $p++) {
                    $product = $products[($i + $d + $p) % $products->count()];
                    $qty = ($i % 4) + 3 + $p; // 3 to 7 units
                    $itemsPayload[] = [
                        'product_id' => $product->id,
                        'unit_id' => $product->unit_id,
                        'quantity' => $qty,
                        'description' => "Batch #{$i}-".($d + 1).'-'.($p + 1),
                    ];
                }

                $destinationsPayload[] = [
                    'destination_city_id' => $destCity->id,
                    'destination_address' => "Market Road, Sector ".($d + 1).", {$destCity->name}",
                    'receiver_name' => "Receiver {$destCity->name} #{$i}",
                    'receiver_mobile' => '98270'.str_pad((string) ($i * 10 + $d), 5, '0', STR_PAD_LEFT),
                    'items' => $itemsPayload,
                ];
            }

            $booking = $bookingService->createBooking([
                'booking_date' => $bookingDate,
                'vendor_id' => $vendor->id,
                'vendor_mobile' => $vendor->mobile,
                'pickup_city_id' => $raipur->id,
                'pickup_address' => $vendor->full_address ?: 'Raipur Central Hub',
                'expected_dispatch_date' => $bookingDate,
                'expected_delivery_date' => now()->subDays(max(0, 18 - $i))->toDateString(),
                'destinations' => $destinationsPayload,
                'notes' => $isMultiDest ? 'Multi-destination consolidated booking' : 'Standard route booking',
            ], $bookingStaff);

            // Payments: full on first 8, partial on next 6, unpaid on last 6
            if ($i <= 8) {
                $paymentService->recordPayment([
                    'vendor_id' => $vendor->id,
                    'booking_id' => $booking->id,
                    'transaction_type' => 'collection',
                    'amount' => $booking->total_vendor_amount,
                    'payment_date' => $bookingDate,
                    'payment_mode' => $i % 2 === 0 ? 'upi' : 'cash',
                    'transaction_reference' => $i % 2 === 0 ? "UPI-BK{$i}-".now()->format('His') : null,
                    'notes' => 'Full collection on booking',
                ], $accountsStaff);
            } elseif ($i <= 14) {
                $partial = bcmul((string) $booking->total_vendor_amount, '0.50', 2);
                $paymentService->recordPayment([
                    'vendor_id' => $vendor->id,
                    'booking_id' => $booking->id,
                    'transaction_type' => 'collection',
                    'amount' => $partial,
                    'payment_date' => $bookingDate,
                    'payment_mode' => 'bank_transfer',
                    'transaction_reference' => "NEFT-BK{$i}-".now()->format('His'),
                    'notes' => '50% advance collection',
                ], $accountsStaff);
            }

            // Dispatches for first 14 bookings (including partial dispatches on #11-#14)
            if ($i <= 14) {
                $booking->load('destinations.items');
                foreach ($booking->destinations as $dIdx => $dest) {
                    $transporter = $transporters[($i + $dIdx) % $transporters->count()];
                    $vehicle = $transporter->vehicles->first();
                    $dispatchItems = [];

                    foreach ($dest->items as $bItem) {
                        // Partial dispatch for bookings 11-14
                        $dispQty = ($i >= 11 && bccomp((string) $bItem->quantity, '2', 3) > 0)
                            ? bcsub((string) $bItem->quantity, '1', 3)
                            : (string) $bItem->quantity;

                        $dispatchItems[] = [
                            'booking_item_id' => $bItem->id,
                            'dispatched_quantity' => $dispQty,
                        ];
                    }

                    $dispatch = $dispatchService->createDispatch([
                        'booking_id' => $booking->id,
                        'booking_destination_id' => $dest->id,
                        'transporter_id' => $transporter->id,
                        'vehicle_id' => $vehicle?->id,
                        'driver_name' => $vehicle?->driver_name,
                        'driver_mobile' => $vehicle?->driver_mobile,
                        'dispatch_date' => $bookingDate,
                        'lr_number' => 'LR-2026-'.str_pad((string) ($i * 10 + $dIdx), 4, '0', STR_PAD_LEFT),
                        'loading_charges' => $i % 3 === 0 ? '20.00' : '0.00',
                        'items' => $dispatchItems,
                        'notes' => 'Dispatched via '.$transporter->transporter_name,
                    ], $dispatchStaff);

                    // Deliveries for bookings 1-10 (1-8 full, 9-10 partial)
                    if ($i <= 10) {
                        $deliveryItems = [];
                        foreach ($dispatch->items as $dItem) {
                            $delivQty = ($i >= 9 && bccomp((string) $dItem->dispatched_quantity, '2', 3) > 0)
                                ? bcsub((string) $dItem->dispatched_quantity, '1', 3)
                                : (string) $dItem->dispatched_quantity;

                            $deliveryItems[] = [
                                'dispatch_item_id' => $dItem->id,
                                'delivered_quantity' => $delivQty,
                            ];
                        }

                        $deliveryService->recordDelivery([
                            'dispatch_id' => $dispatch->id,
                            'delivery_date' => $bookingDate,
                            'receiver_name' => $dest->receiver_name,
                            'receiver_mobile' => $dest->receiver_mobile,
                            'delivery_status' => $i >= 9 ? 'partially_delivered' : 'delivered',
                            'items' => $deliveryItems,
                            'remarks' => $i >= 9 ? 'Partial delivery accepted' : 'Delivered in good condition',
                        ], $dispatchStaff);
                    }

                    // Pay transporter fully for bookings 1-6, partially for 7-9
                    if ($i <= 6 && $dispatch->transporterExpense) {
                        $tpPaymentService->recordPayment([
                            'transporter_id' => $transporter->id,
                            'transporter_expense_id' => $dispatch->transporterExpense->id,
                            'amount' => $dispatch->transporterExpense->total_amount,
                            'payment_date' => $bookingDate,
                            'payment_mode' => 'bank_transfer',
                            'transaction_reference' => "TP-NEFT-{$dispatch->id}",
                            'notes' => 'Settled dispatch freight bill',
                        ], $accountsStaff);
                    } elseif ($i <= 9 && $dispatch->transporterExpense) {
                        $half = bcmul((string) $dispatch->transporterExpense->total_amount, '0.50', 2);
                        if (bccomp($half, '0.00', 2) > 0) {
                            $tpPaymentService->recordPayment([
                                'transporter_id' => $transporter->id,
                                'transporter_expense_id' => $dispatch->transporterExpense->id,
                                'amount' => $half,
                                'payment_date' => $bookingDate,
                                'payment_mode' => 'upi',
                                'transaction_reference' => "TP-UPI-{$dispatch->id}",
                                'notes' => 'Part payment to transporter',
                            ], $accountsStaff);
                        }
                    }
                }
            }

            // Operational Expenses on odd bookings
            if ($i % 2 === 1) {
                $cat = $expCats[$i % $expCats->count()];
                $expAmt = (string) (15 + ($i * 2));
                $exp = Expense::create([
                    'expense_number' => SequenceService::next('expenses', 'expense_number', 'EXP-', 4),
                    'expense_category_id' => $cat->id,
                    'expense_date' => $bookingDate,
                    'amount' => $expAmt,
                    'booking_id' => $booking->id,
                    'payment_mode' => 'cash',
                    'description' => "{$cat->name} expense for {$booking->booking_number}",
                    'created_by' => $accountsStaff->id,
                ]);
                $booking->increment('allocated_expenses', (float) $expAmt);
            }
        }

        TenantContext::reset();
    }
}
