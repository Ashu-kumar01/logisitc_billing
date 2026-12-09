@extends('layouts.app')
@section('title', $booking->booking_number)
@section('page_title', 'Booking '.$booking->booking_number)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('bookings.index') }}">Bookings</a></li>
    <li class="breadcrumb-item active">{{ $booking->booking_number }}</li>
@endsection
@section('page_actions')
    @if($booking->receipts->first())
        <a href="{{ route('receipts.show', $booking->receipts->first()) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-receipt me-1"></i> View Receipt</a>
        <a href="{{ route('receipts.pdf', $booking->receipts->first()) }}" class="btn btn-primary btn-sm"><i class="bi bi-file-pdf me-1"></i> Download PDF</a>
    @endif
    @can('dispatches.manage')
        @if(!in_array($booking->status, ['delivered', 'cancelled']))
            <a href="{{ route('dispatches.create', ['booking_id' => $booking->id]) }}" class="btn btn-success btn-sm"><i class="bi bi-send me-1"></i> Create Dispatch</a>
        @endif
    @endcan
    @can('payments.manage')
        @if($booking->status !== 'cancelled' && bccomp((string) $booking->balance_amount, '0', 2) > 0)
            <a href="{{ route('payments.create', ['vendor_id' => $booking->vendor_id, 'booking_id' => $booking->id]) }}" class="btn btn-warning btn-sm"><i class="bi bi-cash-coin me-1"></i> Collect Payment</a>
        @endif
    @endcan
    @if($gstEnabled && $booking->status !== 'cancelled' && $booking->invoices->isEmpty())
        <form method="POST" action="{{ route('bookings.generate-invoice', $booking) }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-outline-dark btn-sm"><i class="bi bi-file-earmark-text me-1"></i> Generate Tax Invoice</button>
        </form>
    @endif
@endsection

@section('content')
<div class="row g-2 g-md-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div class="small text-muted">Total Vendor Bill</div>
            <div class="fs-5 fw-bold tabular-nums">₹{{ number_format((float) $booking->total_vendor_amount, 2) }}</div>
            <div class="small text-muted">Paid: ₹{{ number_format((float) $booking->paid_amount, 2) }} | Bal: <span class="text-danger fw-semibold">₹{{ number_format((float) $booking->balance_amount, 2) }}</span></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div class="small text-muted">Transporter Cost</div>
            <div class="fs-5 fw-bold tabular-nums text-danger">₹{{ number_format((float) $booking->effective_transporter_cost, 2) }}</div>
            <div class="small text-muted">Est: ₹{{ number_format((float) $booking->estimated_transporter_cost, 2) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div class="small text-muted">Gross &amp; Net Profit</div>
            <div class="fs-5 fw-bold tabular-nums text-success">₹{{ number_format((float) $booking->gross_profit, 2) }}</div>
            <div class="small text-muted">Net (after ₹{{ number_format((float) $booking->allocated_expenses, 2) }} exp): <strong>₹{{ number_format((float) $booking->net_profit, 2) }}</strong></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div class="small text-muted">Booking Status</div>
            <div class="mt-1"><x-erp.status-badge :status="$booking->status" /></div>
            <div class="small text-muted mt-1">{{ $booking->booking_date->format('d M Y') }} · {{ $booking->bookingStaff?->name }}</div>
        </div>
    </div>
</div>

@if($booking->is_draft)
    <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div><strong>Draft Booking:</strong> This booking is saved as a draft and has not yet been posted to the Vendor Ledger.</div>
        <form method="POST" action="{{ route('bookings.confirm-draft', $booking) }}">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check2-circle me-1"></i> Confirm &amp; Finalize Booking</button>
        </form>
    </div>
@endif

@if($booking->status === 'cancelled')
    <div class="alert alert-danger">
        <strong>Cancelled on {{ $booking->cancelled_at?->format('d M Y H:i') }}</strong> by {{ $booking->cancelledByUser?->name }} — Reason: {{ $booking->cancellation_reason }}
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <x-erp.card title="Vendor &amp; Pickup Information">
            <div class="row small">
                <div class="col-md-6">
                    <div class="text-muted">Vendor</div>
                    <div class="fw-bold"><a href="{{ route('vendors.show', $booking->vendor) }}" class="text-decoration-none">{{ $booking->vendor?->vendor_name }}</a> ({{ $booking->vendor_mobile }})</div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted">Pickup City &amp; Address</div>
                    <div class="fw-semibold">{{ $booking->pickupCity?->name }} — {{ $booking->pickup_address }}</div>
                </div>
            </div>
        </x-erp.card>

        @foreach($booking->destinations as $idx => $dest)
            <x-erp.card :title="'Destination #'.($idx + 1).': '.($dest->destinationCity?->name ?? '')">
                <x-slot:headerActions>
                    <x-erp.status-badge :status="$dest->status" />
                </x-slot:headerActions>
                <div class="row small mb-3">
                    <div class="col-md-6"><strong>Receiver:</strong> {{ $dest->receiver_name }} ({{ $dest->receiver_mobile }})</div>
                    <div class="col-md-6"><strong>Delivery Address:</strong> {{ $dest->destination_address }}</div>
                </div>
                <x-erp.table>
                    <x-slot:head>
                        <tr>
                            <th>Product</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Dispatched</th>
                            <th class="text-end">Delivered</th>
                            <th class="text-end">Vendor Rate</th>
                            <th class="text-end">Vendor Charge</th>
                            <th class="text-end">Transporter Cost</th>
                            <th class="text-end">Profit</th>
                        </tr>
                    </x-slot:head>
                    @foreach($dest->items as $item)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $item->product?->product_name }}</div>
                                <div class="small text-muted">{{ $item->unit?->short_code }} @if($item->override_reason)<span class="text-warning-emphasis">(Override: {{ $item->override_reason }})</span>@endif</div>
                            </td>
                            <td class="text-end tabular-nums">{{ number_format((float) $item->quantity, 2) }}</td>
                            <td class="text-end tabular-nums">{{ number_format((float) $item->dispatched_quantity, 2) }}</td>
                            <td class="text-end tabular-nums">{{ number_format((float) $item->delivered_quantity, 2) }}</td>
                            <td class="text-end tabular-nums small">₹{{ number_format((float) $item->vendor_rate_amount, 2) }} <span class="text-muted">({{ str_replace('_', ' ', $item->vendor_rate_type) }})</span></td>
                            <td class="text-end tabular-nums fw-semibold">₹{{ number_format((float) $item->vendor_charge, 2) }}</td>
                            <td class="text-end tabular-nums text-danger">₹{{ number_format((float) $item->transporter_cost, 2) }}</td>
                            <td class="text-end tabular-nums text-success fw-semibold">₹{{ number_format((float) $item->item_profit, 2) }}</td>
                        </tr>
                    @endforeach
                </x-erp.table>
            </x-erp.card>
        @endforeach

        <x-erp.card title="Dispatches ({{ $booking->dispatches->count() }})">
            @if($booking->dispatches->count())
                <x-erp.table>
                    <x-slot:head>
                        <tr><th>Dispatch #</th><th>Date</th><th>Destination</th><th>Transporter / Vehicle</th><th class="text-end">Cost</th><th>Status</th></tr>
                    </x-slot:head>
                    @foreach($booking->dispatches as $d)
                        <tr>
                            <td><a href="{{ route('dispatches.show', $d) }}" class="fw-semibold text-decoration-none">{{ $d->dispatch_number }}</a></td>
                            <td class="small">{{ $d->dispatch_date->format('d M Y') }}</td>
                            <td class="small">{{ $d->destination?->destinationCity?->name }}</td>
                            <td class="small">{{ $d->transporter?->transporter_name }} ({{ $d->vehicle?->vehicle_number ?? 'No Vehicle' }})</td>
                            <td class="text-end tabular-nums">₹{{ number_format((float) $d->actual_transport_cost, 2) }}</td>
                            <td><x-erp.status-badge :status="$d->status" /></td>
                        </tr>
                    @endforeach
                </x-erp.table>
            @else
                <p class="small text-muted mb-0">No dispatches created yet.</p>
            @endif
        </x-erp.card>
    </div>

    <div class="col-lg-4">
        <x-erp.card title="Receipts &amp; Tax Invoices">
            @foreach($booking->receipts as $rcp)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                    <div>
                        <a href="{{ route('receipts.show', $rcp) }}" class="fw-semibold text-decoration-none">{{ $rcp->receipt_number }}</a>
                        <div class="text-muted">{{ ucwords(str_replace('_', ' ', $rcp->receipt_type)) }} · Reprints: {{ $rcp->reprint_count }}</div>
                    </div>
                    <a href="{{ route('receipts.pdf', $rcp) }}" class="btn btn-sm btn-light border"><i class="bi bi-download"></i></a>
                </div>
            @endforeach
        </x-erp.card>

        <x-erp.card title="Vendor Payments">
            @if($booking->payments->count())
                @foreach($booking->payments as $p)
                    <div class="d-flex justify-content-between border-bottom py-2 small">
                        <div>
                            <div class="fw-semibold">{{ $p->receipt_number }} ({{ ucfirst($p->transaction_type) }})</div>
                            <div class="text-muted">{{ $p->payment_date->format('d M Y') }} · {{ strtoupper($p->payment_mode) }}</div>
                        </div>
                        <div class="fw-bold tabular-nums">₹{{ number_format((float) $p->amount, 2) }}</div>
                    </div>
                @endforeach
            @else
                <p class="small text-muted mb-0">No payments recorded yet.</p>
            @endif
        </x-erp.card>

        @can('bookings.cancel')
            @if($booking->status !== 'cancelled')
                <x-erp.card title="Cancel Booking">
                    <form method="POST" action="{{ route('bookings.cancel', $booking) }}" data-confirm="Cancel booking {{ $booking->booking_number }} and reverse ledger charges?">
                        @csrf
                        <div class="mb-2">
                            <textarea name="cancellation_reason" rows="2" class="form-control form-control-sm" placeholder="Required cancellation reason..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">Cancel Booking</button>
                    </form>
                </x-erp.card>
            @endif
        @endcan
    </div>
</div>
@endsection
