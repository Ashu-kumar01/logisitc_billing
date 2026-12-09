<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\Dispatch;
use App\Services\DeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    public function __construct(private readonly DeliveryService $deliveryService) {}

    public function index(Request $request): View
    {
        $query = Delivery::with(['dispatch.booking.vendor', 'dispatch.destination.destinationCity', 'recordedBy'])
            ->latest('delivery_date')
            ->latest('id');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('delivery_number', 'like', "%{$search}%")
                    ->orWhere('receiver_name', 'like', "%{$search}%")
                    ->orWhereHas('dispatch', fn ($dq) => $dq->where('dispatch_number', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->query('delivery_status')) {
            $query->where('delivery_status', $status);
        }

        return view('deliveries.index', [
            'deliveries' => $query->paginate(15)->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        $dispatches = Dispatch::with(['booking.vendor', 'destination.destinationCity', 'items.bookingItem.product', 'items.bookingItem.unit'])
            ->whereNotIn('status', ['delivered', 'cancelled'])
            ->latest('dispatch_date')
            ->get();

        $selectedDispatch = $request->query('dispatch_id')
            ? Dispatch::with(['booking.vendor', 'destination.destinationCity', 'items.bookingItem.product', 'items.bookingItem.unit'])->find($request->query('dispatch_id'))
            : $dispatches->first();

        return view('deliveries.create', compact('dispatches', 'selectedDispatch'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'dispatch_id' => ['required', 'exists:dispatches,id'],
            'delivery_date' => ['required', 'date'],
            'receiver_name' => ['required', 'string', 'max:120'],
            'receiver_mobile' => ['nullable', 'string', 'max:25'],
            'delivery_status' => ['required', 'in:in_transit,partially_delivered,delivered,failed_delivery,returned'],
            'pod_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'signature_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.dispatch_item_id' => ['required', 'exists:dispatch_items,id'],
            'items.*.delivered_quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.damaged_quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.returned_quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        if ($request->hasFile('pod_file')) {
            $validated['pod_path'] = $request->file('pod_file')->store('pod', 'public');
        }
        if ($request->hasFile('signature_file')) {
            $validated['signature_path'] = $request->file('signature_file')->store('signatures', 'public');
        }

        $delivery = $this->deliveryService->recordDelivery($validated, Auth::user());

        return redirect()->route('deliveries.show', $delivery)
            ->with('success', "Delivery {$delivery->delivery_number} recorded successfully.");
    }

    public function show(Delivery $delivery): View
    {
        $delivery->load([
            'dispatch.booking.vendor',
            'dispatch.destination.destinationCity',
            'dispatch.transporter',
            'recordedBy',
            'items.dispatchItem.bookingItem.product',
            'items.dispatchItem.bookingItem.unit',
        ]);

        return view('deliveries.show', compact('delivery'));
    }
}
