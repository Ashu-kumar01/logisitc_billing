<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Dispatch;
use App\Models\Setting;
use App\Models\Transporter;
use App\Models\Vehicle;
use App\Services\AuditService;
use App\Services\DispatchService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DispatchController extends Controller
{
    public function __construct(private readonly DispatchService $dispatchService) {}

    public function index(Request $request): View
    {
        $query = Dispatch::with(['booking.vendor', 'destination.destinationCity', 'transporter', 'vehicle'])
            ->latest('dispatch_date')
            ->latest('id');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('dispatch_number', 'like', "%{$search}%")
                    ->orWhere('lr_number', 'like', "%{$search}%")
                    ->orWhereHas('booking', fn ($bq) => $bq->where('booking_number', 'like', "%{$search}%"));
            });
        }

        if ($transporterId = $request->query('transporter_id')) {
            $query->where('transporter_id', $transporterId);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return view('dispatches.index', [
            'dispatches' => $query->paginate(15)->withQueryString(),
            'transporters' => Transporter::active()->orderBy('transporter_name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $bookings = Booking::with(['vendor', 'destinations.destinationCity', 'destinations.items.product', 'destinations.items.unit'])
            ->whereNotIn('status', ['delivered', 'cancelled'])
            ->latest('booking_date')
            ->get()
            ->filter(function (Booking $b) {
                return $b->items->some(fn ($i) => bccomp((string) $i->quantity, (string) $i->dispatched_quantity, 3) > 0);
            });

        $selectedBooking = $request->query('booking_id')
            ? Booking::with(['vendor', 'destinations.destinationCity', 'destinations.items.product', 'destinations.items.unit'])->find($request->query('booking_id'))
            : $bookings->first();

        return view('dispatches.create', [
            'bookings' => $bookings,
            'selectedBooking' => $selectedBooking,
            'transporters' => Transporter::active()->orderBy('transporter_name')->get(),
            'vehicles' => Vehicle::with('transporter')->active()->orderBy('vehicle_number')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'booking_destination_id' => ['required', 'exists:booking_destinations,id'],
            'transporter_id' => ['required', 'exists:transporters,id'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'driver_name' => ['nullable', 'string', 'max:120'],
            'driver_mobile' => ['nullable', 'string', 'max:25'],
            'dispatch_date' => ['required', 'date'],
            'lr_number' => ['nullable', 'string', 'max:60'],
            'eway_bill_number' => ['nullable', 'string', 'max:60'],
            'actual_transport_cost' => ['nullable', 'numeric', 'min:0'],
            'loading_charges' => ['nullable', 'numeric', 'min:0'],
            'unloading_charges' => ['nullable', 'numeric', 'min:0'],
            'additional_charges' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.booking_item_id' => ['required', 'exists:booking_items,id'],
            'items.*.dispatched_quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.line_transport_cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $dispatch = $this->dispatchService->createDispatch($validated, Auth::user());

        return redirect()->route('dispatches.show', $dispatch)
            ->with('success', "Dispatch {$dispatch->dispatch_number} created successfully.");
    }

    public function show(Dispatch $dispatch): View
    {
        $dispatch->load([
            'booking.vendor',
            'booking.pickupCity',
            'destination.destinationCity',
            'transporter',
            'vehicle',
            'dispatchedBy',
            'items.bookingItem.product',
            'items.bookingItem.unit',
            'deliveries.items.dispatchItem.bookingItem.product',
            'transporterExpense.payments',
        ]);

        return view('dispatches.show', compact('dispatch'));
    }

    public function updateStatus(Request $request, Dispatch $dispatch): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:dispatched,in_transit,failed_delivery,returned'],
        ]);

        $old = $dispatch->status;
        $dispatch->update(['status' => $validated['status']]);
        AuditService::log('dispatch_status_updated', $dispatch, ['status' => $old], ['status' => $dispatch->status], "Updated dispatch {$dispatch->dispatch_number} status to {$dispatch->status}");

        return back()->with('success', 'Dispatch status updated.');
    }

    public function challanPdf(Dispatch $dispatch)
    {
        $dispatch->load([
            'booking.vendor',
            'booking.pickupCity',
            'destination.destinationCity',
            'transporter',
            'vehicle',
            'items.bookingItem.product',
            'items.bookingItem.unit',
        ]);

        $company = [
            'company_name' => Setting::getValue('company_name', 'Logistics & Transport ERP'),
            'company_address' => Setting::getValue('company_address', ''),
            'company_phone' => Setting::getValue('company_phone', ''),
        ];

        $pdf = Pdf::loadView('dispatches.challan_pdf', compact('dispatch', 'company'))->setPaper('a4', 'portrait');

        return $pdf->download("Challan-{$dispatch->dispatch_number}.pdf");
    }

    public function bookingDestinationsJson(Booking $booking): JsonResponse
    {
        $booking->load(['destinations.destinationCity', 'destinations.items.product', 'destinations.items.unit']);

        $destinations = $booking->destinations->map(function ($d) {
            return [
                'id' => $d->id,
                'city_name' => $d->destinationCity?->name,
                'receiver_name' => $d->receiver_name,
                'destination_address' => $d->destination_address,
                'items' => $d->items->map(function ($i) {
                    $remaining = bcsub((string) $i->quantity, (string) $i->dispatched_quantity, 3);

                    return [
                        'id' => $i->id,
                        'product_name' => $i->product?->product_name,
                        'unit_code' => $i->unit?->short_code,
                        'booked_quantity' => $i->quantity,
                        'dispatched_quantity' => $i->dispatched_quantity,
                        'remaining_quantity' => $remaining,
                        'estimated_transporter_cost' => $i->transporter_cost,
                    ];
                })->values(),
            ];
        })->values();

        return response()->json(['destinations' => $destinations]);
    }
}
