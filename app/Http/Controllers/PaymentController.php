<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Vendor;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService) {}

    public function index(Request $request): View
    {
        $query = BookingPayment::with(['vendor', 'booking', 'receivedBy', 'receipt'])
            ->latest('payment_date')
            ->latest('id');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('receipt_number', 'like', "%{$search}%")
                    ->orWhere('transaction_reference', 'like', "%{$search}%")
                    ->orWhereHas('vendor', fn ($vq) => $vq->where('vendor_name', 'like', "%{$search}%"));
            });
        }

        if ($vendorId = $request->query('vendor_id')) {
            $query->where('vendor_id', $vendorId);
        }

        if ($type = $request->query('transaction_type')) {
            $query->where('transaction_type', $type);
        }

        if ($mode = $request->query('payment_mode')) {
            $query->where('payment_mode', $mode);
        }

        return view('payments.index', [
            'payments' => $query->paginate(15)->withQueryString(),
            'vendors' => Vendor::active()->orderBy('vendor_name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $selectedVendorId = $request->query('vendor_id');
        $selectedBookingId = $request->query('booking_id');

        $bookings = Booking::with('vendor')
            ->when($selectedVendorId, fn ($q) => $q->where('vendor_id', $selectedVendorId))
            ->where('status', '!=', 'cancelled')
            ->latest('booking_date')
            ->get();

        return view('payments.create', [
            'vendors' => Vendor::active()->orderBy('vendor_name')->get(),
            'bookings' => $bookings,
            'selectedVendorId' => $selectedVendorId,
            'selectedBookingId' => $selectedBookingId,
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vendor_id' => ['required', 'exists:vendors,id'],
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'transaction_type' => ['required', 'in:collection,advance,refund,adjustment'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'payment_mode' => ['required', 'in:cash,upi,bank_transfer,cheque,other'],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = $this->paymentService->recordPayment($validated, Auth::user());

        return redirect()->route('payments.show', $payment)
            ->with('success', "Payment receipt {$payment->receipt_number} recorded successfully.");
    }

    public function show(BookingPayment $payment): View
    {
        $payment->load(['vendor', 'booking', 'receivedBy', 'receipt']);

        return view('payments.show', compact('payment'));
    }

    public function vendorBookingsJson(Vendor $vendor): JsonResponse
    {
        $bookings = $vendor->bookings()
            ->where('status', '!=', 'cancelled')
            ->latest('booking_date')
            ->get(['id', 'booking_number', 'booking_date', 'total_vendor_amount', 'paid_amount', 'balance_amount']);

        return response()->json(['bookings' => $bookings]);
    }
}
