@extends('layouts.app')
@section('title', 'Deliveries & POD')
@section('page_title', 'Delivery Tracking & Proof of Delivery')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Deliveries</li>
@endsection
@section('page_actions')
    @can('deliveries.manage')
        <a href="{{ route('deliveries.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-check2-square me-1"></i> Record Delivery</a>
    @endcan
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Delivery #, Dispatch #, Receiver...">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Delivery Status</label>
            <select name="delivery_status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                @foreach(['in_transit','partially_delivered','delivered','failed_delivery','returned'] as $st)
                    <option value="{{ $st }}" @selected(request('delivery_status') === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('deliveries.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    @if($deliveries->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Delivery #</th>
                    <th>Date</th>
                    <th>Dispatch / Booking</th>
                    <th>Destination</th>
                    <th>Receiver</th>
                    <th>Status</th>
                    <th>POD</th>
                    <th class="text-end">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($deliveries as $dlv)
                <tr>
                    <td><a href="{{ route('deliveries.show', $dlv) }}" class="fw-bold text-decoration-none">{{ $dlv->delivery_number }}</a></td>
                    <td class="small">{{ $dlv->delivery_date->format('d M Y') }}</td>
                    <td class="small">
                        <a href="{{ route('dispatches.show', $dlv->dispatch) }}" class="fw-semibold text-decoration-none">{{ $dlv->dispatch?->dispatch_number }}</a>
                        <div class="text-muted">{{ $dlv->dispatch?->booking?->booking_number }}</div>
                    </td>
                    <td class="small">{{ $dlv->dispatch?->destination?->destinationCity?->name }}</td>
                    <td class="small">{{ $dlv->receiver_name }} @if($dlv->receiver_mobile)<div class="text-muted">{{ $dlv->receiver_mobile }}</div>@endif</td>
                    <td><x-erp.status-badge :status="$dlv->delivery_status" /></td>
                    <td class="small">
                        @if($dlv->pod_path)
                            <a href="{{ asset('storage/'.$dlv->pod_path) }}" target="_blank" class="badge bg-success-subtle text-success text-decoration-none">POD File</a>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="text-end"><a href="{{ route('deliveries.show', $dlv) }}" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i></a></td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$deliveries" />
    @else
        <x-erp.empty-state title="No deliveries recorded" />
    @endif
</div>
@endsection
