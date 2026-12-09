@extends('layouts.app')
@section('title', $dispatch->dispatch_number)
@section('page_title', 'Dispatch '.$dispatch->dispatch_number)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dispatches.index') }}">Dispatches</a></li>
    <li class="breadcrumb-item active">{{ $dispatch->dispatch_number }}</li>
@endsection
@section('page_actions')
    <a href="{{ route('dispatches.challan-pdf', $dispatch) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-pdf me-1"></i> Challan PDF</a>
    @can('deliveries.manage')
        @if(!in_array($dispatch->status, ['delivered', 'cancelled']))
            <a href="{{ route('deliveries.create', ['dispatch_id' => $dispatch->id]) }}" class="btn btn-success btn-sm"><i class="bi bi-check2-square me-1"></i> Record Delivery / POD</a>
        @endif
    @endcan
@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <x-erp.card title="Dispatch Summary">
            <div class="row small">
                <div class="col-md-4"><span class="text-muted">Booking:</span> <a href="{{ route('bookings.show', $dispatch->booking) }}" class="fw-bold">{{ $dispatch->booking?->booking_number }}</a></div>
                <div class="col-md-4"><span class="text-muted">Route:</span> <strong>{{ $dispatch->booking?->pickupCity?->name }} → {{ $dispatch->destination?->destinationCity?->name }}</strong></div>
                <div class="col-md-4"><span class="text-muted">Status:</span> <x-erp.status-badge :status="$dispatch->status" /></div>
                <div class="col-md-4 mt-2"><span class="text-muted">Transporter:</span> {{ $dispatch->transporter?->transporter_name }}</div>
                <div class="col-md-4 mt-2"><span class="text-muted">Vehicle:</span> {{ $dispatch->vehicle?->vehicle_number ?? '—' }}</div>
                <div class="col-md-4 mt-2"><span class="text-muted">Driver:</span> {{ $dispatch->driver_name ?? '—' }} ({{ $dispatch->driver_mobile ?? '—' }})</div>
                <div class="col-md-4 mt-2"><span class="text-muted">LR / Bilty:</span> {{ $dispatch->lr_number ?? '—' }}</div>
                <div class="col-md-4 mt-2"><span class="text-muted">E-Way Bill:</span> {{ $dispatch->eway_bill_number ?? '—' }}</div>
                <div class="col-md-4 mt-2"><span class="text-muted">Dispatch Date:</span> {{ $dispatch->dispatch_date->format('d M Y') }}</div>
            </div>
        </x-erp.card>

        <x-erp.card title="Dispatched Items">
            <x-erp.table>
                <x-slot:head>
                    <tr><th>Product</th><th class="text-end">Dispatched Qty</th><th class="text-end">Delivered Qty</th><th class="text-end">Pending Qty</th><th class="text-end">Est. Line Cost</th></tr>
                </x-slot:head>
                @foreach($dispatch->items as $item)
                    <tr>
                        <td class="fw-semibold">{{ $item->bookingItem?->product?->product_name }} ({{ $item->bookingItem?->unit?->short_code }})</td>
                        <td class="text-end tabular-nums">{{ number_format((float) $item->dispatched_quantity, 2) }}</td>
                        <td class="text-end tabular-nums text-success">{{ number_format((float) $item->delivered_quantity, 2) }}</td>
                        <td class="text-end tabular-nums text-danger">{{ number_format((float) $item->pending_quantity, 2) }}</td>
                        <td class="text-end tabular-nums">₹{{ number_format((float) $item->line_transport_cost, 2) }}</td>
                    </tr>
                @endforeach
            </x-erp.table>
        </x-erp.card>
    </div>

    <div class="col-lg-4">
        @if($dispatch->transporterExpense)
        <x-erp.card title="Transporter Liability">
            <div class="small">
                <div class="d-flex justify-content-between mb-1"><span>Freight Amount:</span><span class="fw-semibold">₹{{ number_format((float) $dispatch->transporterExpense->transport_amount, 2) }}</span></div>
                <div class="d-flex justify-content-between mb-1"><span>Loading / Unloading / Addl:</span><span>₹{{ number_format((float) ($dispatch->transporterExpense->loading_charges + $dispatch->transporterExpense->unloading_charges + $dispatch->transporterExpense->additional_charges), 2) }}</span></div>
                <div class="d-flex justify-content-between border-top pt-2 fw-bold"><span>Total Payable:</span><span>₹{{ number_format((float) $dispatch->transporterExpense->total_amount, 2) }}</span></div>
                <div class="d-flex justify-content-between text-success"><span>Paid:</span><span>₹{{ number_format((float) $dispatch->transporterExpense->paid_amount, 2) }}</span></div>
                <div class="d-flex justify-content-between text-danger fw-bold"><span>Balance:</span><span>₹{{ number_format((float) $dispatch->transporterExpense->balance_amount, 2) }}</span></div>
            </div>
            @can('transporter_finance.manage')
                <a href="{{ route('transporter-expenses.show', $dispatch->transporterExpense) }}" class="btn btn-outline-primary btn-sm w-100 mt-3">Manage Transporter Bill / Pay</a>
            @endcan
        </x-erp.card>
        @endif

        @can('dispatches.manage')
        <x-erp.card title="Update Transit Status">
            <form method="POST" action="{{ route('dispatches.status', $dispatch) }}" class="d-flex gap-2">
                @csrf @method('PATCH')
                <select name="status" class="form-select form-select-sm">
                    @foreach(['dispatched','in_transit','failed_delivery','returned'] as $st)
                        <option value="{{ $st }}" @selected($dispatch->status === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Update</button>
            </form>
        </x-erp.card>
        @endcan
    </div>
</div>
@endsection
