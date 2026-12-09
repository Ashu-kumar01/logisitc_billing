@extends('layouts.app')
@section('title', 'Bookings')
@section('page_title', 'Product Bookings & Receiving')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Bookings</li>
@endsection
@section('page_actions')
    @can('bookings.create')
        <a href="{{ route('bookings.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> New Booking</a>
    @endcan
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="BK #, Vendor, Mobile...">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Vendor</label>
            <select name="vendor_id" class="form-select form-select-sm">
                <option value="">All Vendors</option>
                @foreach($vendors as $v)<option value="{{ $v->id }}" @selected(request('vendor_id') == $v->id)>{{ $v->vendor_name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Destination City</label>
            <select name="destination_city_id" class="form-select form-select-sm">
                <option value="">All Cities</option>
                @foreach($cities as $c)<option value="{{ $c->id }}" @selected(request('destination_city_id') == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach(['booked','received','ready_for_dispatch','partially_dispatched','dispatched','in_transit','partially_delivered','delivered','failed_delivery','returned','cancelled'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-1">
            <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm" title="From">
            <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm" title="To">
            <button type="submit" class="btn btn-primary btn-sm">Go</button>
            <a href="{{ route('bookings.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    @if($bookings->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Booking #</th>
                    <th>Date</th>
                    <th>Vendor</th>
                    <th>Route &amp; Destinations</th>
                    <th class="text-end">Qty</th>
                    <th class="text-end">Vendor Total</th>
                    <th class="text-end">Transporter Cost</th>
                    <th class="text-end">Gross Profit</th>
                    <th class="text-end">Balance</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($bookings as $b)
                <tr>
                    <td><a href="{{ route('bookings.show', $b) }}" class="fw-bold text-decoration-none">{{ $b->booking_number }}</a></td>
                    <td class="small text-nowrap">{{ $b->booking_date->format('d M Y') }}</td>
                    <td>
                        <div class="fw-semibold">{{ $b->vendor?->vendor_name }}</div>
                        <div class="small text-muted">{{ $b->vendor_mobile }}</div>
                    </td>
                    <td class="small">
                        <span class="fw-semibold">{{ $b->pickupCity?->name }}</span>
                        <i class="bi bi-arrow-right mx-1 text-muted"></i>
                        {{ $b->destinations->pluck('destinationCity.name')->unique()->join(', ') }}
                        @if($b->destinations->count() > 1)
                            <span class="badge bg-info-subtle text-info-emphasis ms-1">{{ $b->destinations->count() }} Dest</span>
                        @endif
                    </td>
                    <td class="text-end tabular-nums">{{ number_format((float) $b->total_quantity, 2) }}</td>
                    <td class="text-end tabular-nums fw-semibold">₹{{ number_format((float) $b->total_vendor_amount, 2) }}</td>
                    <td class="text-end tabular-nums text-muted">₹{{ number_format((float) $b->effective_transporter_cost, 2) }}</td>
                    <td class="text-end tabular-nums fw-semibold {{ bccomp($b->gross_profit, '0', 2) >= 0 ? 'text-success' : 'text-danger' }}">
                        ₹{{ number_format((float) $b->gross_profit, 2) }}
                    </td>
                    <td class="text-end tabular-nums {{ bccomp((string) $b->balance_amount, '0', 2) > 0 ? 'text-danger fw-semibold' : 'text-success' }}">
                        ₹{{ number_format((float) $b->balance_amount, 2) }}
                    </td>
                    <td><x-erp.status-badge :status="$b->status" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('bookings.show', $b) }}" class="btn btn-sm btn-light border" title="View"><i class="bi bi-eye"></i></a>
                        @if($b->receipts->first())
                            <a href="{{ route('receipts.pdf', $b->receipts->first()) }}" class="btn btn-sm btn-outline-primary" title="Download Receipt PDF"><i class="bi bi-file-pdf"></i></a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$bookings" />
    @else
        <x-erp.empty-state title="No bookings found" />
    @endif
</div>
@endsection
