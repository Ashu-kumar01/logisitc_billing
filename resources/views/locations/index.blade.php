@extends('layouts.app')
@section('title', 'Cities & Locations')
@section('page_title', 'Cities & Locations')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Locations</li>
@endsection
@section('page_actions')
    @can('masters.manage')
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#cityModal"><i class="bi bi-building-add me-1"></i> Add City</button>
        <a href="{{ route('locations.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Add Location</a>
    @endcan
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Location, PIN, address...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">City</label>
            <select name="city_id" class="form-select form-select-sm">
                <option value="">All Cities</option>
                @foreach($cities as $c)
                    <option value="{{ $c->id }}" @selected(request('city_id') == $c->id)>{{ $c->name }} ({{ $c->state?->code }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Type</label>
            <select name="location_type" class="form-select form-select-sm">
                <option value="">All Types</option>
                @foreach(['pickup', 'delivery', 'warehouse', 'both'] as $t)
                    <option value="{{ $t }}" @selected(request('location_type') === $t)>{{ ucfirst($t) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('locations.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    @if($locations->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Location Name</th>
                    <th>City / State</th>
                    <th>Type</th>
                    <th>Contact</th>
                    <th>PIN</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($locations as $loc)
                <tr>
                    <td>
                        <a href="{{ route('locations.show', $loc) }}" class="fw-semibold text-decoration-none">{{ $loc->location_name }}</a>
                        <div class="small text-muted">{{ Str::limit($loc->full_address, 55) }}</div>
                    </td>
                    <td>{{ $loc->city?->name }}, {{ $loc->city?->state?->name }}</td>
                    <td><span class="badge bg-info-subtle text-info-emphasis text-capitalize">{{ $loc->location_type }}</span></td>
                    <td class="small">{{ $loc->contact_person ?? '—' }} {{ $loc->contact_number ? "({$loc->contact_number})" : '' }}</td>
                    <td class="small">{{ $loc->pin_code ?? '—' }}</td>
                    <td><x-erp.status-badge :status="$loc->is_active ? 'active' : 'inactive'" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('locations.show', $loc) }}" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i></a>
                        @can('masters.manage')
                            <a href="{{ route('locations.edit', $loc) }}" class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('locations.destroy', $loc) }}" class="d-inline" data-confirm="Delete this location?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$locations" />
    @else
        <x-erp.empty-state title="No locations found" />
    @endif
</div>

@can('masters.manage')
<x-erp.modal id="cityModal" title="Add New City">
    <form method="POST" action="{{ route('cities.store') }}">
        @csrf
        <x-erp.form-select name="state_id" label="State" required>
            @foreach($states as $s)
                <option value="{{ $s->id }}">{{ $s->name }}</option>
            @endforeach
        </x-erp.form-select>
        <x-erp.form-input name="name" label="City Name" required />
        <x-erp.form-input name="code" label="City Code (e.g. RPR)" />
        <button type="submit" class="btn btn-primary btn-sm">Add City</button>
    </form>
</x-erp.modal>
@endcan
@endsection
