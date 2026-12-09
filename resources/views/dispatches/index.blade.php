@extends('layouts.app')
@section('title', 'Dispatches')
@section('page_title', 'Dispatch Management')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Dispatches</li>
@endsection
@section('page_actions')
    @can('dispatches.manage')
        <a href="{{ route('dispatches.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-send-plus me-1"></i> Create Dispatch</a>
    @endcan
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="DSP #, Booking #, LR #...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Transporter</label>
            <select name="transporter_id" class="form-select form-select-sm">
                <option value="">All Transporters</option>
                @foreach($transporters as $t)<option value="{{ $t->id }}" @selected(request('transporter_id') == $t->id)>{{ $t->transporter_name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                @foreach(['dispatched','in_transit','partially_delivered','delivered','failed_delivery','returned'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('dispatches.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    @if($dispatches->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Dispatch #</th>
                    <th>Date</th>
                    <th>Booking / Vendor</th>
                    <th>Destination</th>
                    <th>Transporter &amp; Vehicle</th>
                    <th>LR / E-Way</th>
                    <th class="text-end">Freight Cost</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($dispatches as $d)
                <tr>
                    <td><a href="{{ route('dispatches.show', $d) }}" class="fw-bold text-decoration-none">{{ $d->dispatch_number }}</a></td>
                    <td class="small">{{ $d->dispatch_date->format('d M Y') }}</td>
                    <td class="small">
                        <a href="{{ route('bookings.show', $d->booking) }}" class="fw-semibold text-decoration-none">{{ $d->booking?->booking_number }}</a>
                        <div class="text-muted">{{ $d->booking?->vendor?->vendor_name }}</div>
                    </td>
                    <td class="small fw-semibold">{{ $d->destination?->destinationCity?->name }}</td>
                    <td class="small">
                        <div>{{ $d->transporter?->transporter_name }}</div>
                        <div class="text-muted">{{ $d->vehicle?->vehicle_number ?? '—' }}</div>
                    </td>
                    <td class="small">{{ $d->lr_number ?? '—' }} @if($d->eway_bill_number)<div class="text-muted">EWB: {{ $d->eway_bill_number }}</div>@endif</td>
                    <td class="text-end tabular-nums fw-semibold">₹{{ number_format((float) $d->actual_transport_cost, 2) }}</td>
                    <td><x-erp.status-badge :status="$d->status" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('dispatches.show', $d) }}" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('dispatches.challan-pdf', $d) }}" class="btn btn-sm btn-outline-primary" title="Challan PDF"><i class="bi bi-file-pdf"></i></a>
                    </td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$dispatches" />
    @else
        <x-erp.empty-state title="No dispatches found" />
    @endif
</div>
@endsection
