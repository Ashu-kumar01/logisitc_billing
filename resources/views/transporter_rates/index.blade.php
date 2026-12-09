@extends('layouts.app')
@section('title', 'Transporter Rate Master')
@section('page_title', 'Transporter Rate Master')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Transporter Rates</li>
@endsection
@section('page_actions')
    @can('rates.manage')
        <a href="{{ route('transporter-rates.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Add Transporter Rate</a>
    @endcan
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Origin City</label>
            <select name="origin_city_id" class="form-select form-select-sm">
                <option value="">All Origins</option>
                @foreach($cities as $c)<option value="{{ $c->id }}" @selected(request('origin_city_id') == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Destination City</label>
            <select name="destination_city_id" class="form-select form-select-sm">
                <option value="">All Destinations</option>
                @foreach($cities as $c)<option value="{{ $c->id }}" @selected(request('destination_city_id') == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Transporter</label>
            <select name="transporter_id" class="form-select form-select-sm">
                <option value="">All (incl. Standard)</option>
                @foreach($transporters as $t)<option value="{{ $t->id }}" @selected(request('transporter_id') == $t->id)>{{ $t->transporter_name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('transporter-rates.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    @if($rates->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Route</th>
                    <th>Transporter Scope</th>
                    <th>Product / Unit</th>
                    <th>Rate Type</th>
                    <th class="text-end">Cost Rate (₹)</th>
                    <th class="text-end">Min Charge</th>
                    <th>Effective</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($rates as $r)
                <tr>
                    <td class="fw-semibold">{{ $r->originCity?->name }} → {{ $r->destinationCity?->name }}</td>
                    <td class="small">{{ $r->transporter?->transporter_name ?? 'All Transporters (Standard)' }}</td>
                    <td class="small">{{ $r->product?->product_name ?? 'All Products' }} {{ $r->unit ? "({$r->unit->short_code})" : '' }}</td>
                    <td><span class="badge bg-light text-dark border text-uppercase">{{ str_replace('_', ' ', $r->rate_type) }}</span></td>
                    <td class="text-end tabular-nums fw-semibold">₹{{ number_format((float) $r->rate_amount, 2) }}</td>
                    <td class="text-end tabular-nums">₹{{ number_format((float) $r->minimum_charge, 2) }}</td>
                    <td class="small">{{ $r->effective_from->format('d M Y') }} {{ $r->effective_to ? '– '.$r->effective_to->format('d M Y') : '+' }}</td>
                    <td><x-erp.status-badge :status="$r->status" /></td>
                    <td class="text-end text-nowrap">
                        @can('rates.manage')
                            <a href="{{ route('transporter-rates.edit', $r) }}" class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('transporter-rates.destroy', $r) }}" class="d-inline" data-confirm="Delete this transporter rate?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$rates" />
    @else
        <x-erp.empty-state title="No transporter rates configured" />
    @endif
</div>
@endsection
