@extends('layouts.app')
@section('title', $product->product_name)
@section('page_title', $product->product_name.' ('.$product->product_code.')')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Products</a></li>
    <li class="breadcrumb-item active">{{ $product->product_code }}</li>
@endsection

@section('content')
<x-erp.card title="Product Details">
    <dl class="row small mb-0">
        <dt class="col-sm-3 text-muted">Category</dt><dd class="col-sm-9">{{ $product->category?->name ?? '—' }}</dd>
        <dt class="col-sm-3 text-muted">Unit</dt><dd class="col-sm-9">{{ $product->unit?->name }} ({{ $product->unit?->short_code }})</dd>
        <dt class="col-sm-3 text-muted">HSN Code</dt><dd class="col-sm-9">{{ $product->hsn_code ?? '—' }}</dd>
        <dt class="col-sm-3 text-muted">Status</dt><dd class="col-sm-9"><x-erp.status-badge :status="$product->status" /></dd>
        <dt class="col-sm-3 text-muted">Description</dt><dd class="col-sm-9">{{ $product->description ?? '—' }}</dd>
    </dl>
</x-erp.card>

<x-erp.card title="Recent Bookings Using This Product">
    @if($product->bookingItems->count())
        <x-erp.table>
            <x-slot:head>
                <tr><th>Booking #</th><th>Vendor</th><th class="text-end">Qty</th><th class="text-end">Vendor Charge</th></tr>
            </x-slot:head>
            @foreach($product->bookingItems->take(15) as $item)
                <tr>
                    <td><a href="{{ route('bookings.show', $item->booking) }}" class="fw-semibold text-decoration-none">{{ $item->booking->booking_number }}</a></td>
                    <td>{{ $item->booking->vendor?->vendor_name }}</td>
                    <td class="text-end tabular-nums">{{ number_format((float) $item->quantity, 2) }}</td>
                    <td class="text-end tabular-nums">₹{{ number_format((float) $item->vendor_charge, 2) }}</td>
                </tr>
            @endforeach
        </x-erp.table>
    @else
        <p class="small text-muted mb-0">No bookings found for this product.</p>
    @endif
</x-erp.card>
@endsection
