<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\City;
use App\Models\Location;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\Vendor;
use App\Services\AuditService;
use App\Services\BookingService;
use App\Services\RateCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly RateCalculationService $rateCalculator,
    ) {}

    public function index(Request $request): View
    {
        $query = Booking::with(['vendor', 'pickupCity', 'destinations.destinationCity', 'bookingStaff'])
            ->latest('booking_date')
            ->latest('id');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('booking_number', 'like', "%{$search}%")
                    ->orWhere('vendor_mobile', 'like', "%{$search}%")
                    ->orWhereHas('vendor', fn ($vq) => $vq->where('vendor_name', 'like', "%{$search}%"));
            });
        }

        if ($vendorId = $request->query('vendor_id')) {
            $query->where('vendor_id', $vendorId);
        }

        if ($cityId = $request->query('destination_city_id')) {
            $query->whereHas('destinations', fn ($dq) => $dq->where('destination_city_id', $cityId));
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($from = $request->query('from_date')) {
            $query->whereDate('booking_date', '>=', $from);
        }

        if ($to = $request->query('to_date')) {
            $query->whereDate('booking_date', '<=', $to);
        }

        return view('bookings.index', [
            'bookings' => $query->paginate(15)->withQueryString(),
            'vendors' => Vendor::active()->orderBy('vendor_name')->get(),
            'cities' => City::active()->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('bookings.create', [
            'vendors' => Vendor::with('city')->active()->orderBy('vendor_name')->get(),
            'cities' => City::with('state')->active()->orderBy('name')->get(),
            'locations' => Location::with('city')->active()->orderBy('location_name')->get(),
            'products' => Product::with('unit')->active()->orderBy('product_name')->get(),
            'units' => Unit::active()->orderBy('name')->get(),
            'selectedVendorId' => $request->query('vendor_id'),
            'idempotencyKey' => (string) Str::uuid(),
            'canOverrideRate' => Auth::user()->hasPermission('bookings.override_rate'),
            'gstEnabled' => Setting::getValue('gst_enabled', '0') === '1',
            'gstRate' => Setting::getValue('gst_rate', '0'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_date' => ['required', 'date'],
            'vendor_id' => ['required', 'exists:vendors,id'],
            'vendor_mobile' => ['required', 'string', 'max:25'],
            'pickup_city_id' => ['required', 'exists:cities,id'],
            'pickup_location_id' => ['nullable', 'exists:locations,id'],
            'pickup_address' => ['required', 'string', 'max:1000'],
            'expected_dispatch_date' => ['nullable', 'date', 'after_or_equal:booking_date'],
            'expected_delivery_date' => ['nullable', 'date', 'after_or_equal:booking_date'],
            'notes' => ['nullable', 'string', 'max:1500'],
            'is_draft' => ['nullable', 'boolean'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'initial_payment_amount' => ['nullable', 'numeric', 'min:0'],
            'initial_payment_mode' => ['nullable', 'in:cash,upi,bank_transfer,cheque,other'],
            'initial_payment_reference' => ['nullable', 'string', 'max:100'],

            'destinations' => ['required', 'array', 'min:1'],
            'destinations.*.destination_city_id' => ['required', 'exists:cities,id'],
            'destinations.*.destination_location_id' => ['nullable', 'exists:locations,id'],
            'destinations.*.destination_address' => ['required', 'string', 'max:1000'],
            'destinations.*.receiver_name' => ['required', 'string', 'max:120'],
            'destinations.*.receiver_mobile' => ['required', 'string', 'max:25'],
            'destinations.*.expected_delivery_date' => ['nullable', 'date'],
            'destinations.*.notes' => ['nullable', 'string', 'max:500'],

            'destinations.*.items' => ['required', 'array', 'min:1'],
            'destinations.*.items.*.product_id' => ['required', 'exists:products,id'],
            'destinations.*.items.*.unit_id' => ['required', 'exists:units,id'],
            'destinations.*.items.*.description' => ['nullable', 'string', 'max:255'],
            'destinations.*.items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'destinations.*.items.*.is_vendor_rate_overridden' => ['nullable', 'boolean'],
            'destinations.*.items.*.vendor_rate_type' => ['nullable', 'in:per_piece,per_kg,per_ton,per_bag,per_box,per_trip,fixed'],
            'destinations.*.items.*.vendor_rate_amount' => ['nullable', 'numeric', 'min:0'],
            'destinations.*.items.*.vendor_minimum_charge' => ['nullable', 'numeric', 'min:0'],
            'destinations.*.items.*.is_transporter_rate_overridden' => ['nullable', 'boolean'],
            'destinations.*.items.*.transporter_rate_type' => ['nullable', 'in:per_piece,per_kg,per_ton,per_bag,per_box,per_trip,fixed'],
            'destinations.*.items.*.transporter_rate_amount' => ['nullable', 'numeric', 'min:0'],
            'destinations.*.items.*.transporter_minimum_charge' => ['nullable', 'numeric', 'min:0'],
            'destinations.*.items.*.override_reason' => ['nullable', 'string', 'max:500'],

            'charges' => ['nullable', 'array'],
            'charges.*.charge_type' => ['nullable', 'string', 'max:50'],
            'charges.*.description' => ['nullable', 'string', 'max:255'],
            'charges.*.amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $booking = $this->bookingService->createBooking($validated, Auth::user());

        $msg = $booking->is_draft
            ? "Draft booking {$booking->booking_number} saved."
            : "Booking {$booking->booking_number} created successfully.";

        return redirect()->route('bookings.show', $booking)->with('success', $msg);
    }

    public function confirmDraft(Booking $booking): RedirectResponse
    {
        $this->bookingService->confirmDraft($booking, Auth::user());

        return redirect()->route('bookings.show', $booking)->with('success', "Booking {$booking->booking_number} confirmed and posted to ledger.");
    }

    public function show(Booking $booking): View
    {
        $booking->load([
            'vendor',
            'pickupCity',
            'pickupLocation',
            'bookingStaff',
            'cancelledByUser',
            'destinations.destinationCity',
            'destinations.items.product',
            'destinations.items.unit',
            'charges',
            'payments.receivedBy',
            'dispatches.transporter',
            'dispatches.vehicle',
            'dispatches.items.bookingItem.product',
            'dispatches.deliveries',
            'expenses.category',
            'receipts',
            'invoices',
        ]);

        $gstEnabled = Setting::getValue('gst_enabled', '0') === '1'
            && ! empty(Setting::getValue('company_gstin', ''));

        return view('bookings.show', compact('booking', 'gstEnabled'));
    }

    public function edit(Booking $booking): View
    {
        if ($booking->status === 'cancelled') {
            return redirect()->route('bookings.show', $booking)->with('error', 'Cancelled bookings cannot be edited.');
        }

        $booking->load('vendor', 'pickupCity', 'destinations.destinationCity');

        return view('bookings.edit', [
            'booking' => $booking,
            'locations' => Location::with('city')->active()->orderBy('location_name')->get(),
        ]);
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status === 'cancelled') {
            return back()->with('error', 'Cancelled bookings cannot be edited.');
        }

        $validated = $request->validate([
            'pickup_address' => ['required', 'string', 'max:1000'],
            'expected_dispatch_date' => ['nullable', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'status' => ['required', 'in:booked,received,ready_for_dispatch'],
            'notes' => ['nullable', 'string', 'max:1500'],
        ]);

        $old = $booking->only(['pickup_address', 'expected_dispatch_date', 'expected_delivery_date', 'status', 'notes']);
        $booking->update($validated);
        AuditService::log('booking_updated', $booking, $old, $validated, "Updated booking {$booking->booking_number} metadata");

        return redirect()->route('bookings.show', $booking)->with('success', 'Booking details updated.');
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $this->bookingService->cancelBooking($booking, $validated['cancellation_reason'], Auth::user());

        return redirect()->route('bookings.show', $booking)->with('success', "Booking {$booking->booking_number} cancelled and ledger adjusted.");
    }

    public function calculateRate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'origin_city_id' => ['required', 'integer', 'exists:cities,id'],
            'destination_city_id' => ['required', 'integer', 'exists:cities,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'booking_date' => ['nullable', 'date'],
        ]);

        $result = $this->rateCalculator->calculateLine(
            (int) $validated['origin_city_id'],
            (int) $validated['destination_city_id'],
            (int) $validated['product_id'],
            (int) $validated['unit_id'],
            (string) $validated['quantity'],
            $validated['vendor_id'] ?? null,
            null,
            $validated['booking_date'] ?? null
        );

        return response()->json($result);
    }
}
