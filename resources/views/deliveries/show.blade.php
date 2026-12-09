@extends('layouts.app')
@section('title', $delivery->delivery_number)
@section('page_title', 'Delivery '.$delivery->delivery_number)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('deliveries.index') }}">Deliveries</a></li>
    <li class="breadcrumb-item active">{{ $delivery->delivery_number }}</li>
@endsection

@section('content')
<div class="row g-3">
    <div class="col-md-5">
        <x-erp.card title="Delivery &amp; POD Details">
            <dl class="row small mb-0">
                <dt class="col-sm-4 text-muted">Dispatch</dt><dd class="col-sm-8"><a href="{{ route('dispatches.show', $delivery->dispatch) }}">{{ $delivery->dispatch?->dispatch_number }}</a></dd>
                <dt class="col-sm-4 text-muted">Booking</dt><dd class="col-sm-8"><a href="{{ route('bookings.show', $delivery->dispatch->booking) }}">{{ $delivery->dispatch?->booking?->booking_number }}</a></dd>
                <dt class="col-sm-4 text-muted">Delivery Date</dt><dd class="col-sm-8">{{ $delivery->delivery_date->format('d M Y') }}</dd>
                <dt class="col-sm-4 text-muted">Receiver</dt><dd class="col-sm-8">{{ $delivery->receiver_name }} ({{ $delivery->receiver_mobile ?? '—' }})</dd>
                <dt class="col-sm-4 text-muted">Status</dt><dd class="col-sm-8"><x-erp.status-badge :status="$delivery->delivery_status" /></dd>
                <dt class="col-sm-4 text-muted">Remarks</dt><dd class="col-sm-8">{{ $delivery->remarks ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">POD File</dt>
                <dd class="col-sm-8">
                    @if($delivery->pod_path)<a href="{{ asset('storage/'.$delivery->pod_path) }}" target="_blank">View POD</a>@else — @endif
                </dd>
                <dt class="col-sm-4 text-muted">Signature</dt>
                <dd class="col-sm-8">
                    @if($delivery->signature_path)<img src="{{ asset('storage/'.$delivery->signature_path) }}" alt="Signature" class="img-thumbnail" style="max-height:80px;">@else — @endif
                </dd>
            </dl>
        </x-erp.card>
    </div>
    <div class="col-md-7">
        <x-erp.card title="Delivered Item Quantities">
            <x-erp.table>
                <x-slot:head>
                    <tr><th>Product</th><th class="text-end">Delivered</th><th class="text-end">Damaged</th><th class="text-end">Returned</th></tr>
                </x-slot:head>
                @foreach($delivery->items as $item)
                    <tr>
                        <td class="fw-semibold">{{ $item->dispatchItem?->bookingItem?->product?->product_name }}</td>
                        <td class="text-end tabular-nums text-success fw-semibold">{{ number_format((float) $item->delivered_quantity, 2) }}</td>
                        <td class="text-end tabular-nums text-warning">{{ number_format((float) $item->damaged_quantity, 2) }}</td>
                        <td class="text-end tabular-nums text-danger">{{ number_format((float) $item->returned_quantity, 2) }}</td>
                    </tr>
                @endforeach
            </x-erp.table>
        </x-erp.card>
    </div>
</div>
@endsection
