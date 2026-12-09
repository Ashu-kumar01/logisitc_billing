@extends('layouts.app')
@section('title', 'Vehicles')
@section('page_title', 'Transporter Vehicles')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Vehicles</li>
@endsection
@section('page_actions')
    @can('masters.manage')
        <a href="{{ route('vehicles.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Add Vehicle</a>
    @endcan
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Vehicle #, type, driver...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Transporter</label>
            <select name="transporter_id" class="form-select form-select-sm">
                <option value="">All Transporters</option>
                @foreach($transporters as $t)
                    <option value="{{ $t->id }}" @selected(request('transporter_id') == $t->id)>{{ $t->transporter_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach(['active', 'inactive', 'maintenance'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('vehicles.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    @if($vehicles->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Vehicle Number</th>
                    <th>Type &amp; Capacity</th>
                    <th>Transporter</th>
                    <th>Driver</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($vehicles as $v)
                <tr>
                    <td class="fw-bold"><a href="{{ route('vehicles.show', $v) }}" class="text-decoration-none">{{ $v->vehicle_number }}</a></td>
                    <td>
                        <div>{{ $v->vehicle_type }}</div>
                        @if($v->vehicle_capacity)<div class="small text-muted">Cap: {{ $v->vehicle_capacity }}</div>@endif
                    </td>
                    <td>{{ $v->transporter?->transporter_name }}</td>
                    <td class="small">{{ $v->driver_name ?? '—' }} {{ $v->driver_mobile ? "({$v->driver_mobile})" : '' }}</td>
                    <td><x-erp.status-badge :status="$v->status" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('vehicles.show', $v) }}" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i></a>
                        @can('masters.manage')
                            <a href="{{ route('vehicles.edit', $v) }}" class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('vehicles.destroy', $v) }}" class="d-inline" data-confirm="Delete vehicle {{ $v->vehicle_number }}?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$vehicles" />
    @else
        <x-erp.empty-state title="No vehicles found" />
    @endif
</div>
@endsection
